<?php
declare(strict_types=1);

/**
 * Boxed-release templates - what a title made from one starts already
 * filled in with, not an ongoing reference to it. Owner-level, matching
 * hardware models rather than the real screen's own site-wide admin
 * gate - the API enforces this itself, so a curator submitting this form
 * gets a real 403 back rather than the form silently not being offered.
 *
 * The three child lists are here now: the fields a title made from this
 * model is asked, what the box should hold, and what it comes on. They
 * were the whole point of the table - a model with none of them says
 * only "this release is boxed", which the category already said - and
 * were left out of this client as a deliberate first-pass restraint that
 * had outlived itself. The engine's own screen has had them throughout;
 * what was missing was the API exposing them and this form drawing them.
 *
 * All three are replaced wholesale on save, which is the engine's own
 * rule: the rows on screen are the model's complete answer, and merging
 * them with what was there would invent a third list nobody wrote.
 */
function software_models_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/software-models', ['library_id' => $lib['id']]);
    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('software_models/index', ['pageTitle' => 'Packaging models', 'rows' => [], 'library' => $lib]);
        return;
    }

    render('software_models/index', ['pageTitle' => 'Packaging models', 'rows' => $body['data'] ?? [], 'library' => $lib]);
}

function software_models_new(): void
{
    $opts = software_models_form_options();
    render('software_models/form', [
        'pageTitle' => 'New model', 'model' => null,
        'platforms' => $opts['platforms'], 'categories' => $opts['categories'],
        'mediaOptions' => $opts['mediaOptions'],
    ]);
}

function software_models_edit(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/software-models/' . $id);
    if ($status === 404) {
        not_found('No such model on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/software-models');
    }

    $opts = software_models_form_options();
    render('software_models/form', [
        'pageTitle' => 'Edit ' . $body['data']['name'],
        'model'     => $body['data'],
        'platforms' => $opts['platforms'], 'categories' => $opts['categories'],
        'mediaOptions' => $opts['mediaOptions'],
    ]);
}

/** Software-domain categories, depth-first - the same tree-ordering fix applied to titles and items applies here for the same reason. */
function software_models_form_options(): array
{
    $client = CoreEngineClient::forSession();
    $lib = working_library();
    [$pBody] = $client->get('/platforms', $lib === null ? [] : ['library_id' => $lib['id']]);
    // No domain filter - this table now carries video and audio
    // packaging shapes as well as software's own (VHS clamshells and
    // vinyl sleeves alongside boxed disks), so the category picker
    // needs the whole tree, not just software's half of it.
    // One library's tree, matching the platform list beside it.
    //
    // Unscoped, a picker for filing an entry offered every branch of every
    // library the account can read - and choosing one would have filed the entry
    // into a different library's taxonomy than the entry itself belongs to. The
    // platform list here has always been scoped; the category list was not.
    [$cBody] = $client->get('/categories', $lib === null ? [] : ['library_id' => $lib['id']]);
    // What a release can come on, grouped as the engine groups it. Fetched
    // rather than hardcoded: the server validates against this exact list and
    // rejects anything else, so a copy here that drifted would produce a
    // select whose options the save silently drops.
    [$mBody] = $client->get('/meta');
    return [
        'platforms'    => $pBody['data'] ?? [],
        'categories'   => categories_depth_first($cBody['data'] ?? []),
        'mediaOptions' => $mBody['data']['media'] ?? [],
    ];
}

function software_models_payload(): array
{
    return [
        'platform_id' => (int) ($_POST['platform_id'] ?? 0) > 0 ? (int) $_POST['platform_id'] : null,
        'category_id' => (int) ($_POST['category_id'] ?? 0) > 0 ? (int) $_POST['category_id'] : null,
        'notes'       => trim((string) ($_POST['notes'] ?? '')) !== '' ? trim((string) $_POST['notes']) : null,
        // Always sent, even when empty - the API leaves a list alone when the
        // key is absent, so omitting an emptied list would mean the last row
        // could never be deleted.
        'fields'      => software_models_rows('field_label', [
                            'default_value' => 'field_value', 'hint' => 'field_hint']),
        'contents'    => software_models_rows('content_label', ['note' => 'content_note']),
        'media_list'  => software_models_media_rows(),
    ];
}

/**
 * Turn a set of parallel `name[]` inputs into a list of row objects.
 *
 * A row whose label is blank is dropped, because the form keeps a spare row at
 * the bottom to type into and an empty trailing row is the ordinary state of
 * the thing rather than a mistake. The other columns are read by index, which
 * is safe here because the browser posts every row of every array in document
 * order - a dropped row takes its own companions with it.
 *
 * @param array<string, string> $extra  payload key => POST field name
 * @return list<array<string, string|null>>
 */
function software_models_rows(string $labelField, array $extra = []): array
{
    $labels = (array) ($_POST[$labelField] ?? []);
    $out = [];
    foreach ($labels as $i => $label) {
        $label = trim((string) $label);
        if ($label === '') {
            continue;
        }
        $row = ['label' => $label];
        foreach ($extra as $key => $field) {
            $value = trim((string) (($_POST[$field][$i] ?? '')));
            $row[$key] = $value === '' ? null : $value;
        }
        $out[] = $row;
    }
    return $out;
}

/** The media rows, which are a select and a count rather than a label and a note. */
function software_models_media_rows(): array
{
    $media = (array) ($_POST['media_type'] ?? []);
    $qtys  = (array) ($_POST['media_qty'] ?? []);
    $out = [];
    foreach ($media as $i => $medium) {
        $medium = trim((string) $medium);
        if ($medium === '') {
            continue;
        }
        $out[] = [
            'medium'   => $medium,
            // Clamped here as well as at the server. A number input can be
            // emptied or given a negative, and one row saying "0 disks" is a
            // model that describes a box with nothing in it.
            'quantity' => max(1, min(999, (int) ($qtys[$i] ?? 1))),
        ];
    }
    return $out;
}

function software_models_store(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the model a name.');
        redirect('/software-models/new');
    }
    $payload = software_models_payload();
    $payload['name'] = $name;
    $payload['library_id'] = (int) $lib['id'];

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/software-models', $payload);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/software-models/new');
    }

    software_models_flash_saved($body, $name . ' added.');
    redirect('/software-models');
}

function software_models_update_action(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/software-models/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/software-models/' . $id . '/edit');
        }
        flash('ok', 'Removed. Titles made from it keep what it filled in.');
        redirect('/software-models');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the model a name.');
        redirect('/software-models/' . $id . '/edit');
    }
    $payload = software_models_payload();
    $payload['name'] = $name;

    [$body, $status] = $client->patch('/software-models/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/software-models/' . $id . '/edit');
    }

    software_models_flash_saved($body, 'Saved.');
    redirect('/software-models');
}

/**
 * The server tells us when it dropped a medium it does not have a word for.
 * Saying so matters: the model saves, and a list one row shorter than the one
 * that was submitted otherwise looks exactly like the save having failed.
 */
function software_models_flash_saved(array $body, string $ok): void
{
    $ignored = $body['meta']['media_ignored'] ?? [];
    if (is_array($ignored) && $ignored !== []) {
        flash('ok', $ok . ' One medium was not recognised and was left out: '
                  . implode(', ', array_map('strval', $ignored)) . '.');
        return;
    }
    flash('ok', $ok);
}
