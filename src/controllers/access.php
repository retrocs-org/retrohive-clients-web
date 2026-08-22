<?php
declare(strict_types=1);

/**
 * Library access - admin-only, a client for the real access page's own
 * user_grants()/access_save() logic via last round's new API. Pick an
 * account, see and rewrite which libraries it can reach and at what
 * level. Owner is never offered here - it changes by being offered and
 * accepted, not by this form - and a personal library keeps its owner
 * regardless of what else is submitted, the same guard the API itself
 * already enforces.
 */
function access_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$usersBody, $usersStatus] = $client->get('/admin/users');
    [$libsBody]                = $client->get('/admin/libraries');

    if ($usersStatus !== 200) {
        flash('error', $usersBody['error']['message'] ?? 'The server did not accept that request.');
        render('access', ['pageTitle' => 'Library access', 'users' => [], 'libraries' => [], 'subject' => null, 'grants' => []]);
        return;
    }

    $userId  = isset($_GET['user']) ? (int) $_GET['user'] : 0;
    $subject = null;
    $grants  = [];
    foreach ($usersBody['data'] ?? [] as $u) {
        if ((int) $u['id'] === $userId) {
            $subject = $u;
            break;
        }
    }
    if ($subject !== null) {
        [$grantsBody] = $client->get('/admin/users/' . $userId . '/access');
        $grants = $grantsBody['data'] ?? [];
    }

    render('access', [
        'pageTitle' => 'Library access',
        'users'     => $usersBody['data'] ?? [],
        'libraries' => $libsBody['data'] ?? [],
        'subject'   => $subject,
        'grants'    => $grants,
    ]);
}

function access_save(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $userId = (int) ($_POST['user_id'] ?? 0);
    if ($userId <= 0) {
        flash('error', 'Pick an account first.');
        redirect('/access');
    }

    // A level of 'none' means the row is submitted but should carry no
    // access at all - left out of the map entirely, matching the API's
    // own "absent means no access" rule.
    $access = [];
    foreach ((array) ($_POST['access'] ?? []) as $libraryId => $level) {
        if (in_array($level, ['viewer', 'contributor', 'editor', 'curator', 'admin'], true)) {
            $access[(int) $libraryId] = $level;
        }
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/admin/users/' . $userId . '/access', ['access' => $access]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/access', ['user' => $userId]);
    }

    flash('ok', 'Library access updated.');
    redirect('/access', ['user' => $userId]);
}
