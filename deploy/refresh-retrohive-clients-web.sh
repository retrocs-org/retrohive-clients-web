#!/bin/sh
# Deploy or update the RetroHive web client from a published GitHub release.
#
#   sudo ./refresh-retrohive-clients-web.sh            the latest release
#   sudo ./refresh-retrohive-clients-web.sh 1.1.0      a specific one
#   sudo REF=main ./refresh-retrohive-clients-web.sh   the branch head, for a test box
#
# A release is downloaded with its .sha256 and checked before anything is
# touched. The new tree is linted, staged beside the live one, and swapped in
# with a rename. This client keeps no state of its own - the engine address
# comes from the vhost's environment (CORE_ENGINE_URL) - so nothing is carried
# across. The tree it replaced is kept as $SITE.previous.
#
# Nothing here names a private host or path. Set these for your own server:
#   SITE       document root parent, the directory holding public/
#              default /srv/www/vhosts/retrohive-clients-web
#   WEB_USER   the account PHP runs as, default wwwrun (openSUSE; www-data on Debian)
#   WEB_GROUP  default: WEB_USER
#   REPO       default retrocs-org/retrohive-clients-web
set -eu

APP=retrohive-clients-web
REPO=${REPO:-retrocs-org/$APP}
SITE=${SITE:-/srv/www/vhosts/$APP}
WEB_USER=${WEB_USER:-wwwrun}
WEB_GROUP=${WEB_GROUP:-$WEB_USER}
REF=${REF:-}
VERSION=${1:-}

die() { echo "$*" >&2; exit 1; }
[ "$(id -u)" -eq 0 ] || die "Run as root."
for program in curl tar sha256sum php; do
    command -v "$program" >/dev/null 2>&1 || die "Missing command: $program"
done
[ -z "$REF" ] || command -v git >/dev/null 2>&1 || die "Missing command: git"
getent passwd "$WEB_USER" >/dev/null || die "No such user: $WEB_USER (set WEB_USER)"
getent group "$WEB_GROUP" >/dev/null || die "No such group: $WEB_GROUP (set WEB_GROUP)"
[ ! -L "$SITE" ] || die "Refusing a symlinked site directory: $SITE"
[ ! -e "$SITE" ] || [ -d "$SITE" ] || die "Not a directory: $SITE"

PARENT=$(dirname "$SITE")
mkdir -p "$PARENT"
TEMP=$(mktemp -d "$PARENT/.refresh-$APP.XXXXXX")
cleanup() {
    result=$?
    trap - 0 HUP INT TERM
    # Put the live site back if the swap did not finish.
    if [ -d "$TEMP/previous" ] && [ ! -e "$SITE" ]; then
        mv "$TEMP/previous" "$SITE" || { echo "Restore failed. Previous site kept at $TEMP/previous" >&2; exit 1; }
        echo "Restored the previous site." >&2
    fi
    rm -rf -- "$TEMP"
    exit "$result"
}
trap cleanup 0
trap 'exit 1' HUP INT TERM

# --- fetch ---------------------------------------------------------------
if [ -n "$REF" ]; then
    git clone --quiet --depth 1 --single-branch --branch "$REF" "https://github.com/$REPO.git" "$TEMP/src"
    rm -rf "$TEMP/src/.git"
    LABEL="$REF"
else
    if [ -z "$VERSION" ]; then
        # shellcheck disable=SC2016 # PHP code, not shell
        VERSION=$(curl -fsSL "https://api.github.com/repos/$REPO/releases/latest" |
                  php -r '$r = json_decode(stream_get_contents(STDIN), true); echo $r["tag_name"] ?? "";')
        [ -n "$VERSION" ] || die "Could not find the latest release of $REPO."
    fi
    printf '%s' "$VERSION" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$' || die "Not a version: $VERSION"
    NAME="$APP-$VERSION.tar.gz"
    URL="https://github.com/$REPO/releases/download/$VERSION"
    curl -fsSL -o "$TEMP/$NAME" "$URL/$NAME"
    curl -fsSL -o "$TEMP/$NAME.sha256" "$URL/$NAME.sha256"
    (cd "$TEMP" && sha256sum -c --quiet "$NAME.sha256") || die "Checksum mismatch for $NAME; nothing changed."
    mkdir "$TEMP/src"
    tar -xzf "$TEMP/$NAME" -C "$TEMP/src" --strip-components=1 --no-same-owner
    LABEL="$VERSION"
fi
SOURCE="$TEMP/src"
[ -f "$SOURCE/public/index.php" ] && [ -f "$SOURCE/src/version.php" ] ||
    die "That is not a RetroHive web client tree; site left unchanged."

# Lint every PHP file before going near the live site.
find "$SOURCE" -type f -name '*.php' -exec sh -c '
    for file do php -l "$file" >/dev/null || exit 1; done
' sh {} + || die "PHP lint failed; site left unchanged."

# --- stage ---------------------------------------------------------------
mv "$SOURCE" "$TEMP/new"
NEW="$TEMP/new"
# Code is root-owned and only readable by PHP; PHP never needs to rewrite it.
chown -R "root:$WEB_GROUP" "$NEW"
find "$NEW" -type d -exec chmod 750 {} +
find "$NEW" -type f -exec chmod 640 {} +

# --- swap ----------------------------------------------------------------
[ ! -L "$SITE" ] || die "The site directory became a symlink; refusing to update."
if [ -e "$SITE" ]; then mv "$SITE" "$TEMP/previous"; fi
mv "$NEW" "$SITE"

if [ -d "$TEMP/previous" ]; then
    rm -rf -- "$SITE.previous"
    mv "$TEMP/previous" "$SITE.previous"
fi
echo "Updated $SITE to $LABEL."
