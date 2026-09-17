<?php
declare(strict_types=1);

/**
 * Every function in this file used to live in the monolith's src/helpers.php,
 * mixed in with functions that call one()/all()/q() directly. That mixing is
 * itself a finding worth naming: a file called "helpers" quietly became the
 * one place API-safe utilities and page-rendering utilities shared a home,
 * which is exactly the kind of thing that makes "just use the API instead"
 * harder than it should be. These ten were checked, one at a time, for a
 * direct database call before being copied - none has one - and that is what
 * makes them safe to hand to a process with no database driver at all.
 */

function config(?string $key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require APP_ROOT . '/src/config.php';
    }
    if ($key === null) {
        return $cfg;
    }
    $node = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($node) || !array_key_exists($part, $node)) {
            return $default;
        }
        $node = $node[$part];
    }
    return $node;
}

/** Cache-busted by the file's own mtime, on this app's own static assets -
 *  CSS and JS the web app serves itself, not anything the engine owns. */
function asset_url(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $file = APP_ROOT . '/public' . $path;
    $stamp = is_file($file) ? filemtime($file) : null;
    return BASE_PATH . $path . ($stamp ? '?v=' . $stamp : '');
}

/**
 * A form field's current value, escaped, with a fallback.
 *
 * Every edit form wrote this as an arrow function of its own:
 *
 *     $v = fn(string $key, $fallback = '') => e((string) ($record[$key] ?? $fallback));
 *
 * which has a trap in it. `??` fires only when the key is *absent*, and this
 * API returns objects for several keys - `developer` and `publisher` on an
 * entry are {id, name, slug, ...}, not strings. So the key was present, the
 * fallback never ran, the array went to (string), and the field rendered the
 * literal word "Array" where a developer's name should have been. Five forms
 * carried the same expression; the entry form was the one whose serializer had
 * grown objects under it.
 *
 * Anything that is not a usable scalar - an array, an object, null, or an
 * empty string - counts as no answer, so the caller's fallback gets its turn.
 * A caller wanting a name out of an object passes it as the fallback. Zero and
 * "0" are answers and survive, which is why this is not `?:`.
 *
 * @param array<string, mixed> $record
 */
/**
 * Every theme this client can wear.
 *
 * One list, because the same names appear in the stylesheet, the cookie check
 * and the picker - and three copies of a list is two chances for them to
 * disagree.
 *
 * The claim that a test suite checks the stylesheet against this was not true:
 * nothing outside this file read the function. It is checked now, along with the
 * picker and both phone clients, so thirteen flavours in four places stay the
 * same thirteen.
 *
 * @return list<string>
 */
function flavours_known(): array
{
    return [
        'mocha', 'macchiato', 'frappe', 'latte',
        'nord', 'gruvbox', 'solarized',
        'dracula', 'tokyo-night', 'rose-pine', 'rose-pine-dawn', 'everforest', 'one-dark',
    ];
}

/**
 * Which theme this browser wears.
 *
 * A cookie rather than a stored preference, and that is the whole reason it is
 * one: prefs live on the server behind a sign-in, and the sign-in page is a page
 * that needs a theme. A cookie is readable before anybody is authenticated and
 * belongs to the browser rather than the account - the same person may want a
 * different flavour on the machine in the workshop.
 *
 * An unrecognised value falls back to Mocha rather than being written through to
 * the attribute, so a hand-edited cookie cannot produce an unstyled page.
 *
 */
function flavour(): string
{
    $known = flavours_known();
    $want  = (string) ($_COOKIE['flavour'] ?? '');
    return in_array($want, $known, true) ? $want : 'mocha';
}

/** Remember it for a year, which is long enough that nobody chooses twice. */
function flavour_set(string $slug): void
{
    if (!in_array($slug, flavours_known(), true)) {
        return;
    }
    setcookie('flavour', $slug, [
        'expires'  => time() + 31536000,
        'path'     => BASE_PATH === '' ? '/' : BASE_PATH,
        // Lax, not Strict: a link into the catalogue from somewhere else should
        // arrive looking the way somebody left it.
        'samesite' => 'Lax',
        // Secure only when the request was, or a cookie set over plain http on
        // a development instance is refused and the choice silently does not
        // stick. Behind a proxy the header is what says so.
        'secure'   => ($_SERVER['HTTPS'] ?? '') !== ''
                   || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        // Readable by script, deliberately - it decides how a page looks and
        // carries nothing about who is looking at it.
        'httponly' => false,
    ]);
    $_COOKIE['flavour'] = $slug;
}

/**
 * The instance's own logos, from the engine.
 *
 * Cached in the session because this is drawn on every page including the
 * sign-in one, and a round trip per page load to find out whether a logo has
 * been replaced is a poor trade for something that changes once a year.
 * Refreshed the moment one is uploaded, which is the only time it can go stale
 * from this client - and a second administrator changing it elsewhere costs
 * somebody one page showing the old mark.
 *
 * Null for either means "draw the built-in one", so an instance that has
 * uploaded nothing behaves exactly as before.
 *
 * @return array{small: ?string, large: ?string}
 */
function instance_logos(): array
{
    if (isset($_SESSION['logos']) && is_array($_SESSION['logos'])) {
        return $_SESSION['logos'];
    }
    // Unauthenticated is fine and expected: /meta answers without a token, which
    // is what lets the sign-in page carry the large one.
    [$body, $status] = CoreEngineClient::forSession()->get('/meta');
    $logos = $status === 200 ? (array) ($body['data']['logos'] ?? []) : [];
    return $_SESSION['logos'] = [
        'small' => $logos['small'] ?? null,
        'large' => $logos['large'] ?? null,
    ];
}

/**
 * What money this instance counts in.
 *
 * From `/meta`, which answers without a token, and kept in the session like the
 * logos beside it - it changes about as often, and asking on every form draw
 * would be a request per page for a three-letter string.
 *
 * Used as the default for a sale's currency: somebody recording what a copy went
 * for locally is not quoting dollars, and offering "not sold" as a currency was
 * asking a question the status field already answers.
 */
function instance_currency(): string
{
    if (isset($_SESSION['instance_currency']) && is_string($_SESSION['instance_currency'])) {
        return $_SESSION['instance_currency'];
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/meta');
    $currency = $status === 200 ? (string) ($body['data']['currency'] ?? '') : '';
    return $_SESSION['instance_currency'] = strtoupper($currency);
}

/**
 * The library every company picker should be drawn from.
 *
 * Companies became per-library when vendors and companies were merged, and the
 * engine's own list falls back to *its* session's working library when the
 * request does not say - which an API client cannot set, so it answered with
 * whatever the server happened to think, and with nothing when it thought
 * nothing. Every caller says now.
 *
 * @return array{library_id?: int}
 */
function companies_scope(): array
{
    $lib = working_library();
    return $lib === null ? [] : ['library_id' => (int) $lib['id']];
}

function field_value(array $record, string $key, $fallback = ''): string
{
    $raw = $record[$key] ?? null;
    if (is_array($raw) || is_object($raw) || $raw === null || $raw === '') {
        return e((string) $fallback);
    }
    return e((string) $raw);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = '/', array $query = []): string
{
    $u = BASE_PATH . $path;
    if ($query !== []) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

/**
 * Points at the core engine's own uploads, not a local file.
 *
 * The original checked is_file() on a local path to decide whether the
 * thumbnail variant existed yet, falling back to the original image if not.
 * This process has no filesystem access to the engine's uploads directory at
 * all - that check cannot be done here without a network round trip for
 * every image on a page, which is a worse trade than trusting that
 * resize_image() on the engine generates every variant together, which it
 * does. If that ever stops being true, this is where it would need to ask
 * the engine instead of assuming.
 */
function image_url(?string $filename, string $variant = 'display'): ?string
{
    if ($filename === null || $filename === '') {
        return null;
    }
    $map = ['thumb' => 'thumb_', 'display' => 'disp_', 'orig' => ''];
    $prefix = $map[$variant] ?? '';
    return rtrim((string) config('core_engine_uploads_url'), '/')
         . '/' . rawurlencode($prefix . $filename);
}

function redirect(string $path, array $query = [], string $fragment = ''): never
{
    $u = url($path, $query);
    if ($fragment !== '') {
        $u .= '#' . $fragment;
    }
    // 303, the same as the engine's own redirect().
    //
    // Without a status PHP sends 302, which says "the thing you asked for is
    // elsewhere" and leaves the method to the client's discretion. Nearly every
    // redirect here is the answer to a POST, where the point is precisely that
    // the next request must be a GET - which is what 303 says and 302 only
    // implies. Browsers do the right thing with both; anything scripted against
    // this, including tests/web.sh, does not have to guess.
    header('Location: ' . $u, true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/**
 * What was typed, and what was wrong with it, kept across the redirect.
 *
 * A form that refuses and comes back empty makes somebody retype four fields to
 * fix one - and the one they got wrong is rarely the one they remember. The
 * engine already answers with a field-keyed `details` object; this is the client
 * finally carrying it back to the form instead of imploding it into a sentence.
 *
 * Alongside flash() rather than inside it: a flash is a message about what
 * happened, and this is the state of a form. They are taken at different moments
 * - the message when the page renders, the values when the field does.
 *
 * Passwords are never kept. Somebody retyping a password is the point of asking
 * twice, and a password sitting in a session until the next page load is a
 * password stored for no reason.
 */
function keep_input(array $values, array $errors = []): void
{
    unset($values['password'], $values['password_confirm'], $values['_csrf']);
    $_SESSION['old_input']  = $values;
    $_SESSION['old_errors'] = $errors;
}

/** Read once, at the top of the render, and gone by the next request. */
function take_old_input(): array
{
    $old = ['values' => $_SESSION['old_input'] ?? [], 'errors' => $_SESSION['old_errors'] ?? []];
    unset($_SESSION['old_input'], $_SESSION['old_errors']);
    return $old;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Session expired. Go back, reload the page and try again.');
    }
}

function render(string $template, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/templates/' . $template . '.php';
    $content = ob_get_clean();
    require APP_ROOT . '/templates/layout.php';
}

/**
 * Stop, and show only that the data cannot be reached.
 *
 * Not render(): this must not go through layout.php. The layout draws the
 * navigation, the library switcher and the search box, and each of those is
 * built from its own API call - so on a database outage they would fail in turn
 * and the page would arrive as a complete-looking interface wrapped around an
 * empty catalogue. That reads as "everything is gone" rather than "nothing can
 * be asked", which is both frightening and false.
 *
 * $detail is for the log only and never reaches the page. See templates/engine_down.php.
 */
function engine_down(string $heading, string $explanation, string $detail = ''): never
{
    // Logged where an operator will find it, with enough to act on.
    error_log(sprintf(
        '[retrohive-web] %s - %s (%s %s)',
        $heading,
        $detail !== '' ? $detail : 'no detail given',
        $_SERVER['REQUEST_METHOD'] ?? '?',
        $_SERVER['REQUEST_URI'] ?? '?'
    ));

    // Any partly-built page is discarded rather than flushed. A controller can
    // fail halfway through render(), and half a layout followed by this one
    // would be worse than either.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $vars = ['heading' => $heading, 'explanation' => $explanation];
    extract($vars, EXTR_SKIP);
    require APP_ROOT . '/templates/engine_down.php';
    exit;
}

function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP_ROOT . '/templates/partials/' . $name . '.php';
}

/** Cut to length, on a whole character rather than mid multi-byte one. */
/** Cut to length, on a whole character rather than mid multi-byte one. */
/** A human label for a raw access level string, matching the engine's own access_label() exactly - most callers already get this from the API directly (library_to_api()'s own access_label field), this is only for building a picker of levels nothing has been fetched for yet. */
function access_label(string $level): string
{
    return [
        'none'        => 'No access',
        'viewer'      => 'Library Viewer',
        'contributor' => 'Library Contributor',
        'editor'      => 'Library Editor',
        'curator'     => 'Library Curator',
        'admin'       => 'Library Admin',
        'owner'       => 'Library Owner',
    ][$level] ?? $level;
}

function truncate(?string $text, int $len = 160): string
{
    $text = trim((string) $text);
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    return mb_substr($text, 0, $len - 1) . '…';
}

/**
 * A library access level, named the same way everywhere it's shown -
 * viewer, contributor, editor, curator, admin - rather than each page
 * that displays one calling ucfirst() on the raw value directly and
 * getting five different, undecorated words instead of one shared
 * vocabulary. "Library " prefixed on every one of them: read on its
 * own, "Admin" is ambiguous between this and the instance-wide role of
 * the same name, and the two are not the same thing.
 */
function access_level_label(?string $level): string
{
    return match ($level) {
        'viewer'      => 'Library Viewer',
        'contributor' => 'Library Contributor',
        'editor'      => 'Library Editor',
        'curator'     => 'Library Curator',
        'admin'       => 'Library Administrator',
        'owner'       => 'Owner',
        default       => ucfirst((string) $level),
    };
}

/**
 * The instance-wide role - admin or user - named the same way
 * everywhere it's shown, the same reasoning access_level_label() gives
 * for library access: "Admin" alone is ambiguous with a library's own
 * Administrator level, and the two govern completely different things.
 */
function instance_role_label(?string $role): string
{
    return match ($role) {
        'admin' => 'Instance Administrator',
        'user'  => 'Instance User',
        default => ucfirst((string) $role),
    };
}

function not_found(string $message = 'Nothing here.'): never
{
    http_response_code(404);
    render('404', ['pageTitle' => 'Not found', 'message' => $message]);
    exit;
}
