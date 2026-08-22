<?php
declare(strict_types=1);

/**
 * Free-form labels for anything the fixed fields do not cover - instance-
 * wide, unlike locations or titles, since tags carry no library_id at all.
 * The API gates writes on "curates at least one library" rather than a
 * specific one, for exactly that reason - see api_tags_create()'s own
 * comment on the engine side for the real nuance behind that check.
 */
/**
 * The form for a new tag, on its own page - the shape People has.
 *
 * Tags are instance-wide, so unlike the others this needs nothing fetched: the
 * form is a name and a colour.
 */
function tags_new(): void
{
    render('tags/form', ['pageTitle' => 'New tag']);
}

function tags_index(): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/tags');

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('tags/index', ['pageTitle' => 'Tags', 'rows' => []]);
        return;
    }

    render('tags/index', ['pageTitle' => 'Tags', 'rows' => $body['data'] ?? []]);
}

/**
 * One page, a form per row - the same shape locations_save() already
 * uses, and the same reason: an action field carries what a plain HTML
 * form cannot send as a real HTTP verb, translated into the right one
 * before it reaches the API.
 */
function tags_save(): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $action = (string) ($_POST['action'] ?? 'save');
    $id     = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;

    if ($action === 'delete' && $id !== null) {
        [$body, $status] = $client->delete('/tags/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Removed.');
        }
        redirect('/tags');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the tag a name.');
        redirect('/tags');
    }

    if ($id === null) {
        [$body, $status] = $client->post('/tags', ['name' => $name]);
        $verb = 'add';
    } else {
        [$body, $status] = $client->patch('/tags/' . $id, ['name' => $name]);
        $verb = 'save';
    }

    if ($status !== 200 && $status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? "Could not $verb that."));
        redirect('/tags');
    }

    flash('ok', $id === null ? $name . ' added.' : 'Saved.');
    redirect('/tags');
}
