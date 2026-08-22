<?php
declare(strict_types=1);

/**
 * What a credit can be - Director, Composer - each tagged with which
 * domain(s) it applies to, the same domains set platforms and companies
 * already carry. This is the list a title's own credits picker reads from,
 * filtered to that title's domain - the reason this screen exists at all
 * rather than a free-text role field.
 */
/**
 * The form for a new credit role, on its own page - the shape People has.
 */
function credit_roles_new(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }
    render('credit_roles/form', ['pageTitle' => 'New credit role', 'library' => $lib]);
}

function credit_roles_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/credit-roles', ['library_id' => $lib['id']]);
    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('credit_roles/index', ['pageTitle' => 'Credit roles', 'rows' => [], 'library' => $lib]);
        return;
    }

    render('credit_roles/index', ['pageTitle' => 'Credit roles', 'rows' => $body['data'] ?? [], 'library' => $lib]);
}

function credit_roles_save(): void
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
        [$body, $status] = $client->delete('/credit-roles/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Removed.');
        }
        redirect('/credit-roles');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the role a name.');
        redirect('/credit-roles');
    }
    $domains = array_values(array_intersect(
        ['hardware', 'software', 'video', 'audio'],
        (array) ($_POST['domains'] ?? [])
    ));
    if ($domains === []) {
        flash('error', 'Choose at least one domain this role applies to.');
        redirect('/credit-roles');
    }

    if ($id === null) {
        [$body, $status] = $client->post('/credit-roles', [
            'library_id' => (int) $lib['id'],
            'name'       => $name,
            'domains'    => $domains,
        ]);
        $verb = 'add';
    } else {
        [$body, $status] = $client->patch('/credit-roles/' . $id, [
            'name'    => $name,
            'domains' => $domains,
        ]);
        $verb = 'save';
    }

    if ($status !== 200 && $status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? "Could not $verb that."));
        redirect('/credit-roles');
    }

    flash('ok', $id === null ? $name . ' added.' : 'Saved.');
    redirect('/credit-roles');
}
