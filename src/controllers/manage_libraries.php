<?php
declare(strict_types=1);

/**
 * Instance Libraries - the site administrator's overview of every
 * non-personal library, whether or not this account is a member of it.
 * A client for the already-complete /admin/libraries. Read-only for now:
 * the admin-force actions the real page also offers (enable/disable,
 * forcing ownership onto a new account, purging one entirely) have no
 * API yet - only the owner-level PATCH this client already uses for its
 * own library editing - so those stay a real, separate piece rather than
 * being half-built against an endpoint that isn't there.
 */
function manage_libraries_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/libraries');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('manage_libraries', ['pageTitle' => 'Instance Libraries', 'libraries' => [], 'hasShared' => true, 'users' => []]);
        return;
    }

    $others = array_values(array_filter($body['data'] ?? [], fn($l) => empty($l['is_personal'])));
    $hasShared = array_filter($others, fn($l) => ($l['kind'] ?? '') === 'public') !== [];

    [$usersBody] = $client->get('/admin/users');
    $activeAccounts = array_values(array_filter($usersBody['data'] ?? [], fn($u) => !empty($u['is_active'])));

    render('manage_libraries', [
        'pageTitle' => 'Instance Libraries', 'libraries' => $others, 'hasShared' => $hasShared,
        'users' => $activeAccounts, 'manageId' => isset($_GET['manage']) ? (int) $_GET['manage'] : null,
    ]);
}

/**
 * Admin-force library actions - disable/enable, forcing ownership, and
 * purging one entirely. A client for last round's own new endpoints of
 * the same names, deliberately separate from the owner-level PATCH this
 * client already uses: an administrator acting on a library they may
 * not even be a member of needs different permission logic than an
 * owner editing their own.
 */
function manage_libraries_toggle(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $wantEnable = ($_POST['is_active'] ?? '') === '1';
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/libraries/' . $id . '/' . ($wantEnable ? 'enable' : 'disable'));

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not change that.');
    } else {
        flash('ok', $wantEnable ? 'Back in circulation.' : 'Disabled and hidden from everyone but administrators.');
    }
    redirect('/admin/libraries');
}

function manage_libraries_force_owner(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $userId = (int) ($_POST['user_id'] ?? 0);
    if ($userId <= 0) {
        flash('error', 'Pick an active account to own it.');
        redirect('/admin/libraries');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/libraries/' . $id . '/owner', ['user_id' => $userId]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not change that.'));
    } else {
        flash('ok', 'Now belongs to ' . ($body['data']['owner_username'] ?? 'the account chosen') . '.');
    }
    redirect('/admin/libraries');
}

function manage_libraries_purge(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/libraries/' . $id . '/purge', [
        'confirm_name' => trim((string) ($_POST['confirm_name'] ?? '')),
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not delete that.'));
    } else {
        $gone = $body['data']['gone'] ?? [];
        flash('ok', ($body['data']['name'] ?? 'The library') . ' deleted — '
            . (int) ($gone['entries'] ?? 0) . ' entries, ' . (int) ($gone['images'] ?? 0) . ' images gone.');
    }
    redirect('/admin/libraries');
}

/**
 * A shared example library - a client for the same
 * seed_shared_example_library() the installers already call at install
 * time, made reachable afterward for an instance that never had one:
 * an install that answered no, an older installer that never asked, or
 * a client pointed at an instance install.php cannot be re-run against.
 * Never touches a personal library - that is the whole point of this
 * existing as its own action rather than a checkbox on the populate
 * form personal libraries already use.
 */
function manage_libraries_create_example(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/example-library');

    if ($status !== 201) {
        flash('error', $body['error']['message'] ?? 'Could not create it.');
    } else {
        flash('ok', ($body['data']['name'] ?? 'The shared library') . ' created, with examples across hardware, software, video, and audio.');
    }
    redirect('/admin/libraries');
}
