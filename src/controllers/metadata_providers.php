<?php
declare(strict_types=1);

/**
 * Metadata sources - configuration only, the same honest split the API
 * itself keeps. Adding a source always means confirming it goes in
 * unchecked, since this client has no way to run the real check either -
 * the checkbox below is not a shortcut, it is the same "add it without
 * checking" the real form offers when its own check fails, made the only
 * path here rather than a way past a failure this client cannot detect.
 */
function metadata_providers_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/metadata-providers');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('metadata_providers/index', ['pageTitle' => 'Metadata sources', 'providers' => [], 'types' => []]);
        return;
    }

    render('metadata_providers/index', [
        'pageTitle' => 'Metadata sources',
        'providers' => $body['data'] ?? [],
        'types'     => $body['meta']['types'] ?? [],
    ]);
}

function metadata_providers_edit(int $id): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/metadata-providers');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/metadata-providers');
    }

    $provider = null;
    foreach ($body['data'] ?? [] as $p) {
        if ((int) $p['id'] === $id) {
            $provider = $p;
            break;
        }
    }
    if ($provider === null) {
        not_found('No source with that id.');
    }

    $credentials = $body['meta']['types'][$provider['type']]['credentials'] ?? [];
    render('metadata_providers/edit', [
        'pageTitle' => 'Edit ' . $provider['name'], 'provider' => $provider, 'credentials' => $credentials,
    ]);
}

function metadata_providers_create(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $type = trim((string) ($_POST['type'] ?? ''));
    if ($type === '') {
        flash('error', 'Choose a source to add.');
        redirect('/metadata-providers');
    }

    $client = CoreEngineClient::forSession();
    // No skip_probe: the engine tests the source and refuses to add one that
    // does not answer, which is what the old tick box was apologising for.
    [$body, $status] = $client->post('/admin/metadata-providers', ['type' => $type]);

    if ($status !== 201) {
        // A source that needs a key cannot pass a test with nothing filled in,
        // and that is not a failure worth refusing outright - it is the ordinary
        // first step. It is added unchecked, its settings are opened, and the
        // test runs when the settings are saved.
        //
        // Anything else - a source that is simply down, or one whose answer made
        // no sense - is refused, and the message says what the source said.
        if (($body['error']['code'] ?? '') === 'probe_failed' && !empty($body['error']['details']['needs_key'])) {
            [$body2, $status2] = $client->post('/admin/metadata-providers',
                                               ['type' => $type, 'skip_probe' => true]);
            if ($status2 === 201) {
                $newId = (int) ($body2['data']['id'] ?? 0);
                flash('ok', ($body2['data']['name'] ?? 'Added') . ' needs a key before it can be tested. Fill it in below.');
                redirect($newId > 0 ? '/metadata-providers/' . $newId . '/edit' : '/metadata-providers');
            }
        }
        $detail = $body['error']['details']['probe'] ?? null;
        flash('error', $detail ?? ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/metadata-providers');
    }

    $note = $body['meta']['note'] ?? null;

    // Straight into its settings when it has any.
    //
    // A source that needs a key or a contact address is not usable until one is
    // filled in, and the old flow dropped somebody back on the overview where
    // the only sign was a source sitting there not working. TheAudioDB with no
    // key looks exactly like TheAudioDB with a key until a lookup fails.
    //
    // A source with nothing to fill in - and several have nothing - goes back to
    // the overview as before, because there is no page worth showing.
    $new    = $body['data'] ?? [];
    $newId  = (int) ($new['id'] ?? 0);
    $params = (array) ($new['params'] ?? []);
    if ($newId > 0 && $params !== []) {
        flash('ok', ($note ?? 'Added.') . ' Fill in its settings below.');
        redirect('/metadata-providers/' . $newId . '/edit');
    }

    flash('ok', ($note ?? 'Added.'));
    redirect('/metadata-providers');
}

function metadata_providers_save(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/admin/metadata-providers/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Removed.');
        }
        redirect('/metadata-providers');
    }

    if (($_POST['action'] ?? '') === 'forget') {
        [$body, $status] = $client->post('/admin/metadata-providers/' . $id . '/forget');
        if ($status !== 200) {
            flash('error', $body['error']['message'] ?? 'Could not clear that.');
        } else {
            $n = (int) ($body['data']['forgotten'] ?? 0);
            flash('ok', $n === 0
                ? 'Nothing was cached.'
                : $n . ' cached answer' . ($n === 1 ? '' : 's') . ' forgotten.');
        }
        redirect('/metadata-providers');
    }

    if (($_POST['action'] ?? '') === 'toggle') {
        [$body, $status] = $client->patch('/admin/metadata-providers/' . $id, [
            'is_enabled' => ($_POST['is_enabled'] ?? '') === '1',
        ]);
        if ($status !== 200) {
            flash('error', $body['error']['message'] ?? 'Could not change that.');
        }
        redirect('/metadata-providers');
    }

    // Plain save: priority, and the params repeater's own parallel arrays
    // rebuilt into a key => value object.
    $keys   = (array) ($_POST['param_key'] ?? []);
    $values = (array) ($_POST['param_value'] ?? []);
    $params = [];
    foreach ($keys as $i => $key) {
        $key = trim((string) $key);
        if ($key === '') {
            continue;
        }
        $params[$key] = trim((string) ($values[$i] ?? ''));
    }

    // Credential fields, named cred_{key} by the form above rather than
    // sent as parallel arrays, since the set of them is already known
    // ahead of time. Left out entirely when blank - not sent as an
    // empty string - so a save that doesn't touch a secret leaves
    // whatever is already stored alone, the same "params only ever add
    // or update" rule the generic rows already follow.
    foreach ($_POST as $field => $value) {
        if (str_starts_with($field, 'cred_')) {
            $value = trim((string) $value);
            if ($value !== '') {
                $params[substr($field, 5)] = $value;
            }
        }
    }

    [$body, $status] = $client->patch('/admin/metadata-providers/' . $id, [
        'priority' => (int) ($_POST['priority'] ?? 100),
        'params'   => $params,
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/metadata-providers/' . $id . '/edit');
    }

    // The engine tests the source when its settings change and reports what
    // happened. Saying so is the point of filling in a key: a screen that says
    // "Saved." after a wrong key has told somebody nothing they needed.
    $meta = $body['meta'] ?? [];
    if (array_key_exists('probe_ok', $meta) && empty($meta['probe_ok'])) {
        flash('error', 'Saved, but the source did not answer: ' . (string) ($meta['probe_error'] ?? 'no reason given'));
        redirect('/metadata-providers/' . $id . '/edit');
    }

    flash('ok', array_key_exists('probe_ok', $meta) ? 'Saved, and the source answered.' : 'Saved.');
    redirect('/metadata-providers');
}
