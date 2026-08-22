<?php
declare(strict_types=1);

/**
 * A client for the engine's own metadata search/preview/apply - three
 * endpoints that between them cover what the real app's own single
 * "items/lookup" page did: search several sources at once, show what
 * each candidate would set on an entry with a currently/would-become
 * comparison, and write whichever fields, hardware detail, spec rows,
 * documents, or images got ticked.
 *
 * Preview is called once per search result rather than the search
 * itself returning it inline - a genuine N+1, accepted deliberately:
 * a metadata search typically returns a handful of candidates, not
 * hundreds, and keeping preview a separate call means a client that
 * only wants to list results (never shown here, but a reasonable
 * future screen) isn't forced to pay for every candidate's full
 * comparison table just to render titles.
 */
function metadata_lookup_form(): void
{
    require_login();

    $itemId = isset($_GET['item']) ? (int) $_GET['item'] : null;
    $client = CoreEngineClient::forSession();

    $item = null;
    if ($itemId !== null) {
        [$itemBody, $itemStatus] = $client->get('/items/' . $itemId);
        if ($itemStatus === 200) {
            $item = $itemBody['data'];
        }
    }

    $query = trim((string) ($_GET['q'] ?? ($item['title'] ?? '')));

    // `details` says what a release is, `prices` says what a copy is worth.
    // Anything else is treated as no filter, because the engine refuses a bad
    // value and there is no sense sending one on to be refused.
    $kind = in_array($_GET['kind'] ?? '', ['details', 'prices'], true) ? $_GET['kind'] : null;

    $results = [];
    $errors  = (object) [];
    // Why a source that ran found nothing - separate from the errors, because a
    // miss is not a failure.
    $notes   = (object) [];
    $providers = [];
    $domain = null;
    // Null means "not known", which is what an unanswered request leaves it
    // as; zero is the engine telling us it asked nobody.
    $consulted = null;

    if ($query !== '') {
        $params = ['q' => $query];
        if ($itemId !== null) {
            $params['item_id'] = $itemId;
        }
        // Which question this is. Passed through rather than decided here: the
        // engine knows which sources answer which, and a client keeping its own
        // list of names would be a second place to update.
        if ($kind !== null) {
            $params['kind'] = $kind;
        }
        [$searchBody, $searchStatus] = $client->get('/metadata/search', $params);
        if ($searchStatus === 200) {
            $results   = $searchBody['data'] ?? [];
            $errors    = $searchBody['meta']['errors'] ?? (object) [];
            $notes      = $searchBody['meta']['notes'] ?? (object) [];
            $providers = $searchBody['meta']['providers'] ?? [];
            $domain    = $searchBody['meta']['domain'] ?? null;
            $consulted = $searchBody['meta']['consulted'] ?? null;
        } elseif ($searchStatus !== 422) {
            flash('error', $searchBody['error']['message'] ?? 'The server did not accept that request.');
        }
    } else {
        // Nothing typed yet: still worth knowing whether there is
        // anything to search with at all, the same "no sources
        // configured" empty state the real app shows before ever
        // trying a search.
        [$provBody] = $client->get('/metadata/search', ['q' => ' ']);
        $providers = $provBody['meta']['providers'] ?? [];
    }

    // What each candidate would actually set - fetched once per
    // result now that the results themselves are known, keyed by
    // index so the template can line a preview up with its own
    // result without a second round of matching.
    $previews = [];
    if ($results !== [] && $item !== null) {
        foreach ($results as $i => $candidate) {
            [$pBody, $pStatus] = $client->post('/metadata/preview', [
                'candidate' => $candidate, 'item_id' => (int) $item['id'], 'query' => $query,
            ]);
            $previews[$i] = $pStatus === 200 ? $pBody['data'] : null;
        }
    }

    render('metadata_lookup', [
        'pageTitle' => 'Metadata lookup',
        'item'      => $item,
        'query'     => $query,
        'domain'    => $domain,
        'results'   => $results,
        'previews'  => $previews,
        'errors'    => (array) $errors,
        'consulted' => $consulted,
        'providers' => $providers,
        'kind'       => $kind,
        'notes'      => $notes,
    ]);
}

function metadata_lookup_apply(): void
{
    require_login();
    csrf_verify();

    $itemId = (int) ($_POST['item_id'] ?? 0);
    $candidate = json_decode((string) ($_POST['candidate'] ?? ''), true);
    if ($itemId <= 0 || !is_array($candidate)) {
        flash('error', 'That suggestion could not be read. Try the search again.');
        redirect('/items');
    }

    $wanted = array_filter([
        'apply'      => (array) ($_POST['apply'] ?? []),
        'apply_hw'   => (array) ($_POST['apply_hw'] ?? []),
        'apply_spec' => (array) ($_POST['apply_spec'] ?? []),
        'apply_credits' => (array) ($_POST['apply_credits'] ?? []),
        'documents'  => (array) ($_POST['documents'] ?? []),
        'artwork'    => (array) ($_POST['artwork'] ?? []),
        // One flag rather than a list: the six prices are taken together or not
        // at all, because half a market is not half a fact.
        'prices'     => !empty($_POST['prices']),
    ], fn($v) => $v !== []);

    if ($wanted === []) {
        flash('error', 'Tick at least one field, image, document or hardware detail to import.');
        redirect('/metadata/lookup', ['item' => $itemId]);
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/metadata/apply', array_merge(
        ['item_id' => $itemId, 'candidate' => $candidate], $wanted
    ));

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not import that.'));
        redirect('/metadata/lookup', ['item' => $itemId]);
    }

    $d = $body['data'];
    $parts = [];
    if ($d['fields_applied'] > 0)   { $parts[] = $d['fields_applied'] . ' field' . ($d['fields_applied'] === 1 ? '' : 's'); }
    if ($d['hardware_applied'] > 0) { $parts[] = $d['hardware_applied'] . ' hardware detail' . ($d['hardware_applied'] === 1 ? '' : 's'); }
    if ($d['images_added'] > 0)     { $parts[] = $d['images_added'] . ' image' . ($d['images_added'] === 1 ? '' : 's'); }
    if (($d['prices_recorded'] ?? 0) > 0) {
        $parts[] = $d['prices_recorded'] . ' price' . ($d['prices_recorded'] === 1 ? '' : 's');
    }
    if ($d['images_already_there'] > 0) { $parts[] = $d['images_already_there'] . ' image' . ($d['images_already_there'] === 1 ? '' : 's') . ' already there'; }
    if ($d['documents_added'] > 0)  { $parts[] = $d['documents_added'] . ' document link' . ($d['documents_added'] === 1 ? '' : 's'); }
    if ($d['spec_rows_added'] > 0)  { $parts[] = $d['spec_rows_added'] . ' specification row' . ($d['spec_rows_added'] === 1 ? '' : 's'); }
    if ($d['credits_added'] > 0)    { $parts[] = $d['credits_added'] . ' credit' . ($d['credits_added'] === 1 ? '' : 's'); }
    $summary = ($parts === [] ? 'Nothing' : implode(' and ', $parts))
             . ' imported from ' . ($d['provider_label'] ?? 'the source') . '.';

    flash('ok', $summary);
    redirect('/items/' . $itemId);
}
