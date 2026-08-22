<?php
declare(strict_types=1);

/**
 * Directory authentication - configuration, group mapping, and testing
 * a connection before committing to it, admin only. Unlike metadata
 * sources, saving a directory never requires a test - there is no
 * confirmation checkbox here gating the save. Testing is a separate,
 * optional action, the same real distinction the engine's own API
 * makes: a Test button beside Save, working on whatever is currently
 * on screen rather than only on what was last saved.
 */
function auth_methods_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/auth-methods');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('auth_methods/index', ['pageTitle' => 'Authentication', 'methods' => []]);
        return;
    }

    render('auth_methods/index', ['pageTitle' => 'Authentication', 'methods' => $body['data'] ?? []]);
}

/**
 * The directory params a form actually submits, read once and shared
 * by create, save, and test so the three cannot drift out of step with
 * each other over which fields exist.
 */
function auth_method_params_from_post(): array
{
    return [
        'host'          => trim((string) ($_POST['host'] ?? '')),
        'port'          => (int) ($_POST['port'] ?? 636),
        // Encrypted or not, as a tick box.
        //
        // The old screen offered LDAPS, STARTTLS and None in a select, and the
        // real one has offered a single "Encrypted (LDAPS)" tick for a while:
        // STARTTLS on 389 and LDAPS on 636 are one decision presented as two,
        // and the port field beside it already carries the difference for
        // anybody running a non-standard setup. A select still submitting
        // `encryption` is honoured, so an older bookmark or a script does not
        // break - the tick box is read only when the select is absent.
        'encryption'    => in_array($_POST['encryption'] ?? '', ['none', 'starttls', 'ldaps'], true)
            ? $_POST['encryption']
            : (isset($_POST['encrypted']) ? 'ldaps' : 'none'),
        // Nothing to validate on an unencrypted connection, and the form
        // disables the box rather than hiding it - a disabled box posts
        // nothing, so this would read false anyway. Said explicitly because
        // relying on that is relying on the form.
        'verify_cert'   => isset($_POST['verify_cert'])
            && (isset($_POST['encrypted']) || ($_POST['encryption'] ?? '') !== 'none'),
        'timeout'       => max(1, min(60, (int) ($_POST['timeout'] ?? 5))),
        'base_dn'       => trim((string) ($_POST['base_dn'] ?? '')),
        'bind_dn'       => trim((string) ($_POST['bind_dn'] ?? '')),
        // Blank means "keep the stored one" - the engine's own rule,
        // relied on here rather than duplicated: an empty string is
        // sent through unchanged, and the server treats it as absence.
        'bind_password' => (string) ($_POST['bind_password'] ?? ''),
        'user_group'    => trim((string) ($_POST['user_group'] ?? '')),
        'admin_group'   => trim((string) ($_POST['admin_group'] ?? '')),
        'autocreate'    => isset($_POST['autocreate']),
        'sync_on_login' => isset($_POST['sync_on_login']),
    ];
}

function auth_methods_new_form(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }
    render('auth_methods/new', [
        'pageTitle' => 'Add a directory',
        // Read once and cleared, so a refresh does not redisplay an old answer.
        'inspection' => auth_take_inspection(),
    ]);
}

function auth_methods_create(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the directory a name.');
        redirect('/auth-methods/new');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/auth-methods', [
        'type'        => ($_POST['type'] ?? 'ldap') === 'ad' ? 'ad' : 'ldap',
        'name'        => $name,
        'description' => trim((string) ($_POST['description'] ?? '')),
        'is_enabled'  => isset($_POST['is_enabled']),
        'sort_order'  => (int) ($_POST['sort_order'] ?? 10),
        'params'      => auth_method_params_from_post(),
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/auth-methods/new');
    }

    flash('ok', $name . ' added.');
    redirect('/auth-methods/' . (int) $body['data']['id'] . '/edit');
}

/**
 * Test whatever is currently in the form - a brand new directory that
 * has never been saved, or an existing one with edits not yet
 * committed. Neither creates nor changes a stored row; the result is
 * shown back on the same page the test was pressed from.
 */
function auth_methods_test(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $id = (int) ($_POST['id'] ?? 0);

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/auth-methods/test', [
        'id'     => $id,
        'type'   => ($_POST['type'] ?? 'ldap') === 'ad' ? 'ad' : 'ldap',
        'params' => auth_method_params_from_post(),
    ]);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not run the test.');
    } else {
        $result = $body['data'] ?? [];
        $extra = !empty($result['details']) ? ' ' . implode(' ', $result['details']) : '';
        flash(!empty($result['ok']) ? 'ok' : 'error', ($result['message'] ?? 'No answer.') . $extra);
    }

    redirect($id > 0 ? '/auth-methods/' . $id . '/edit' : '/auth-methods/new');
}

/**
 * Look up one person against a directory.
 *
 * The report is put in the session rather than a flash, because it is a table
 * rather than a sentence - who the directory says they are, which groups they
 * are in, and whether that is enough. Read once and cleared by the page that
 * shows it, so a refresh does not redisplay yesterday's answer.
 */
function auth_methods_inspect(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $to = $id > 0 ? '/auth-methods/' . $id . '/edit' : '/auth-methods/new';
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    if ($identifier === '') {
        flash('error', 'Type a username or email address to look up.');
        redirect($to);
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/auth-methods/inspect', [
        'id'         => $id,
        'type'       => ($_POST['type'] ?? 'ldap') === 'ad' ? 'ad' : 'ldap',
        'params'     => auth_method_params_from_post(),
        'identifier' => $identifier,
    ]);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not run the lookup.');
    } else {
        $_SESSION['ldap_inspect'] = $body['data'] ?? null;
    }
    redirect($to);
}

function auth_methods_edit(int $id): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/auth-methods');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/auth-methods');
    }

    $method = null;
    foreach ($body['data'] ?? [] as $m) {
        if ((int) $m['id'] === $id) {
            $method = $m;
            break;
        }
    }
    if ($method === null) {
        not_found('No directory with that id.');
    }

    $groups = [];
    if (empty($method['is_protected'])) {
        [$groupsBody] = $client->get('/admin/auth-methods/' . $id . '/groups');
        $groups = $groupsBody['data'] ?? [];
    }

    [$libsBody] = $client->get('/admin/libraries');

    render('auth_methods/edit', [
        'pageTitle' => 'Edit ' . $method['name'], 'method' => $method,
        'groups' => $groups, 'libraries' => $libsBody['data'] ?? [],
        'inspection' => auth_take_inspection(),
    ]);
}

function auth_methods_save(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        [$body, $status] = $client->delete('/admin/auth-methods/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Directory removed.');
        }
        redirect('/auth-methods');
    }

    if ($action === 'toggle') {
        [$body, $status] = $client->patch('/admin/auth-methods/' . $id, [
            'is_enabled' => ($_POST['is_enabled'] ?? '') === '1',
        ]);
        if ($status !== 200) {
            flash('error', $body['error']['message'] ?? 'Could not change that.');
        }
        redirect('/auth-methods');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the directory a name.');
        redirect('/auth-methods/' . $id . '/edit');
    }

    [$body, $status] = $client->patch('/admin/auth-methods/' . $id, [
        'name'        => $name,
        'description' => trim((string) ($_POST['description'] ?? '')),
        'sort_order'  => (int) ($_POST['sort_order'] ?? 10),
        'params'      => auth_method_params_from_post(),
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/auth-methods/' . $id . '/edit');
    }

    flash('ok', 'Saved.');
    redirect('/auth-methods/' . $id . '/edit');
}

function auth_group_maps_create(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $group = trim((string) ($_POST['group_name'] ?? ''));
    if ($group === '') {
        flash('error', 'Give the directory group name or DN.');
        redirect('/auth-methods/' . $id . '/edit');
    }

    $grants = [];
    foreach ((array) ($_POST['library'] ?? []) as $libId => $level) {
        if (in_array($level, ['viewer', 'contributor', 'editor', 'curator', 'admin'], true)) {
            $grants[(int) $libId] = $level;
        }
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/auth-methods/' . $id . '/groups', [
        'group_name'     => $group,
        'role'           => ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user',
        'default_access' => (string) ($_POST['default_access'] ?? 'none'),
        'library_grants' => $grants,
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
    } else {
        flash('ok', 'Group mapping added.');
    }
    redirect('/auth-methods/' . $id . '/edit');
}

function auth_group_maps_delete(int $id, int $mapId): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/admin/auth-methods/' . $id . '/groups/' . $mapId);
    if ($status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not remove that.');
    } else {
        flash('ok', 'Group mapping removed.');
    }
    redirect('/auth-methods/' . $id . '/edit');
}

/** The last lookup's report, taken out of the session as it is read. */
function auth_take_inspection(): ?array
{
    $report = $_SESSION['ldap_inspect'] ?? null;
    unset($_SESSION['ldap_inspect']);
    return is_array($report) ? $report : null;
}
