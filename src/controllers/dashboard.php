<?php
declare(strict_types=1);

/**
 * The overview - what the collection actually contains, across every
 * library this account can reach, or narrowed to one via the same
 * per-shelf tabs the real app's own dashboard offers. Totals and every
 * breakdown are one call to the engine's own GET /stats, now accepting
 * the same optional library_id this client's other pickers already
 * gained; the tab list is the same GET /libraries the library switcher
 * already uses, not a new call. Recent additions and top-rated entries
 * are two further calls to /items, scoped to sort=added and sort=rating
 * respectively.
 */
function dashboard_index(): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    [$libsBody] = $client->get('/libraries');
    $joined = $libsBody['data'] ?? [];

    $wantSlug = trim((string) ($_GET['library'] ?? ''));
    $only = null;
    foreach ($joined as $l) {
        if ((string) ($l['slug'] ?? '') === $wantSlug) {
            $only = (int) $l['id'];
            break;
        }
    }

    $statsQuery = $only === null ? [] : ['library_id' => $only];
    [$body, $status] = $client->get('/stats', $statsQuery);

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('dashboard', [
            'pageTitle' => config('app_name'), 'stats' => null, 'recent' => [], 'topRated' => [],
            'tabLibs' => $joined, 'tabCurrent' => $wantSlug,
        ]);
        return;
    }

    // Narrowed the same way /items itself is now narrowed elsewhere in
    // this client - by the working library's own slug, not the
    // library_id /stats above uses. Previously believed to be a real,
    // known gap ("/items itself has no equivalent filter"); it does -
    // build_item_filters() already reads a library slug the same way
    // /libraries?library=slug does, this just hadn't been found yet
    // when that comment was written.
    $itemsQuery = ['status' => 'owned', 'per_page' => 8];
    if ($wantSlug !== '') {
        $itemsQuery['library'] = $wantSlug;
    }
    [$recentBody]   = $client->get('/items', $itemsQuery + ['sort' => 'added']);
    [$topRatedBody] = $client->get('/items', $itemsQuery + ['sort' => 'rating']);
    // rating IS NULL sorts last but is not excluded - an entry with no
    // rating at all does not belong in "top rated".
    $topRated = array_values(array_filter($topRatedBody['data'] ?? [], fn($r) => ($r['rating'] ?? null) !== null));

    render('dashboard', [
        'pageTitle' => config('app_name'),
        'stats'     => $body['data'],
        'recent'    => $recentBody['data'] ?? [],
        'topRated'  => $topRated,
        'tabLibs'   => $joined,
        'tabCurrent' => $wantSlug,
    ]);
}
