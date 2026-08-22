<?php
declare(strict_types=1);

/**
 * Machines - the last of the taxonomy family to get a client screen, and
 * the one with the highest bar: the API requires ownership of the library,
 * not merely curation, matched to can_edit_platform() rather than reused
 * from a looser check by habit.
 *
 * No library picker of its own, the same reasoning locations and
 * companies already settled on: the header's own library selector is the
 * one control for that choice, and a second one here could disagree with
 * it. Posted as a hidden field so the request still states what it meant.
 */
function platforms_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/platforms', ['library_id' => $lib['id']]);
    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('platforms/index', ['pageTitle' => 'Platforms', 'rows' => [], 'vendors' => [], 'library' => $lib]);
        return;
    }

    render('platforms/index', [
        'pageTitle' => 'Platforms',
        'rows'      => $body['data'] ?? [],
        // The vendor picker offers makers of hardware, this library's own -
        // the same restriction the real screen applies, and the reason it
        // points anyone who finds the list empty at Companies to fix the
        // actual cause rather than a symptom here.
        'vendors'   => platforms_hardware_vendors($client),
        'library'   => $lib,
    ]);
}

function platforms_hardware_vendors(CoreEngineClient $client): array
{
    [$body, $status] = $client->get('/companies', companies_scope());
    if ($status !== 200) {
        return [];
    }
    return array_values(array_filter($body['data'] ?? [], static function (array $c): bool {
        return in_array('hardware', $c['makes'] ?? [], true);
    }));
}

/**
 * The form for a new platform, on its own page.
 *
 * The same shape People has: a button on the list opens this, saving comes back.
 * It needs the vendor list the panel used to get from the index render, so it
 * asks for the same thing rather than a second version of it.
 */
function platforms_new(): void
{
    $client = CoreEngineClient::forSession();
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    render('platforms/form', [
        'pageTitle' => 'New platform',
        'vendors'   => platforms_hardware_vendors($client),
        'library'   => $lib,
    ]);
}

function platforms_save(): void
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
        [$body, $status] = $client->delete('/platforms/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Removed.');
        }
        redirect('/platforms');
    }

    // Back to the form that was being filled in, not to the list.
    //
    // A refusal that lands on the list has thrown away what somebody typed and
    // says why somewhere they are no longer looking. Only for a new one: an edit
    // posts from a row on the list itself, and there is nowhere else to send it.
    $backTo = $id === null ? '/platforms/new' : '/platforms';

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the platform a name.');
        redirect($backTo);
    }

    $vendorRaw = (string) ($_POST['vendor_id'] ?? '');
    $payload = [
        'name'            => $name,
        'vendor_id'       => $vendorRaw !== '' ? (int) $vendorRaw : null,
        'year_introduced' => trim((string) ($_POST['year_introduced'] ?? '')) !== ''
            ? (int) $_POST['year_introduced'] : null,
        'accent_color'    => trim((string) ($_POST['accent_color'] ?? '')) !== ''
            ? trim((string) $_POST['accent_color']) : '#a6adc8',
        // Which sections this platform takes part in.
        //
        // Guarded by a marker field, like the compatibility lists: the tick
        // boxes post nothing when all are cleared, and without the marker that
        // is indistinguishable from a form that never showed them. The engine
        // refuses an empty set rather than writing one, which is right - a
        // platform in no section cannot be filed under or browsed - so the error
        // comes back and says so.
        'domains'         => isset($_POST['domains_shown'])
            ? array_values(array_filter(
                (array) ($_POST['domains'] ?? []),
                fn($d) => in_array($d, ['hardware', 'software', 'video', 'audio'], true)
              ))
            : null,
    ];

    if ($payload['domains'] === null) {
        unset($payload['domains']);
    }

    if ($id === null) {
        $payload['library_id'] = $libraryId;
        [$body, $status] = $client->post('/platforms', $payload);
        $verb = 'add';
    } else {
        [$body, $status] = $client->patch('/platforms/' . $id, $payload);
        $verb = 'save';
    }

    if ($status !== 200 && $status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? "Could not $verb that."));
        redirect('/platforms');
    }

    flash('ok', $id === null ? $name . ' added, with a branch of its own in the category tree.' : 'Saved.');
    redirect('/platforms');
}
