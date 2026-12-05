<?php
declare(strict_types=1);

/**
 * Machines and the parts that go in them - one table, since the category
 * filed under already says which. Owner-level, not the curator bar most
 * of Manage uses - the API enforces this itself, so a curator submitting
 * this form gets a real 403 back rather than the form silently not being
 * offered; can_own_working_library() gates the New/Edit links here only
 * as the same courtesy every other screen already extends.
 *
 * Deliberately narrower than the real form: no interface_vocab_id
 * (a controlled vocabulary), no model_compatibility (which parts fit
 * which machines, a genuine many-to-many) - both real, separate pieces
 * of work. interface and fits_note stay free text, the API's own
 * fallback for whatever those two features do not yet cover.
 */
function hardware_models_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $role = isset($_GET['role']) && in_array($_GET['role'], ['machine', 'peripheral'], true)
        ? $_GET['role'] : 'machine';

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/hardware-models', ['library_id' => $lib['id'], 'role' => $role]);
    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('hardware_models/index', ['pageTitle' => 'Hardware models', 'rows' => [], 'library' => $lib, 'role' => $role]);
        return;
    }

    render('hardware_models/index', [
        'pageTitle' => $role === 'peripheral' ? 'Peripheral models' : 'Machine models',
        'rows'      => $body['data'] ?? [],
        'library'   => $lib,
        'role'      => $role,
    ]);
}

function hardware_models_new(): void
{
    $role = isset($_GET['role']) && in_array($_GET['role'], ['machine', 'peripheral'], true)
        ? $_GET['role'] : 'machine';
    $opts = hardware_models_form_options($role);
    render('hardware_models/form', [
        'pageTitle' => 'New model', 'model' => null, 'role' => $role,
        'platforms' => $opts['platforms'], 'categories' => $opts['categories'], 'vendors' => $opts['vendors'],
        'machineModels' => $opts['machine_models'],
    ]);
}

function hardware_models_edit(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/hardware-models/' . $id);
    if ($status === 404) {
        not_found('No such model on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/hardware-models');
    }

    $role = $body['data']['category']['role'] ?? 'machine';
    $opts = hardware_models_form_options($role);
    render('hardware_models/form', [
        'pageTitle' => 'Edit ' . $body['data']['name'],
        'model'     => $body['data'],
        'role'      => $role,
        'platforms' => $opts['platforms'], 'categories' => $opts['categories'], 'vendors' => $opts['vendors'],
        'machineModels' => $opts['machine_models'],
    ]);
}

/** Categories narrowed to the requested role - offering a structural branch or the other role as a "kind" was the exact confusion the real app's own comment on this screen describes. */
function hardware_models_form_options(string $role): array
{
    $client = CoreEngineClient::forSession();
    $lib = working_library();
    [$pBody] = $client->get('/platforms', $lib === null ? [] : ['library_id' => $lib['id']]);
    // One library's tree, matching the platform list beside it.
    //
    // Unscoped, a picker for filing an entry offered every branch of every
    // library the account can read - and choosing one would have filed the entry
    // into a different library's taxonomy than the entry itself belongs to. The
    // platform list here has always been scoped; the category list was not.
    [$cBody] = $client->get('/categories',
        ($lib === null ? [] : ['library_id' => $lib['id']]) + ['role' => $role]);
    [$vBody] = $client->get('/companies', companies_scope() + ['makes' => 'hardware']);
    // The machines a peripheral can be ticked as fitting. Only fetched for a
    // peripheral, since a machine never draws that section.
    $machines = [];
    if ($role === 'peripheral') {
        [$machBody] = $client->get('/hardware-models',
            ($lib === null ? [] : ['library_id' => $lib['id']]) + ['role' => 'machine']);
        $machines = $machBody['data'] ?? [];
    }
    return [
        'platforms'  => $pBody['data'] ?? [],
        'categories' => $cBody['data'] ?? [],
        'vendors'    => $vBody['data'] ?? [],
        'machine_models' => $machines,
    ];
}

/** What the API accepts, read from $_POST. */
function hardware_models_payload(): array
{
    $payload = [
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'platform_id' => (int) ($_POST['platform_id'] ?? 0) > 0 ? (int) $_POST['platform_id'] : null,
        'vendor_id'   => (int) ($_POST['vendor_id'] ?? 0) > 0 ? (int) $_POST['vendor_id'] : null,
        // No fits_note. The form asked for prose beside a real list, and its own
        // hint admitted the list is what the catalogue checks - two answers to
        // one question, one of them read by nothing. The column stays for a
        // model that arrived with one; nothing writes it from here.
        //
        // Not sent as null either: that would clear what the structure feed put
        // there, on every save of an unrelated field.
        //
        'interface'   => trim((string) ($_POST['interface'] ?? '')) !== '' ? trim((string) $_POST['interface']) : null,
        'notes'       => trim((string) ($_POST['notes'] ?? '')) !== '' ? trim((string) $_POST['notes']) : null,
    ];
    // Only when the section was drawn, so a machine's save never sends an empty
    // list and silently clears something it was never shown.
    // The specification fields, when the form drew them.
    //
    // Same marker rule as the compatibility list below: rows post nothing when
    // all are cleared, and without the marker that is indistinguishable from a
    // form that never showed them - which would empty the list on every save
    // from a screen that does not have it.
    if (isset($_POST['fields_shown'])) {
        $labels = (array) ($_POST['field_label'] ?? []);
        $rows   = [];
        foreach ($labels as $i => $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }
            // Read by index, which holds because the browser posts every row of
            // every array in document order - a dropped row takes its own
            // companions with it.
            $val = trim((string) ($_POST['field_value'][$i] ?? ''));
            // No hint. The column stays - a model synced from the structure
            // feed may carry one, and dropping it here would erase what a
            // template said the moment somebody saved an unrelated change. It is
            // simply no longer asked for: a third box on a form for what is a
            // name and a value, holding text that explains a label better
            // renamed.
            $rows[] = [
                'label'         => $label,
                'default_value' => $val === '' ? null : $val,
            ];
        }
        $payload['fields'] = $rows;
    }

    if (isset($_POST['compat_shown'])) {
        $payload['compatible_model_ids'] = array_values(array_filter(
            array_map('intval', (array) ($_POST['compatible_model_ids'] ?? [])),
            static fn(int $v): bool => $v > 0
        ));
    }
    $year = trim((string) ($_POST['year_from'] ?? ''));
    $payload['year_from'] = $year !== '' && ctype_digit($year) ? (int) $year : null;
    return $payload;
}

function hardware_models_store(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $role = (string) ($_POST['role'] ?? 'machine');
    if ($name === '') {
        flash('error', 'Give the model a name.');
        redirect('/hardware-models/new?role=' . urlencode($role));
    }
    $payload = hardware_models_payload();
    $payload['name'] = $name;
    $payload['library_id'] = (int) $lib['id'];

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/hardware-models', $payload);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/hardware-models/new?role=' . urlencode($role));
    }

    flash('ok', $name . ' added.');
    redirect('/hardware-models?role=' . urlencode($role));
}

function hardware_models_update_action(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $role = (string) ($_POST['role'] ?? 'machine');

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/hardware-models/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/hardware-models/' . $id . '/edit');
        }
        flash('ok', 'Removed.');
        redirect('/hardware-models?role=' . urlencode($role));
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the model a name.');
        redirect('/hardware-models/' . $id . '/edit');
    }
    $payload = hardware_models_payload();
    $payload['name'] = $name;

    [$body, $status] = $client->patch('/hardware-models/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/hardware-models/' . $id . '/edit');
    }

    flash('ok', 'Saved.');
    redirect('/hardware-models?role=' . urlencode($role));
}

function hardware_models_parts(int $id): void
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/hardware-models/' . $id . '/compatible-parts', ['page' => $page]);
    if ($status === 404) {
        not_found('No readable machine model with that id.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not load compatible parts.');
        redirect('/hardware-models');
    }
    render('hardware_models/parts', [
        'pageTitle' => 'Spare-parts finder', 'parts' => $body['data'], 'meta' => $body['meta'],
    ]);
}

function hardware_models_part_evidence(int $modelId, int $itemId): void
{
    csrf_verify();
    $note = trim((string) ($_POST['note'] ?? ''));
    $reference = trim((string) ($_POST['reference_url'] ?? ''));
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->put('/hardware-models/' . $modelId . '/compatible-parts/' . $itemId . '/evidence', [
        'kind' => (string) ($_POST['kind'] ?? ''),
        'note' => ($_POST['action'] ?? '') === 'clear' ? null : $note,
        'reference_url' => $reference === '' ? null : $reference,
    ]);
    if ($status === 204) {
        flash('ok', 'Compatibility evidence updated.');
    } else {
        flash('error', $body['error']['message'] ?? 'Could not save compatibility evidence.');
    }
    redirect('/hardware-models/' . $modelId . '/parts', ['page' => max(1, (int) ($_POST['page'] ?? 1))]);
}
