<?php
declare(strict_types=1);

/**
 * Titles: the software half of "the thing that exists in the world" -
 * full editing now, matching where locations already got to.
 *
 * Deliberately narrower than the engine's own form: software-model
 * templates, work-siblings, and box contents are real features the
 * original has and this does not attempt - the API itself has nowhere to
 * send content_label/content_note, and a form for fields nothing accepts
 * is worse than a smaller, honest one. What the API does accept, this
 * covers completely.
 */
function titles_index(): void
{
    $client = CoreEngineClient::forSession();
    $q = trim((string) ($_GET['q'] ?? ''));
    $platformId = isset($_GET['platform_id']) ? (int) $_GET['platform_id'] : null;

    $query = [];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($platformId !== null && $platformId > 0) {
        $query['platform_id'] = $platformId;
    }

    [$body, $status] = $client->get('/titles', $query);

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('titles/index', ['pageTitle' => 'Titles', 'rows' => [], 'q' => $q, 'platformId' => $platformId]);
        return;
    }

    render('titles/index', [
        'pageTitle'  => 'Titles',
        'rows'       => $body['data'] ?? [],
        'q'          => $q,
        'platformId' => $platformId,
    ]);
}

/**
 * A thin JSON proxy for the item form's own title picker - live search
 * as somebody types, rather than every title in the library pre-loaded
 * into a <select> that could run to thousands of rows. Read-only and
 * narrow on purpose: id, name, subtitle, platform, developer, and year,
 * the handful of fields a picker actually needs to tell two similarly
 * named titles apart, not the full record titles_show() already
 * renders in full.
 */
function titles_search_json(): void
{
    require_login();
    $client = CoreEngineClient::forSession();
    $q = trim((string) ($_GET['q'] ?? ''));
    $platformId = isset($_GET['platform_id']) ? (int) $_GET['platform_id'] : null;

    $query = [];
    if ($q !== '') {
        $query['q'] = $q;
    }
    if ($platformId !== null && $platformId > 0) {
        $query['platform_id'] = $platformId;
    }

    [$body, $status] = $client->get('/titles', $query);
    $rows = $status === 200 ? ($body['data'] ?? []) : [];

    header('Content-Type: application/json');
    echo json_encode(['data' => array_map(fn($t) => [
        'id'          => $t['id'],
        'name'        => $t['name'],
        'subtitle'    => $t['subtitle'],
        'platform_id' => $t['platform']['id'] ?? null,
        'developer'   => $t['developer'],
        'release_year' => $t['release_year'],
    ], $rows)]);
}

function titles_show(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/titles/' . $id);

    if ($status === 401) {
        session_destroy();
        redirect('/login');
    }
    if ($status === 404) {
        not_found('No such title on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/titles');
    }

    // The copies on the shelf.
    //
    // The note this replaces said listing them was "part of the items
    // conversion, not yet done" and would need a second, unscoped request. It
    // does not: `GET /items?title_id=` has been a documented filter throughout,
    // scoped by the same library rules as every other item read. The comment was
    // written before the filter existed and outlived it.
    //
    // Failure is not fatal to the page - the title itself is what was asked for,
    // and a panel that cannot load is better than a title that will not open.
    [$copyBody, $copyStatus] = $client->get('/items', [
        'title_id' => $id,
        'per_page' => 100,
        'sort'     => 'title',
    ]);

    render('titles/show', [
        'pageTitle' => $body['data']['name'],
        'title'     => $body['data'],
        'copies'    => $copyStatus === 200 ? ($copyBody['data'] ?? []) : null,
    ]);
}

/** Shared by the new and edit forms - what a picker needs, fetched once. */
function titles_form_options(): array
{
    $client = CoreEngineClient::forSession();
    $lib = working_library();
    [$pBody]   = $client->get('/platforms', $lib === null ? [] : ['library_id' => $lib['id']]);
    // Every category, not just software's - the field was hardcoded to
    // domain=software since Round 1, before this client had any notion of
    // video or music titles at all. The existing platform-narrowing script
    // already reads each option's own data-platform and shows only the
    // selected platform's categories regardless of domain, so a video-
    // format platform's own Movies/TV Shows branch was always reachable
    // through that mechanism - it just never received the rows to narrow
    // from. Fetching all four domains is what makes filing a movie under
    // Movies, or crediting its director, mean anything at all.
    // One library's tree, matching the platform list beside it.
    //
    // Unscoped, a picker for filing an entry offered every branch of every
    // library the account can read - and choosing one would have filed the entry
    // into a different library's taxonomy than the entry itself belongs to. The
    // platform list here has always been scoped; the category list was not.
    [$cBody]   = $client->get('/categories', $lib === null ? [] : ['library_id' => $lib['id']]);
    return [
        'platforms'  => $pBody['data'] ?? [],
        // Parent immediately before its own children - a flat SQL order by
        // sort_order and name does not group a branch with what is under
        // it, so this dropdown listed every depth interleaved together
        // until reordered the same way the tree editor already is.
        'categories' => categories_depth_first($cBody['data'] ?? []),
    ];
}

function titles_new(): void
{
    $opts = titles_form_options();
    render('titles/form', [
        'pageTitle'   => 'New title',
        'title'       => null,
        'platforms'   => $opts['platforms'],
        'categories'  => $opts['categories'],
        'credits'     => [],
        'creditRoles' => [],
        'people'      => [],
        'companies'   => [],
    ]);
}

function titles_edit(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/titles/' . $id);
    if ($status === 404) {
        not_found('No such title on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/titles');
    }

    $opts = titles_form_options();

    // The domain(s) this title's own category belongs to, so the credit
    // role picker can offer Director for a movie and not Composer. Read
    // from the category actually filed under, not the platform - a
    // computer platform spans both hardware and software, and a title on
    // it is one or the other, not both at once.
    $category = null;
    foreach ($opts['categories'] as $c) {
        if ((int) $c['id'] === (int) ($body['data']['category_id'] ?? 0)) {
            $category = $c;
            break;
        }
    }
    $domain = $category['domain'] ?? null;

    $client2 = CoreEngineClient::forSession();
    [$credBody]  = $client2->get('/credits', ['title_id' => $id]);
    [$roleBody]  = $client2->get('/credit-roles', $domain !== null ? ['domain' => $domain] : []);
    [$peopBody]  = $client2->get('/people');
    [$compBody]  = $client2->get('/companies', companies_scope());

    render('titles/form', [
        'pageTitle'    => 'Edit ' . $body['data']['name'],
        'title'        => $body['data'],
        'platforms'    => $opts['platforms'],
        'categories'   => $opts['categories'],
        'credits'      => $credBody['data'] ?? [],
        'creditRoles'  => $roleBody['data'] ?? [],
        'people'       => $peopBody['data'] ?? [],
        'companies'    => $compBody['data'] ?? [],
    ]);
}

/** What the API accepts, read from $_POST - not a byte more, not a byte less. */
function titles_payload(): array
{
    $payload = [
        'name'         => trim((string) ($_POST['name'] ?? '')),
        'subtitle'     => trim((string) ($_POST['subtitle'] ?? '')) !== '' ? trim((string) $_POST['subtitle']) : null,
        'sort_name'    => trim((string) ($_POST['sort_name'] ?? '')) !== '' ? trim((string) $_POST['sort_name']) : null,
        'platform_id'  => (int) ($_POST['platform_id'] ?? 0),
        'category_id'  => (int) ($_POST['category_id'] ?? 0) > 0 ? (int) $_POST['category_id'] : null,
        'developer'    => trim((string) ($_POST['developer'] ?? '')) !== '' ? trim((string) $_POST['developer']) : null,
        'publisher'    => trim((string) ($_POST['publisher'] ?? '')) !== '' ? trim((string) $_POST['publisher']) : null,
        'language'     => trim((string) ($_POST['language'] ?? '')) !== '' ? trim((string) $_POST['language']) : null,
        'region'       => trim((string) ($_POST['region'] ?? '')) !== '' ? trim((string) $_POST['region']) : null,
        'external_url' => trim((string) ($_POST['external_url'] ?? '')) !== '' ? trim((string) $_POST['external_url']) : null,
        'synopsis'     => trim((string) ($_POST['synopsis'] ?? '')) !== '' ? trim((string) $_POST['synopsis']) : null,
        'release_date' => trim((string) ($_POST['release_date'] ?? '')) !== '' ? trim((string) $_POST['release_date']) : null,
    ];
    $year = trim((string) ($_POST['release_year'] ?? ''));
    $payload['release_year'] = $year !== '' && ctype_digit($year) ? (int) $year : null;
    return $payload;
}

function titles_store(): void
{
    require_login();
    csrf_verify();

    $payload = titles_payload();
    if ($payload['name'] === '') {
        flash('error', 'Give the title a name.');
        redirect('/titles/new');
    }
    if ($payload['platform_id'] <= 0) {
        flash('error', 'Choose a platform.');
        redirect('/titles/new');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/titles', $payload);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/titles/new');
    }

    flash('ok', 'Title added.');
    redirect('/titles/' . (int) $body['data']['id']);
}

function titles_update_action(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/titles/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/titles/' . $id);
        }
        flash('ok', 'Title removed.');
        redirect('/titles');
    }

    $payload = titles_payload();
    if ($payload['name'] === '') {
        flash('error', 'Give the title a name.');
        redirect('/titles/' . $id . '/edit');
    }

    [$body, $status] = $client->patch('/titles/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/titles/' . $id . '/edit');
    }

    flash('ok', 'Title saved.');
    redirect('/titles/' . $id);
}

/**
 * Add or remove a credit on a title - a separate action from the title's
 * own save, so removing a credit does not also require re-submitting
 * every other field on the form.
 */
function titles_credits_save(int $titleId): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $action = (string) ($_POST['action'] ?? 'add');

    if ($action === 'remove') {
        $creditId = (int) ($_POST['credit_id'] ?? 0);
        [$body, $status] = $client->delete('/credits/' . $creditId);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that credit.');
        } else {
            flash('ok', 'Credit removed.');
        }
        redirect('/titles/' . $titleId . '/edit');
    }

    $roleId    = (int) ($_POST['role_id'] ?? 0);
    $personId  = (int) ($_POST['person_id'] ?? 0);
    $companyId = (int) ($_POST['company_id'] ?? 0);

    $payload = ['title_id' => $titleId, 'role_id' => $roleId];
    if ($personId > 0) {
        $payload['person_id'] = $personId;
    } elseif ($companyId > 0) {
        $payload['company_id'] = $companyId;
    } else {
        flash('error', 'Choose who to credit - a person or a company.');
        redirect('/titles/' . $titleId . '/edit');
    }

    [$body, $status] = $client->post('/credits', $payload);
    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that credit.'));
        redirect('/titles/' . $titleId . '/edit');
    }

    flash('ok', 'Credit added.');
    redirect('/titles/' . $titleId . '/edit');
}
