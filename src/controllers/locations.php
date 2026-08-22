<?php
declare(strict_types=1);

/**
 * Where things physically are - full editing, not just a list. The engine's
 * locations API has real REST verbs already proven live; this file
 * translates a browser form into them the same way the engine's own manage
 * screen translates one into a single multiplexed action - a plain HTML
 * form only ever sends GET or POST, so POST carries an action field, and
 * the right verb happens underneath regardless of what the browser itself
 * is willing to submit.
 */
function locations_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/locations', ['library_id' => (int) $lib['id']]);

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('locations/index', ['pageTitle' => 'Locations', 'rows' => [], 'library' => $lib, 'subtrees' => []]);
        return;
    }

    $rows = $body['data'] ?? [];

    render('locations/index', [
        'pageTitle' => 'Locations',
        'rows'      => $rows,
        'library'   => $lib,
        // Every row's own subtree, so the template can leave a place out of
        // its own "part of" picker without a second request - the engine
        // refuses a loop either way; this just keeps an obviously wrong
        // choice from being offered in the first place.
        'subtrees'  => locations_subtree_map($rows),
    ]);
}

/**
 * id => [itself, every descendant], computed from the flat list the API
 * already returns rather than asked for again - the same information
 * location_subtree_ids() answers server-side, derived here from data
 * already in hand instead of a second round trip per row.
 */
function locations_subtree_map(array $rows): array
{
    $childrenOf = [];
    foreach ($rows as $r) {
        $childrenOf[(int) ($r['parent_id'] ?? 0)][] = (int) $r['id'];
    }
    $map = [];
    $walk = function (int $id) use (&$walk, &$map, $childrenOf): array {
        if (isset($map[$id])) {
            return $map[$id];
        }
        $set = [$id];
        foreach ($childrenOf[$id] ?? [] as $childId) {
            $set = array_merge($set, $walk($childId));
        }
        return $map[$id] = $set;
    };
    foreach ($rows as $r) {
        $walk((int) $r['id']);
    }
    return $map;
}

/**
 * One page, a form per row, the same shape the engine's own manage screen
 * already uses - and the same reason: you set a room up once, then come
 * back twice a year to add a shelf, and a wizard optimised for the first
 * visit makes the other two annoying. Three actions multiplexed through one
 * POST because a plain HTML form only ever sends GET or POST; the API
 * underneath still gets the real verb - POST, PATCH or DELETE - this is
 * just what a browser is willing to submit.
 */
function locations_save(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }
    $libraryId = (int) $lib['id'];
    $client = CoreEngineClient::forSession();

    $action = (string) ($_POST['action'] ?? 'save');
    $id     = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;

    if ($action === 'delete' && $id !== null) {
        [$body, $status] = $client->delete('/locations/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Removed.');
        }
        redirect('/locations');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the place a name.');
        redirect('/locations');
    }

    $floorRaw = trim((string) ($_POST['floor_level'] ?? ''));
    $payload = [
        'name'        => $name,
        'parent_id'   => (int) ($_POST['parent_id'] ?? 0) > 0 ? (int) $_POST['parent_id'] : null,
        'floor_level' => $floorRaw === '' ? null : (int) $floorRaw,
        'notes'       => trim((string) ($_POST['notes'] ?? '')) !== '' ? trim((string) $_POST['notes']) : null,
    ];

    if ($id === null) {
        $payload['library_id'] = $libraryId;
        [$body, $status] = $client->post('/locations', $payload);
        $verb = 'add';
    } else {
        [$body, $status] = $client->patch('/locations/' . $id, $payload);
        $verb = 'save';
    }

    if ($status !== 200 && $status !== 201) {
        // The engine's own validation messages, field by field where it has
        // one - the same "There is already a..." and loop-prevention text
        // the core app's own form shows, not a second copy of that wording
        // invented here.
        $detail = $body['error']['details'] ?? [];
        $message = $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? "Could not $verb that.");
        flash('error', $message);
        redirect('/locations');
    }

    flash('ok', $id === null ? $name . ' added.' : 'Saved.');
    redirect('/locations');
}
