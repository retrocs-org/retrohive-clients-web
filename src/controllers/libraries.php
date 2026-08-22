<?php
declare(strict_types=1);

/**
 * Create a library, and edit an existing one - name, description, kind, colour,
 * whether photographs uploaded here wait for approval, and who may reach it.
 *
 * The note that used to sit here said membership actions were out of scope. They
 * were, and then they were built: invite, remove, and changing what a member may
 * do are all below. A comment describing restraint that no longer exists is the
 * file telling somebody the wrong thing about itself.
 */
function library_new_form(): void
{
    require_login();
    render('libraries/new', ['pageTitle' => 'Create a library']);
}

function library_create(): void
{
    require_login();
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the library a name.');
        redirect('/libraries/new');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries', [
        'name'           => $name,
        'kind'           => ($_POST['kind'] ?? 'private') === 'public' ? 'public' : 'private',
        'description'    => trim((string) ($_POST['description'] ?? '')) !== '' ? trim((string) $_POST['description']) : null,
        'color'          => trim((string) ($_POST['color'] ?? '')) !== '' ? trim((string) $_POST['color']) : '#cba6f7',
        'with_structure' => isset($_POST['with_structure']),
        'with_examples'  => isset($_POST['with_examples']),
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not create that.'));
        redirect('/libraries/new');
    }

    $note = $body['meta']['note'] ?? null;
    flash('ok', $name . ' created. You are its owner, and now working in it.' . ($note !== null ? ' ' . $note : ''));

    // The same key working_library() reads - so the switcher and every
    // list built from it show the new shelf immediately, not the one that
    // was current a moment ago.
    $_SESSION['working_library'] = (int) $body['data']['id'];

    redirect('/');
}

function library_edit_form(int $id): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/libraries');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/');
    }

    // Switching the working library moves this page to that library.
    //
    // The switcher in the header submits to the current URL, which is right
    // everywhere else: a browse page re-runs itself against the new shelf. Here
    // it reloaded library 7's editor with library 9 selected, so the page you
    // were editing and the library named in the bar above it disagreed - and
    // there is no reading of that where the page is showing what somebody
    // asked for.
    //
    // Only when it names a library this account can actually reach: the list is
    // already in hand, so an unknown slug simply falls through and the page
    // draws as before.
    $want = trim((string) ($_GET['library'] ?? ''));
    if ($want !== '') {
        foreach ($body['data'] ?? [] as $l) {
            if ((string) ($l['slug'] ?? '') === $want && (int) $l['id'] !== $id) {
                redirect('/libraries/' . (int) $l['id'] . '/edit');
            }
        }
    }

    $library = null;
    foreach ($body['data'] ?? [] as $l) {
        if ((int) $l['id'] === $id) {
            $library = $l;
            break;
        }
    }
    if ($library === null) {
        not_found('No library with that id.');
    }
    // Settings are owner-only; members are curator-and-up, the same split
    // the engine's own endpoints enforce. The page itself is offered to
    // either, with the settings form hidden for a curator who isn't also
    // the owner.
    $mayAdminister = in_array((string) ($library['access'] ?? ''), ['curator', 'admin', 'owner'], true);
    if (!$mayAdminister) {
        flash('error', 'That library is not one you may administer.');
        redirect('/');
    }

    $members = [];
    [$memBody, $memStatus] = $client->get('/libraries/' . $id . '/members');
    if ($memStatus === 200) {
        $members = $memBody['data'] ?? [];
    }

    // The library's own maintenance checks.
    //
    // They have existed in the engine the whole time, marked `'scope' =>
    // 'library'`, with nothing serving them - so a tree with rootless branches,
    // or a machine with no branch of its own, was findable by no client at all.
    // The endpoint is retrohive-core build 224; this is the screen that asks.
    //
    // Here rather than on the instance maintenance page, for the reason the
    // engine gives: they belong to a library and are reached through it, and
    // this is where somebody is already looking at one.
    $checks = [];
    [$chkBody, $chkStatus] = $client->get('/libraries/' . $id . '/maintenance');
    if ($chkStatus === 200) {
        $checks = $chkBody['data'] ?? [];
    }

    $structureStatus = [];
    $isOwner = ($library['access'] ?? '') === 'owner';
    if ($isOwner) {
        [$structBody, $structStatus] = $client->get('/libraries/' . $id . '/structure-status');
        if ($structStatus === 200) {
            $structureStatus = $structBody['data'] ?? [];
        }
    }

    // What is waiting for a decision here.
    //
    // Only fetched for somebody who could act on it - the endpoint refuses
    // anybody else, and asking it to refuse on every page load would be a
    // request whose only outcome is a 403 in the log.
    $pendingImages = [];
    if (in_array($library['access'] ?? '', ['curator', 'admin', 'owner'], true)) {
        [$pendBody, $pendStatus] = $client->get('/libraries/' . $id . '/pending-images');
        if ($pendStatus === 200) {
            $pendingImages = $pendBody['data'] ?? [];
        }
    }

    render('libraries/edit', [
        'pageTitle' => 'Edit ' . $library['name'], 'library' => $library, 'members' => $members,
        'structureStatus' => $structureStatus,
        'pendingImages' => $pendingImages,
        'checks' => $checks,
    ]);
}

/**
 * Run one of this library's maintenance jobs.
 *
 * A POST because it changes things, and back to the page it was pressed on -
 * the answer is the count afterwards, which is what the panel redraws.
 */
function library_maintenance_run(int $id, string $job): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/maintenance/' . rawurlencode($job), []);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not run that check.');
    } else {
        $left = (int) ($body['data']['count'] ?? 0);
        flash('ok', ($body['data']['message'] ?? 'Done.')
            . ($left > 0 ? sprintf(' %d still to look at.', $left) : ''));
    }
    redirect('/libraries/' . $id . '/edit');
}

function library_edit_save(int $id): void
{
    require_login();
    csrf_verify();

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the library a name.');
        redirect('/libraries/' . $id . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/libraries/' . $id, [
        'name'        => $name,
        'kind'        => ($_POST['kind'] ?? 'private') === 'public' ? 'public' : 'private',
        // Visibility follows the kind rather than being asked separately: a
        // public library is one anybody signed in can reach, which is what
        // `public` means, and the two could previously be set to contradict
        // each other.
        'visibility'  => ($_POST['kind'] ?? 'private') === 'public' ? 'public' : 'members',
        'description' => trim((string) ($_POST['description'] ?? '')),
        'color'       => trim((string) ($_POST['color'] ?? '')),
        // A tick box posts nothing when cleared, and this form always shows it,
        // so absent genuinely does mean off here - no marker field needed.
        'photo_approval' => !empty($_POST['photo_approval']),
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/libraries/' . $id . '/edit');
    }

    $note = $body['meta']['note'] ?? null;
    flash('ok', $name . ' saved.' . ($note !== null ? ' ' . $note : ''));
    redirect('/libraries/' . $id . '/edit');
}

function library_members_invite(int $id): void
{
    require_login();
    csrf_verify();

    $who = (int) ($_POST['user_id'] ?? 0);
    if ($who <= 0) {
        flash('error', 'Choose somebody to invite.');
        redirect('/libraries/' . $id . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/members', [
        'user_id' => $who,
        'access'  => (string) ($_POST['access'] ?? 'viewer'),
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not invite that account.'));
        redirect('/libraries/' . $id . '/edit');
    }

    flash('ok', 'Invited. Nothing changes until they accept.');
    redirect('/libraries/' . $id . '/edit');
}

function library_members_save(int $id, int $memberId): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/libraries/' . $id . '/members/' . $memberId);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'No longer has access.');
        }
        redirect('/libraries/' . $id . '/edit');
    }

    [$body, $status] = $client->patch('/libraries/' . $id . '/members/' . $memberId, [
        'access' => (string) ($_POST['access'] ?? ''),
    ]);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not change that.');
    } else {
        flash('ok', 'Access updated.');
    }
    redirect('/libraries/' . $id . '/edit');
}

/**
 * Add starter structure and/or examples to a library that already
 * exists - for an install that answered "no" to examples, or one made
 * before this client's own create screen ever offered the choice.
 */
function library_populate_action(int $id): void
{
    require_login();
    csrf_verify();

    $parts = array_values(array_filter((array) ($_POST['parts'] ?? [])));
    $wantStructure = $parts !== [];
    $wantExamples  = isset($_POST['with_examples']);
    $wantRefresh   = isset($_POST['refresh']);
    if (!$wantStructure && !$wantExamples && !$wantRefresh) {
        flash('error', 'Tick a refresh, at least one part, examples, or some mix.');
        redirect('/libraries/' . $id . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/populate', [
        'refresh'        => $wantRefresh,
        'with_structure' => $wantStructure,
        'with_examples'  => $wantExamples,
        'overwrite'      => isset($_POST['overwrite']),
        'parts'          => $parts,
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
    } else {
        flash('ok', $body['meta']['note'] ?? 'Done.');
    }
    redirect('/libraries/' . $id . '/edit');
}

/**
 * What a library actually holds - a client for the engine's own
 * GET /libraries/{id}/contents, itself a client for the real app's own
 * library_contents_index(). Built because a bare item count is a poor
 * thing to make a delete decision against: every entry, linked, and
 * the platforms, makers, models and places the library defined for
 * itself - the things people forget a library owns until it's gone.
 */
/**
 * Say what a source calls one of this library's machines, or forget it.
 *
 * On the library's page because that is whose mapping it is. An empty value
 * clears rather than maps to nothing: with no row the lookup falls back to the
 * shared template, which is the shipped answer, and removing a correction should
 * put things back rather than switch the machine off.
 */
function library_platform_mapping(int $id): void
{
    csrf_verify();
    $client = CoreEngineClient::forSession();

    $providerId = (int) ($_POST['provider_id'] ?? 0);
    $platformId = (int) ($_POST['platform_id'] ?? 0);
    $remote     = trim((string) ($_POST['remote_platform_id'] ?? ''));

    if ($providerId <= 0 || $platformId <= 0) {
        flash('error', 'Pick a source and a platform.');
        redirect('/libraries/' . $id . '/contents');
    }

    $path = '/admin/metadata-providers/' . $providerId . '/platforms/' . $platformId;
    if ($remote === '') {
        [$body, $status] = $client->delete($path);
        flash($status === 200 || $status === 204 ? 'ok' : 'error',
            $status === 200 || $status === 204
                ? 'Mapping removed; the shipped one applies again.'
                : ($body['error']['message'] ?? 'Could not remove that.'));
    } else {
        [$body, $status] = $client->post($path, ['remote_platform_id' => $remote]);
        flash($status === 200 ? 'ok' : 'error',
            $status === 200 ? 'Mapping saved.' : ($body['error']['message'] ?? 'Could not save that.'));
    }

    redirect('/libraries/' . $id . '/contents');
}

function library_contents_index(int $id): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    $page = max(1, (int) ($_GET['page'] ?? 1));
    [$body, $status] = $client->get('/libraries/' . $id . '/contents', ['page' => $page]);

    if ($status === 403) {
        flash('error', 'Only the owner, or an administrator, may see what a library holds.');
        redirect('/');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/');
    }

    $d = $body['data'];
    // The sources that file by platform, so a mapping can be corrected here.
    //
    // Only for an administrator - the mappings are instance configuration even
    // though they land on a library's rows, and somebody who can read a library
    // is not necessarily somebody who can change what a source is asked.
    //
    // A failure is treated as "none", because a form that leads to a 403 is
    // worse than no form.
    $sources = [];
    [$srcBody, $srcStatus] = $client->get('/admin/metadata-providers');
    if ($srcStatus === 200) {
        foreach ($srcBody['data'] ?? [] as $p) {
            if (!empty($p['is_enabled']) && (int) ($p['platforms_available'] ?? 0) > 0) {
                $sources[] = ['id' => (int) $p['id'], 'name' => (string) $p['name']];
            }
        }
    }

    render('libraries/contents', [
        'sources'   => $sources,
        'pageTitle' => 'What ' . $d['library']['name'] . ' holds',
        'library'   => $d['library'],
        'summary'   => $d['summary'],
        'entries'   => $d['entries'],
        'platforms' => $d['platforms'],
        'companies' => $d['companies'],
        'locations' => $d['locations'],
        'hardware'  => $d['hardware'],
        'software'  => $d['software'],
        'members'   => $d['members'],
        'page'      => (int) ($body['meta']['page'] ?? 1),
        'pages'     => (int) ($body['meta']['pages'] ?? 1),
        'total'     => (int) ($body['meta']['total'] ?? 0),
    ]);
}

/**
 * Accounts that could be invited here, matching what has been typed.
 *
 * A thin proxy, like the title search: the engine decides who may ask and who
 * comes back, and this passes the answer through as JSON for the field to draw.
 * Nothing is added or filtered here, so there is one rule about who is visible
 * and it lives on the engine.
 */
function library_invitable_json(int $id): void
{
    require_login();
    $client = CoreEngineClient::forSession();
    $q = trim((string) ($_GET['q'] ?? ''));

    [$body, $status] = $client->get('/libraries/' . $id . '/invitable', $q === '' ? [] : ['q' => $q]);

    header('Content-Type: application/json');
    // A refusal answers with an empty list rather than an error shape: this is
    // read by a field as somebody types, and a search box is the wrong place to
    // learn that access was withdrawn - the invitation itself will say so
    // properly.
    echo json_encode(['data' => $status === 200 ? ($body['data'] ?? []) : []]);
}

/**
 * Hand a library over, or take the offer back.
 *
 * Two actions on one route, told apart by what was asked for. Offering names
 * somebody; withdrawing names nobody, because there is only ever one offer
 * outstanding.
 *
 * Nothing changes hands on offering - the library stays yours until they accept,
 * which is what the message says and what makes it an offer.
 */
function library_ownership_offer(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'withdraw') {
        [$body, $status] = $client->post('/libraries/' . $id . '/ownership/withdraw');
        flash($status === 200 ? 'ok' : 'error',
              $status === 200 ? 'Offer withdrawn.' : ($body['error']['message'] ?? 'Could not withdraw that.'));
        redirect('/libraries/' . $id . '/edit');
    }

    $to = (int) ($_POST['user_id'] ?? 0);
    if ($to <= 0) {
        flash('error', 'Choose somebody to hand it to.');
        redirect('/libraries/' . $id . '/edit');
    }

    [$body, $status] = $client->post('/libraries/' . $id . '/ownership/offer', ['user_id' => $to]);
    if ($status !== 200) {
        $detail = $body['error']['details']['user_id'] ?? null;
        flash('error', $detail ?? ($body['error']['message'] ?? 'Could not offer that.'));
    } else {
        flash('ok', $body['meta']['message'] ?? 'Offered.');
    }
    redirect('/libraries/' . $id . '/edit');
}
