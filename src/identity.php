<?php
declare(strict_types=1);

/**
 * What every page's layout needs to know about the person looking at it, all
 * fetched from the engine instead of read from `users` directly.
 *
 * This file exists because of a real, structural finding: templates/layout.php
 * - the shell every single page renders inside - called current_user(),
 * joined_libraries() and unread_notification_count() directly, all three
 * reading the database. Converting one controller was not enough to prove
 * the pattern; the page shell itself needed the same treatment; that is what
 * made this the honest worked example rather than a demo that only works on
 * one screen.
 *
 * Cached per request, not per session: a token can be revoked on the engine
 * between one page load and the next, and asking fresh each time is what
 * makes that visible immediately rather than on whatever page happens to
 * call the API for its own reasons.
 */

/** @return array{id:int, username:string, display_name:?string, role:string}|null */
function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    if (!isset($_SESSION['api_token'])) {
        return $cached = null;
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/auth/me');
    return $cached = $status === 200 ? ($body['data']['user'] ?? null) : null;
}

/** @return array<int, array{id:int,name:string}> */
function joined_libraries(): array
{
    if (current_user() === null) {
        return [];
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/libraries');
    return $status === 200 ? ($body['data'] ?? []) : [];
}

function unread_notification_count(): int
{
    if (current_user() === null) {
        return 0;
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/notifications', ['unread' => '1']);
    return $status === 200 ? (int) ($body['meta']['unread'] ?? 0) : 0;
}

/**
 * How many library decisions are waiting on this account - invitations, and
 * offers of ownership.
 *
 * Cached for the request, because the menu is drawn on every page and this would
 * otherwise be a round trip per load. Not cached in the session: an invitation
 * arrives while somebody is already signed in, which is precisely when a badge
 * that only refreshes at sign-in would be wrong.
 *
 * A failure counts as none. A badge is an invitation to look at something, and
 * one raised because a request failed sends somebody to a page that will fail
 * too.
 */
function waiting_library_count(): int
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    if (current_user() === null) {
        return $cached = 0;
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/profile/libraries');
    return $cached = $status === 200 ? (int) ($body['meta']['waiting'] ?? 0) : 0;
}

/**
 * The rank order src/acl.php's access_levels() uses, copied as data rather
 * than as a function call - there is no database question here, only "which
 * of these words outranks which," and that ordering is safe to duplicate the
 * way a constant is, not the way a query is.
 */
const ACCESS_RANK = ['none' => 0, 'viewer' => 1, 'contributor' => 2, 'editor' => 3,
                     'curator' => 4, 'admin' => 5, 'owner' => 6];

/**
 * This account's small preferences, from the engine.
 *
 * Cached for the request and in the session, because the browser reads one on
 * every page load and a round trip for "cards or table" is a poor trade. The
 * session copy is refreshed whenever one is written, so the only way to see a
 * stale value is to change it from a second client mid-session - at which point
 * the worst outcome is opening in the wrong view once.
 *
 * @return array<string, string>
 */
function user_prefs_all(): array
{
    if (current_user() === null) {
        return [];
    }
    if (isset($_SESSION['prefs']) && is_array($_SESSION['prefs'])) {
        return $_SESSION['prefs'];
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/prefs');
    // A failure here must not break the page. Falling back to no preferences
    // means defaults, which is what a new account sees anyway.
    $prefs = $status === 200 && is_array($body['data'] ?? null) ? $body['data'] : [];
    return $_SESSION['prefs'] = array_map('strval', $prefs);
}

/** Write one, and keep the session copy in step. */
function user_pref_set(string $name, string $value): void
{
    if (current_user() === null) {
        return;
    }
    [$body, $status] = CoreEngineClient::forSession()->patch('/prefs', [$name => $value]);
    if ($status === 200 && is_array($body['data'] ?? null)) {
        $_SESSION['prefs'] = array_map('strval', $body['data']);
        return;
    }
    // The write failed - a read-only token, or the engine having a bad moment.
    // The session copy is updated anyway so the click the person just made is
    // honoured for this session rather than appearing to do nothing.
    $_SESSION['prefs'] = ($_SESSION['prefs'] ?? []) + [];
    $_SESSION['prefs'][$name] = $value;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && ($u['role'] ?? '') === 'admin';
}

/** Contributor access or better, somewhere - matches can_edit_anything(). */
function can_edit(): bool
{
    if (current_user() === null) {
        return false;
    }
    foreach (joined_libraries() as $lib) {
        if ((ACCESS_RANK[$lib['access'] ?? 'none'] ?? 0) >= ACCESS_RANK['contributor']) {
            return true;
        }
    }
    return false;
}

/**
 * Which library this session is working in - session state plus the list
 * the engine already sent, not a query. `$_GET['library']` may name one by
 * slug or id; failing that, whatever was chosen last; failing that, the
 * first one this account can reach at all. The original resolves a stray or
 * revoked id against `libraries` directly; here that same check is "is it
 * still in the list /libraries just returned," which is the same question
 * asked of the engine instead of the table.
 */
function working_library(): ?array
{
    if (current_user() === null) {
        return null;
    }
    $libs = joined_libraries();
    if ($libs === []) {
        return null;
    }

    $want = trim((string) ($_GET['library'] ?? ''));
    if ($want !== '' && $want !== 'all') {
        foreach ($libs as $lib) {
            if (($lib['slug'] ?? null) === $want || (string) ($lib['id'] ?? '') === $want) {
                $_SESSION['working_library'] = (int) $lib['id'];
                return $lib;
            }
        }
    }

    $held = (int) ($_SESSION['working_library'] ?? 0);
    foreach ($libs as $lib) {
        if ((int) $lib['id'] === $held) {
            return $lib;
        }
    }
    unset($_SESSION['working_library']);

    return $libs[0];
}

/** Admin, or curator-or-better on the working library. */
function can_manage_library(): bool
{
    if (is_admin()) {
        return true;
    }
    $lib = working_library();
    if ($lib === null) {
        return false;
    }
    return (ACCESS_RANK[$lib['access'] ?? 'none'] ?? 0) >= ACCESS_RANK['curator'];
}

/**
 * Hardware models need owner-level access on the *working* library, not
 * the curator bar most of Manage uses - matched to the API's own,
 * stricter gate. Named apart from the existing can_own_library(int $id),
 * which answers a different question (is this account the owner of a
 * specific, possibly-not-current library, for the switcher's Edit link) -
 * PHP has no overloading, and conflating the two by giving this one the
 * same name nearly shipped a genuine collision rather than a real fix.
 */
function can_own_working_library(): bool
{
    if (is_admin()) {
        return true;
    }
    $lib = working_library();
    if ($lib === null) {
        return false;
    }
    return (ACCESS_RANK[$lib['access'] ?? 'none'] ?? 0) >= ACCESS_RANK['owner'];
}

/**
 * Admin, or owner of this specific library - not necessarily the working
 * one. The library switcher in the layout offers an Edit link next to
 * whichever library is currently selected, and only its owner (or an
 * instance admin) may rename or delete it; a curator on it can arrange its
 * shelves but not the library itself.
 */
function can_own_library(int $id): bool
{
    if (is_admin()) {
        return true;
    }
    foreach (joined_libraries() as $lib) {
        if ((int) ($lib['id'] ?? 0) === $id) {
            return ($lib['access'] ?? 'none') === 'owner';
        }
    }
    return false;
}

/** GET /stats, for the footer count. */
function footer_stats(): array
{
    [$body, $status] = CoreEngineClient::forSession()->get('/stats');
    return $status === 200 ? $body['data'] : ['items' => 0, 'photos' => 0];
}
