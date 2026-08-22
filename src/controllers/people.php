<?php
declare(strict_types=1);

/**
 * Directors, artists, authors - people, not companies. Curator-or-better
 * on the library, the same bar companies already sets - the API enforces
 * this itself, so a contributor submitting this form gets a real 403 back
 * rather than the form silently not being offered.
 *
 * No separate show page the way companies has one: a person has no
 * developed/published cross-reference to display, just their own fields -
 * so this list edits and saves back to itself, closer to tags than to
 * companies.
 */
function people_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/people', ['library_id' => $lib['id']]);
    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('people/index', ['pageTitle' => 'People', 'rows' => [], 'library' => $lib]);
        return;
    }

    render('people/index', ['pageTitle' => 'People', 'rows' => $body['data'] ?? [], 'library' => $lib]);
}

function people_new(): void
{
    render('people/form', ['pageTitle' => 'New person', 'person' => null]);
}

function people_edit(int $id): void
{
    $client = CoreEngineClient::forSession();
    $lib = working_library();
    [$body, $status] = $client->get('/people', ['library_id' => $lib['id'] ?? 0]);
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/people');
    }
    $person = null;
    foreach ($body['data'] ?? [] as $p) {
        if ((int) ($p['id'] ?? 0) === $id) {
            $person = $p;
            break;
        }
    }
    if ($person === null) {
        not_found('No such person on file.');
    }

    render('people/form', ['pageTitle' => 'Edit ' . $person['name'], 'person' => $person]);
}

/** What the API accepts, read from $_POST. */
function people_payload(): array
{
    $payload = [
        'name'          => trim((string) ($_POST['name'] ?? '')),
        'website'       => trim((string) ($_POST['website'] ?? '')) !== '' ? trim((string) $_POST['website']) : null,
        'wikipedia_url' => trim((string) ($_POST['wikipedia_url'] ?? '')) !== '' ? trim((string) $_POST['wikipedia_url']) : null,
        'notes'         => trim((string) ($_POST['notes'] ?? '')) !== '' ? trim((string) $_POST['notes']) : null,
    ];
    foreach (['born_year', 'died_year'] as $f) {
        $v = trim((string) ($_POST[$f] ?? ''));
        $payload[$f] = $v !== '' && ctype_digit($v) ? (int) $v : null;
    }
    return $payload;
}

function people_store(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $payload = people_payload();
    if ($payload['name'] === '') {
        flash('error', 'Give the person a name.');
        redirect('/people/new');
    }
    $payload['library_id'] = (int) $lib['id'];

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/people', $payload);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/people/new');
    }

    flash('ok', 'Person added.');
    redirect('/people');
}

function people_update_action(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/people/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/people/' . $id . '/edit');
        }
        flash('ok', 'Person removed.');
        redirect('/people');
    }

    $payload = people_payload();
    if ($payload['name'] === '') {
        flash('error', 'Give the person a name.');
        redirect('/people/' . $id . '/edit');
    }

    [$body, $status] = $client->patch('/people/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/people/' . $id . '/edit');
    }

    flash('ok', 'Person saved.');
    redirect('/people');
}
