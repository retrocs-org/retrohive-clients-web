<?php
declare(strict_types=1);

/**
 * Developers and publishers - the worked example, now with real editing.
 *
 * Curator-or-better on the library, not just anyone who can write - the
 * API enforces this itself (can_structure_library(), the same check the
 * real manage screen's require_manage() delegates to), so a contributor
 * submitting this form gets a real 403 back with the real message rather
 * than the form silently not being offered. Simpler to let the server be
 * the one source of truth for who may do this than to duplicate the rule
 * here and risk the two disagreeing.
 *
 * The editor is on this page, not a page of its own.
 *
 * Clicking a company opens its form below the list, with the manage menu still
 * above it - the same shape the categories editor uses, and the reason is the
 * same: a company is one of half a dozen things a curator moves between, and a
 * separate page for each one loses the menu that says where you are. `?edit=`
 * carries which; saving comes back here.
 *
 * The logo is uploaded through the same drop zone the entry photos use, against
 * the endpoint that now exists for it.
 */
function companies_index(): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/companies', companies_scope());

    if ($status !== 200) {
        // The engine answered, and said no. A 401 here means the session's
        // token has been revoked on the server since this page loaded the
        // menu - the same situation the phone handles by signing out, which
        // is the honest thing to do here too rather than show an empty list
        // and let somebody wonder if they have no companies at all.
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('companies/index', ['pageTitle' => 'Companies', 'rows' => []]);
        return;
    }

    // What changed in the conversion, honestly: the web page used to show how
    // many owned items each company developed and published, computed with two
    // correlated subqueries against this account's readable libraries.
    // GET /companies on the engine does not return that - it was never asked
    // to, because no client needed it before this one. Rather than fake the
    // numbers or silently drop the columns, the template is told they are not
    // available and shows a dash. Making the engine return them is one
    // function's worth of work; doing it by guessing here, from an app that
    // is meant to have no database access at all, is not this file's job.
    $rows = array_map(static function (array $c): array {
        $c['developed'] = null;
        $c['published'] = null;
        return $c;
    }, $body['data'] ?? []);

    // Which one is open in the editor, if any. Matched against the list already
    // in hand rather than fetched again - the engine has no lookup by slug for
    // companies, and asking for the list twice to find one row in it would be a
    // request whose answer is already on the desk.
    $editSlug = isset($_GET['edit']) ? trim((string) $_GET['edit']) : '';
    $editing = null;
    if ($editSlug !== '' && $editSlug !== 'new') {
        foreach ($rows as $r) {
            if ((string) ($r['slug'] ?? '') === $editSlug) {
                $editing = $r;
                break;
            }
        }
    }

    render('companies/index', [
        'pageTitle' => 'Companies',
        'rows'      => $rows,
        'editing'   => $editing,
        // "new" is a state, not a company - the form draws blank and posts to
        // the create route.
        'adding'    => $editSlug === 'new',
    ]);
}

/**
 * A logo, uploaded or removed.
 *
 * Back to the list with the editor still open, so somebody who has just added a
 * picture is looking at the company they added it to rather than at the top of
 * the page.
 */
function companies_logo(string $slug): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$listBody] = $client->get('/companies', companies_scope());
    $company = null;
    foreach ($listBody['data'] ?? [] as $c) {
        if ((string) ($c['slug'] ?? '') === $slug) { $company = $c; break; }
    }
    if ($company === null) {
        not_found('No such company.');
    }

    $back = ['edit' => $slug];

    if (($_POST['action'] ?? '') === 'remove_logo') {
        [$body, $status] = $client->delete('/companies/' . (int) $company['id'] . '/logo');
        flash($status === 200 ? 'ok' : 'error',
              $status === 200 ? 'Logo removed.' : ($body['error']['message'] ?? 'Could not remove that.'));
        redirect('/companies', $back);
    }

    if (!isset($_FILES['logo']) || (int) ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a picture to upload.');
        redirect('/companies', $back);
    }

    [$body, $status] = $client->upload(
        '/companies/' . (int) $company['id'] . '/logo',
        'logo',
        $_FILES['logo']['tmp_name'],
        $_FILES['logo']['name']
    );
    if ($status !== 200) {
        $detail = $body['error']['details']['errors'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not upload that.'));
    } else {
        flash('ok', 'Logo saved.');
    }
    redirect('/companies', $back);
}

function companies_show(string $slug): void
{
    $client = CoreEngineClient::forSession();
    // The engine has no lookup-by-slug for companies, only by id - the web
    // page has always taken a slug in its own URL, so this fetches the list
    // and matches locally rather than adding a route the mobile clients have
    // never needed. A real migration would give the engine a
    // GET /companies?slug= the way /libraries already has one.
    [$body, $status] = $client->get('/companies', companies_scope());
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/companies');
    }

    $company = null;
    foreach ($body['data'] ?? [] as $c) {
        if (($c['slug'] ?? null) === $slug) {
            $company = $c;
            break;
        }
    }
    if ($company === null) {
        not_found('No such company on file.');
    }

    // What it made, from the endpoint that has always returned it.
    //
    // The page said listing this "needs a developer/publisher filter on GET
    // /items, which the API does not have". Both halves were wrong:
    // `GET /companies/{id}` returns `developed` and `published` outright, and
    // `GET /items?developer=` is a documented filter besides. The note was
    // written against the list endpoint - which genuinely does not carry them -
    // and nobody went back to the one that does.
    //
    // Failure here is not fatal: the company itself is what was asked for, and a
    // panel that cannot load beats a page that will not open.
    [$full, $fullStatus] = $client->get('/companies/' . (int) $company['id']);
    if ($fullStatus === 200) {
        $company = ($full['data'] ?? []) + $company;
    }

    render('companies/show', [
        'pageTitle' => $company['name'],
        'company'   => $company,
        'developed' => $fullStatus === 200 ? ($full['data']['developed'] ?? []) : null,
        'published' => $fullStatus === 200 ? ($full['data']['published'] ?? []) : null,
    ]);
}

// companies_new() and companies_edit() are gone with the pages they rendered.
// Both routes redirect onto the list, which is where the editor is now, and a
// function nothing can reach is a function the next reader has to work out is
// dead.

/** What the API accepts, read from $_POST. */
function companies_payload(): array
{
    $payload = [
        'name'          => trim((string) ($_POST['name'] ?? '')),
        'makes'         => array_values(array_intersect(['hardware', 'software', 'video', 'audio'], (array) ($_POST['makes'] ?? []))),
        'country'       => trim((string) ($_POST['country'] ?? '')) !== '' ? trim((string) $_POST['country']) : null,
        'website'       => trim((string) ($_POST['website'] ?? '')) !== '' ? trim((string) $_POST['website']) : null,
        'wikipedia_url' => trim((string) ($_POST['wikipedia_url'] ?? '')) !== '' ? trim((string) $_POST['wikipedia_url']) : null,
        'notes'         => trim((string) ($_POST['notes'] ?? '')) !== '' ? trim((string) $_POST['notes']) : null,
    ];
    foreach (['founded_year', 'defunct_year'] as $f) {
        $v = trim((string) ($_POST[$f] ?? ''));
        $payload[$f] = $v !== '' && ctype_digit($v) ? (int) $v : null;
    }
    return $payload;
}

function companies_store(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $payload = companies_payload();
    if ($payload['name'] === '') {
        flash('error', 'Give the company a name.');
        redirect('/companies', ['edit' => 'new']);
    }
    $payload['library_id'] = (int) $lib['id'];

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/companies', $payload);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/companies', ['edit' => 'new']);
    }

    // Back to the list, which is where the editor lives now. Adding a company
    // is almost always one of several - returning to its own page meant a click
    // back to the list before the next one.
    flash('ok', 'Company added.');
    redirect('/companies');
}

function companies_update_action(string $slug): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$existing, $findStatus] = $client->get('/companies', companies_scope());
    $id = null;
    foreach ($existing['data'] ?? [] as $c) {
        if (($c['slug'] ?? null) === $slug) {
            $id = (int) $c['id'];
            break;
        }
    }
    if ($id === null) {
        not_found('No such company on file.');
    }

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/companies/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/companies', ['edit' => $slug]);
        }
        flash('ok', 'Company removed.');
        redirect('/companies');
    }

    $payload = companies_payload();
    if ($payload['name'] === '') {
        flash('error', 'Give the company a name.');
        redirect('/companies', ['edit' => $slug]);
    }

    [$body, $status] = $client->patch('/companies/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        // Back to the editor, still open on this company, so whatever was
        // typed is in front of whoever has to correct it.
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/companies', ['edit' => $slug]);
    }

    flash('ok', 'Company saved.');
    redirect('/companies');
}
