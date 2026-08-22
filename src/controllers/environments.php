<?php
declare(strict_types=1);

/**
 * What a release runs under - Workbench, DOS, a console's BIOS - per
 * platform. The same shape credit roles and tags already used: a flat
 * list, inline edit-in-place forms, an add form at the bottom.
 */
/**
 * The form for a new environment, on its own page - the shape People has.
 *
 * It asks for the platforms the panel used to receive from the index render: an
 * environment belongs to a machine, and the picker is the whole point of the
 * form.
 */
function environments_new(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }
    $client = CoreEngineClient::forSession();
    [$pBody] = $client->get('/platforms', ['library_id' => $lib['id']]);
    render('environments/form', [
        'pageTitle' => 'New environment',
        'platforms' => $pBody['data'] ?? [],
        'library'   => $lib,
    ]);
}

function environments_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status]  = $client->get('/environments', ['library_id' => $lib['id']]);
    [$pBody, $pStatus] = $client->get('/platforms', ['library_id' => $lib['id']]);

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('environments/index', ['pageTitle' => 'Environments', 'rows' => [], 'platforms' => [], 'library' => $lib]);
        return;
    }

    render('environments/index', [
        'pageTitle' => 'Environments',
        'rows'      => $body['data'] ?? [],
        'platforms' => $pBody['data'] ?? [],
        'library'   => $lib,
    ]);
}

function environments_save(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    $action = (string) ($_POST['action'] ?? 'save');
    $id     = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;

    if ($action === 'delete' && $id !== null) {
        [$body, $status] = $client->delete('/environments/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Removed.');
        }
        redirect('/environments');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the environment a name.');
        redirect('/environments');
    }
    $platformId = (int) ($_POST['platform_id'] ?? 0);

    if ($id === null) {
        [$body, $status] = $client->post('/environments', [
            'library_id'  => (int) $lib['id'],
            'platform_id' => $platformId,
            'name'        => $name,
        ]);
        $verb = 'add';
    } else {
        [$body, $status] = $client->patch('/environments/' . $id, [
            'platform_id' => $platformId,
            'name'        => $name,
        ]);
        $verb = 'save';
    }

    if ($status !== 200 && $status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? "Could not $verb that."));
        redirect('/environments');
    }

    flash('ok', $id === null ? $name . ' added.' : 'Saved.');
    redirect('/environments');
}
