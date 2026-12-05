<?php
declare(strict_types=1);

/**
 * The collection itself: browsing, filtering, and the entry editor.
 *
 * This said "read-only, nothing editable yet" and that a real editor was "its
 * own dedicated undertaking" - which it was, and which then happened. There are
 * fourteen write calls in this file. A note describing restraint that no longer
 * exists is the file telling the next reader the wrong thing about itself.
 *
 * `items` is still the biggest table in the schema by a wide margin - forty-odd
 * columns and ten related tables covering acquisition, condition, sale history,
 * media, images, compatibility - which is why the form here is long and why what
 * it asks depends on the kind of thing being catalogued.
 *
 * The API underneath already existed, complete, from the original app -
 * pagination, filtering, sorting, ETags. This is a client for it.
 */
function items_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    if (($_GET['shared_filter'] ?? null) === '1' && ($_GET['library'] ?? null) !== $lib['slug']) {
        not_found('This saved filter belongs to a library you cannot open.');
    }

    $page   = max(1, (int) ($_GET['page'] ?? 1));
    // Each domain is genuinely a different thing to catalogue - a game
    // wants a genre, a machine an interface and a revision, a film a
    // director - and a shared list leaves most columns blank on every row.
    // The engine's own filter already covers all four; passed through
    // rather than re-derived.
    $domain = isset($_GET['domain']) && in_array($_GET['domain'], ['software', 'hardware', 'video', 'audio'], true)
        ? $_GET['domain'] : null;

    // The full filter bar the real app's own browser offers, passed
    // straight through to the engine's own query - build_item_filters()
    // already understands every one of these keys, so nothing here
    // re-derives what a WHERE clause should look like.
    $active = [];
    $query  = ['page' => $page, 'per_page' => 24, 'library' => $lib['slug']];
    foreach (item_filter_values($_GET) as $key => $value) {
        if ($key !== 'domain' && $key !== 'view') {
            $query[$key] = $active[$key] = trim($value);
        }
    }
    if ($domain !== null) {
        $query['domain'] = $domain;
    }
    $sort = $query['sort'] ?? (($query['q'] ?? '') !== '' ? 'relevance' : 'title');
    $query['sort'] = $sort;
    // Cards by default - a shelf of boxed entries is recognised by its
    // cover, the same reasoning the real app's own view switch names
    // for defaulting there rather than a table of identical grey rows.
    // Cards or table, remembered per section per person.
    //
    // A hardware shelf is recognised by its cover and a list of peripherals is
    // read as a table, so the right answer differs by section - and it differs
    // by person, which is why it is a preference on the account rather than an
    // instance setting. Stored under `view:hardware`, `view:video` and so on;
    // the Collection view, which has no domain, gets `view:all`.
    //
    // Written only when the URL says so, which is only when somebody clicked one
    // of the two buttons. Reading a link that happens to carry ?view= does not
    // silently change what the section opens in for good.
    $viewKey = 'view:' . ($domain ?? 'all');
    $prefs   = user_prefs_all();
    $savedFilters = saved_item_filters((int) $lib['id'], $prefs);
    if (isset($_GET['view'])) {
        $view = $_GET['view'] === 'table' ? 'table' : 'cards';
        // Cards is the default and is stored as no row at all - set_user_pref()
        // reads an empty value as "forget this". So switching back to cards
        // removes the preference rather than recording one that says what the
        // default already says, and a stray ?view= carrying something
        // unrecognised resolves to cards and writes nothing.
        $store = $view === 'table' ? 'table' : '';
        if (($prefs[$viewKey] ?? '') !== $store) {
            user_pref_set($viewKey, $store);
        }
    } else {
        $view = ($prefs[$viewKey] ?? '') === 'table' ? 'table' : 'cards';
    }

    $heading = ['software' => 'Software', 'hardware' => 'Hardware',
                'video' => 'Video', 'audio' => 'Audio'][$domain ?? ''] ?? 'Collection';

    // The wishlist is a different question, not a narrowed answer.
    //
    // Without this the page reads "Collection" while showing only what is not in
    // it - which differs from the real Collection by what is *missing*, and an
    // absence is the hardest thing to notice. The phones say "Software · Wanted"
    // for the same reason.
    if (($active['status'] ?? '') === 'wishlist') {
        $heading = $heading === 'Collection' ? 'Wanted' : $heading . ' · Wanted';
    }

    $client = CoreEngineClient::forSession();

    // Platforms first, because what they say decides part of the item query.
    // Only platforms with something on them in this section.
    //
    // `domain` scopes the count as well as the list, which is the part that
    // matters: the count is over every section otherwise, so the Video browser
    // offered the C64 because the C64 has games, and picking it gave an empty
    // page. Same rule as the categories below - every option in a filter should
    // be able to return a row.
    $platQuery = ['library_id' => $lib['id'], 'non_empty' => '1'];
    if ($domain !== null) {
        $platQuery['domain'] = $domain;
    }
    [$pBody] = $client->get('/platforms', $platQuery);
    $platforms = $pBody['data'] ?? [];

    // And only the platforms this section is *for*.
    //
    // Belt and braces beside the non-empty count above, and it earns its keep:
    // a platform that declares itself video-only but has a stray hardware entry
    // filed against it should still not appear under Hardware. `platforms.domains`
    // has said which sections a platform takes part in since it replaced
    // machine_class, and it is already in the response.
    //
    // A platform declaring no domains at all is kept: that is a row somebody
    // added by hand without saying, and hiding it would make their own machine
    // vanish from the filter with no way to tell why.
    if ($domain !== null) {
        $platforms = array_values(array_filter($platforms, static function (array $p) use ($domain): bool {
            $d = $p['domains'] ?? [];
            return $d === [] || in_array($domain, (array) $d, true);
        }));
    }

    // A platform that does not belong to this section is dropped from the query
    // as well as from the select.
    //
    // Otherwise a stale link - ?domain=video&platform=amiga, which is what
    // switching sections with a filter set produces - filtered the results by
    // Amiga while the select, no longer containing it, read "Every platform".
    // The page then showed nothing and gave no reason. Dropping it means the
    // filter bar and the results always describe the same query.
    $platformSlugs = array_column($platforms, 'slug');
    if (($active['platform'] ?? '') !== '' && !in_array($active['platform'], $platformSlugs, true)) {
        unset($query['platform'], $active['platform']);
    }

    [$body, $status] = $client->get('/items', $query);

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('items/index', [
            'pageTitle' => $heading, 'library' => $lib, 'domain' => $domain,
            'rows' => [], 'page' => $page, 'pages' => 1, 'total' => 0,
            // The platform list is already in hand and is not what failed, so
            // the filter bar still draws rather than collapsing to nothing on
            // top of an error message.
            'active' => $active, 'sort' => $sort, 'view' => $view, 'savedFilters' => $savedFilters,
            'platforms' => $platforms, 'categories' => [], 'genres' => [],
        ]);
        return;
    }

    // Categories for the platform being browsed, when one is.
    //
    // The tree is per-platform - one copy of every branch for each machine - so
    // an unfiltered list is the same names over and over, once per platform,
    // with nothing on screen to say which is which. Filtering on Amiga showed
    // sixty-odd platforms' worth of "Peripherals" and the Amiga one was
    // wherever it happened to fall.
    //
    // The filter bar carries a platform *slug*, because that is what the item
    // query wants; the categories endpoint wants an id. Resolved here against
    // the platform list just fetched rather than by a second request - and if
    // the slug matches nothing, no platform_id is sent and the full list comes
    // back, which is the same thing that happened before.
    // This library's own tree, not every tree the account can read.
    //
    // The browser is always looking at one shelf - `library` is already in the
    // item query above - and the category list has to agree with it, or the
    // filter offers branches belonging to a different library that could not
    // match a single entry on this one.
    $catQuery = ['library_id' => $lib['id']];
    if ($domain !== null) {
        $catQuery['domain'] = $domain;
    }
    if (($active['platform'] ?? '') !== '') {
        foreach ($platforms as $p) {
            if ((string) ($p['slug'] ?? '') === $active['platform']) {
                $catQuery['platform_id'] = (int) $p['id'];
                break;
            }
        }
    }
    // Only branches that hold something. Always, not only once a platform is
    // chosen.
    //
    // Every option in a filter should be able to return a row. Offering
    // seventeen music genres to somebody holding two records means fifteen
    // choices that lead to an empty page, and "no pinball on the Amiga" is worth
    // knowing but a dropdown is the wrong place to learn it.
    //
    // The filing pickers are unaffected and must be: you cannot file the first
    // pinball game under Pinball if Pinball is not offered. They ask the same
    // endpoint without this flag.
    $catQuery['non_empty'] = '1';

    [$cBody] = $client->get('/categories', $catQuery);
    $categories = $cBody['data'] ?? [];

    // Films and records are browsed by genre, not by which format's copy of a
    // genre.
    //
    // The tree is copied per platform, so an unfiltered category list offers
    // "Blu-ray > Video > Movies > Action" and "DVD > Video > Movies > Action" as
    // two separate answers to one question, and neither of them is the question
    // - somebody looking at a film shelf wants action films, and narrowing to a
    // format is what the platform filter is for. Collapsed on `source_slug`,
    // which every copy of a template branch carries, and sent as `genre=` so the
    // engine matches every platform's copy at once.
    //
    // Hardware and software keep the per-platform `category` filter. There the
    // platform is most of the point: an Amiga graphics card and a PC one are
    // different things, filed apart on purpose.
    $genres = [];
    if (in_array($domain, ['video', 'audio', 'software'], true)) {
        $byId = [];
        foreach ($categories as $c) {
            $byId[(int) $c['id']] = $c;
        }

        // The kind a branch really holds, walked upward.
        //
        // A genre declares role 'other' and inherits from the branch above it,
        // so Puzzle is a game only because Games says so three rows up. Asking
        // the engine with ?role= would answer this too, but it returns the
        // matching leaves *without* their ancestors - and the ancestors are what
        // the labels below are built from.
        $effectiveRole = function (array $c) use ($byId): string {
            $seen = [];
            $node = $c;
            while ($node !== null && !isset($seen[(int) $node['id']])) {
                $seen[(int) $node['id']] = true;
                $own = (string) ($node['role'] ?? 'other');
                if ($own !== 'other' && $own !== '') {
                    return $own;
                }
                $node = $byId[(int) ($node['parent_id'] ?? 0)] ?? null;
            }
            return 'other';
        };

        // Games or applications, films or series - when one is chosen, the
        // genres of the other are not answers to anything.
        $wantRole = ['game' => 'game', 'software' => 'application',
                     'movie' => 'movie', 'tv_show' => 'tv_show'][$active['kind'] ?? ''] ?? null;

        foreach ($categories as $c) {
            if ($wantRole !== null && $effectiveRole($c) !== $wantRole) {
                continue;
            }
            $src = $c['source_slug'] ?? null;
            // A branch with no template behind it was added by hand and has no
            // counterpart on other platforms, so it has nothing to collapse
            // with - offered under its own name rather than dropped.
            $key = $src ?? ('id:' . (int) $c['id']);
            if (isset($genres[$key])) {
                continue;
            }
            $parent = $byId[(int) ($c['parent_id'] ?? 0)] ?? null;
            $genres[$key] = [
                'value'  => $src ?? (string) $c['slug'],
                'name'   => (string) $c['name'],
                'parent' => $parent === null ? '' : (string) $parent['name'],
                'depth'  => (int) ($c['depth'] ?? 0),
            ];
        }

        // Depth 3 is a genre: platform, then the section's own node, then Games
        // or Movies or Music, then the genre. The three above it are not genres
        // and would read as "Amiga", "Software" and "Games" in a list of them -
        // the first two say nothing the page does not already say, and the third
        // is the Kind filter beside this one.
        $genres = array_values(array_filter($genres, fn(array $g): bool => $g['depth'] >= 3));

        // Qualified by their parent only when there is more than one.
        //
        // Video needs it - Comedy is a film genre and a television genre and
        // they are different rows - and audio does not, where every genre hangs
        // off Music and prefixing all seventeen with "Music ›" says nothing.
        $parents = array_unique(array_column($genres, 'parent'));
        $qualify = count($parents) > 1;
        foreach ($genres as $i => $g) {
            $genres[$i]['label'] = $qualify && $g['parent'] !== ''
                ? $g['parent'] . ' › ' . $g['name']
                : $g['name'];
        }
        usort($genres, fn($a, $b) => strcmp($a['label'], $b['label']));
    }

    render('items/index', [
        'pageTitle'  => $heading,
        'library'    => $lib,
        'domain'     => $domain,
        'rows'       => $body['data'] ?? [],
        'page'       => (int) ($body['meta']['page'] ?? $page),
        'pages'      => (int) ($body['meta']['pages'] ?? 1),
        'total'      => (int) ($body['meta']['total'] ?? count($body['data'] ?? [])),
        'active'     => $active,
        'savedFilters' => $savedFilters,
        'sort'       => $sort,
        'view'       => $view,
        'platforms'  => $platforms,
        'categories' => categories_depth_first($categories),
        'genres'     => $genres,
    ]);
}

/**
 * One entry, in full - read-only, the same deliberate scope the list
 * above took. Genuinely just a client for the existing GET /items/{id},
 * which already returns everything below: condition per component,
 * acquisition and sale history, location, media, hardware specifics where
 * they apply.
 */
/**
 * The pictures on an entry, on a page of their own.
 *
 * The entry page shows them and this is where they are worked on - which is
 * the shape the mobile clients have: a strip you can look at, and a button that
 * opens the place where they are added, described, reordered and removed.
 *
 * They were on the entry page and on the edit form, in three galleries with
 * three sets of buttons. The entry page is for reading an entry and the edit
 * form is about what a release *is*; neither is a place to spend ten minutes
 * captioning photographs.
 */
function items_photos(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/items/' . $id);

    if ($status === 404) {
        not_found('No such entry on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/items');
    }

    [$imgBody] = $client->get('/items/' . $id . '/images');

    render('items/photos', [
        'pageTitle' => $body['data']['title'] . ' · photos',
        'item'      => $body['data'],
        'images'    => $imgBody['data'] ?? [],
    ]);
}

function items_show(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/items/' . $id);

    if ($status === 404) {
        not_found('No such entry on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/items');
    }

    // Always fetched now, not just past the first photo - the upload and
    // delete controls on this page need the real list regardless of count,
    // where the old "only past one" shortcut only ever needed to show a
    // gallery strip.
    [$imgBody] = $client->get('/items/' . $id . '/images');
    $images = $imgBody['data'] ?? [];

    // What it has been worth, when anybody has been watching.
    //
    // Only asked for when the entry has a valuation at all - a request that
    // returns nothing on every entry that has never been priced is a request
    // worth not making.
    $history = [];
    if (!empty($body['data']['valuation'])) {
        [$priceBody, $priceStatus] = $client->get('/items/' . $id . '/prices');
        if ($priceStatus === 200) {
            $history = $priceBody['data'] ?? [];
        }
    }

    // What's installed in it, and what it's installed in - shown inline
    // rather than only reachable through a separate page, since "what's
    // in this machine" is the first thing anyone looking at a machine's
    // own entry actually wants to know.
    [$linksBody] = $client->get('/items/' . $id . '/links');
    $links = $linksBody['data'] ?? [];
    $linkRelations = $linksBody['meta']['relations'] ?? [];

    $maintenance = null;
    if (($body['data']['domain'] ?? '') === 'hardware') {
        [$maintenanceBody, $maintenanceStatus] = $client->get('/items/' . $id . '/maintenance');
        if ($maintenanceStatus === 200) {
            $maintenance = $maintenanceBody;
        }
    }

    render('items/show', [
        'pageTitle' => $body['data']['title'], 'item' => $body['data'], 'images' => $images,
        'cleanupReview' => items_cleanup_context($body['data']),
        'history'   => $history,
        'contains' => $links['contains'] ?? [], 'inside' => $links['inside'] ?? [],
        'linkRelations' => $linkRelations,
        'maintenance' => $maintenance,
    ]);
}

/**
 * Create and edit - deliberately narrower than the real form, the same
 * choice titles' own form already made. items_payload() on the real app
 * covers acquisition, sale, media rows, hardware specifics, box/manual/
 * media graded separately, and more - the API accepts all of it, but a
 * form for every field the engine has ever accepted is its own, much
 * larger piece of work. This covers what identifies an entry and its
 * overall condition: title, platform, category, developer/publisher (the
 * same free-text-resolves-to-a-company pattern titles already uses),
 * release year, condition, completeness, status, and notes. Everything
 * this form does not ask about keeps whatever it already has on an edit,
 * and takes the API's own sensible default on a new entry.
 */
function items_new(): void
{
    $role = isset($_GET['role'])
        && in_array($_GET['role'], ['machine', 'peripheral', 'game', 'application', 'movie', 'tv_show', 'music'], true)
        ? $_GET['role'] : null;
    $domain = isset($_GET['domain']) && in_array($_GET['domain'], ['software', 'hardware', 'video', 'audio'], true)
        ? $_GET['domain']
        // A role implies its own side of the shop - a link only naming
        // one shouldn't also have to spell out the other; asking for a
        // machine or a peripheral is already asking for hardware.
        : (['machine' => 'hardware', 'peripheral' => 'hardware', 'game' => 'software',
            'application' => 'software', 'movie' => 'video', 'tv_show' => 'video',
            'music' => 'audio'][$role ?? ''] ?? null);
    $opts = items_form_options($role, null, $domain);
    $roleLabel = ['machine' => 'a machine', 'peripheral' => 'a peripheral', 'game' => 'a game',
                  'application' => 'an application', 'movie' => 'a movie', 'tv_show' => 'a TV show',
                  'music' => 'a music record'][$role ?? ''] ?? null;
    // Wanted when the link came from the wishlist.
    //
    // Adding from a wishlist and having the entry land on the shelf - and vanish
    // from the list that was open - is the kind of wrong that looks like a failed
    // save.
    //
    // Its own variable rather than a half-built `$item`: the form decides it is
    // editing from `$item === null`, so handing it an array with one key in it
    // would post to the wrong URL and offer a delete button for an entry that
    // does not exist.
    $defaultStatus = (string) ($_GET['status'] ?? '') === 'wishlist' ? 'wishlist' : 'owned';

    render('items/form', [
        'pageTitle' => $roleLabel !== null ? 'Add ' . $roleLabel : 'New entry',
        'item' => null, 'defaultStatus' => $defaultStatus,
        'domain' => $domain, 'role' => $role,
        // The currency list, which the form falls back to the entry's own value
        // without - so the picker offered SEK and nothing else.
        //
        // The keys here are listed by hand, one per option, which is why adding
        // one to `items_form_options()` was not enough on its own.
        'currencies' => $opts['currencies'],
        'platforms' => $opts['platforms'], 'categories' => $opts['categories'], 'locations' => $opts['locations'], 'models' => $opts['models'], 'hardwareModels' => $opts['hardware_models'],
        'machineModels' => $opts['machine_models'], 'environments' => $opts['environments'],
    ]);
}

function items_edit(int $id): void
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/items/' . $id);
    if ($status === 404) {
        not_found('No such entry on file.');
    }
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        redirect('/items');
    }
    $item = $body['data'];

    // Only a machine can have anything fitted to it - the same rule
    // the real app's own hardware form gates this section on. Fetched
    // only when it applies, so editing a game or a record never pays
    // for two calls it has no use for.
    $fitted = [];
    $fittable = [];
    $currentHost = null;
    $installableMachines = [];
    if (($item['kind'] ?? '') === 'machine') {
        [$linksBody, $linksStatus] = $client->get('/items/' . $id . '/links');
        if ($linksStatus === 200) {
            // 'contains', filtered to installed_in - the other three
            // relations (bundled_with, spare_for, connects_to) share
            // the same table but are not what this section is for.
            $fitted = array_values(array_filter($linksBody['data']['contains'] ?? [],
                fn($l) => $l['relation'] === 'installed_in'));
        }
        [$candBody, $candStatus] = $client->get('/items/' . $id . '/links/candidates');
        if ($candStatus === 200) {
            $fittable = $candBody['data'] ?? [];
        }
    } elseif (($item['kind'] ?? '') === 'peripheral') {
        // The same link read from the other end - what this card is
        // fitted into, if anything, and every machine it could be
        // fitted into instead. direction=inside because api_link_
        // refusal() always wants a machine first and a peripheral
        // second, and this entry is the peripheral in that check now,
        // not the machine the default direction assumes.
        [$linksBody, $linksStatus] = $client->get('/items/' . $id . '/links');
        if ($linksStatus === 200) {
            $inside = array_values(array_filter($linksBody['data']['inside'] ?? [],
                fn($l) => $l['relation'] === 'installed_in'));
            $currentHost = $inside[0] ?? null;
        }
        [$candBody, $candStatus] = $client->get('/items/' . $id . '/links/candidates', ['direction' => 'inside']);
        if ($candStatus === 200) {
            $installableMachines = $candBody['data'] ?? [];
        }
    }

    // The entry's own library and its own kind.
    //
    // The add form has always passed a role - "Add a machine" narrows the
    // category picker to machine branches - and the edit form passed none, so
    // reopening that same machine offered the whole tree: every game genre,
    // every film genre, every peripheral branch. The two forms disagreed about
    // the same question, and only one of them was right.
    //
    // `kind` is the effective role the engine already worked out for this entry,
    // so this asks for exactly what the entry is rather than re-deriving it.
    $editRole = in_array($item['kind'] ?? '', ['machine', 'peripheral', 'game', 'application',
                                               'movie', 'tv_show', 'music'], true)
        ? (string) $item['kind'] : null;
    // The entry's own side of the shop, so editing a film is not offered the C64.
    //
    // Safe here because of the guard below: an entry filed against a platform
    // that does not declare this domain has its own put back into the list, so
    // narrowing the choice never silently drops what the entry already says.
    $opts = items_form_options($editRole,
        isset($item['library']['id']) ? (int) $item['library']['id'] : null,
        $item['domain'] ?? null);

    // Whatever this entry already has stays on offer, even if the filter would
    // not have produced it.
    //
    // A role filter asks for branches whose effective role is `game`; an entry
    // filed directly on a branch that declares no kind has none, so its own
    // category would drop out of its own edit form and the select would fall
    // back to "Choose one". Saving would then move it somewhere it never was.
    // Narrowing a picker must never lose the answer already recorded.
    $catId = (int) ($item['category']['id'] ?? 0);
    if ($catId > 0 && !in_array($catId, array_map('intval', array_column($opts['categories'], 'id')), true)) {
        $opts['categories'][] = [
            'id'   => $catId,
            'name' => (string) ($item['category']['name'] ?? 'Current category'),
            'path' => (string) ($item['category']['path'] ?? ($item['category']['name'] ?? '')),
            'platform_id' => $item['platform']['id'] ?? null,
        ];
    }
    $platId = (int) ($item['platform']['id'] ?? 0);
    if ($platId > 0 && !in_array($platId, array_map('intval', array_column($opts['platforms'], 'id')), true)) {
        $opts['platforms'][] = [
            'id'   => $platId,
            'name' => (string) ($item['platform']['name'] ?? 'Current platform'),
            'slug' => (string) ($item['platform']['slug'] ?? ''),
        ];
    }

    // The pictures already on the entry, so the upload panels sit beside what is
    // there rather than above an invisible list. Without this, artwork a
    // metadata agent had just imported was nowhere on the page somebody had gone
    // to precisely because they were working on the pictures.
    [$imgBody, $imgStatus] = $client->get('/items/' . $id . '/images');
    $images = $imgStatus === 200 ? ($imgBody['data'] ?? []) : [];
    // What has been recorded about what this is worth.
    //
    // On the edit screen because that is where somebody goes to disagree with
    // what the catalogue says - a market's quote is evidence rather than gospel,
    // and it may be a different edition or simply wrong for a shelf in another
    // country.
    //
    // A failure leaves it empty rather than stopping the edit: somebody
    // correcting a title should not be blocked by a price table.
    $observations = [];
    [$oBody, $oStatus] = $client->get('/items/' . $id . '/observations');
    if ($oStatus === 200) {
        $observations = $oBody['data'] ?? [];
    }

    render('items/form', [
        'observations' => $observations,
        'pageTitle' => 'Edit ' . $item['title'],
        'domain'    => $item['domain'] ?? null,
        'item'      => $item,
        // The currency list, which the form falls back to the entry's own value
        // without - so the picker offered SEK and nothing else.
        //
        // The keys here are listed by hand, one per option, which is why adding
        // one to `items_form_options()` was not enough on its own.
        'currencies' => $opts['currencies'],
        'platforms' => $opts['platforms'], 'categories' => $opts['categories'], 'locations' => $opts['locations'], 'models' => $opts['models'], 'hardwareModels' => $opts['hardware_models'],
        'machineModels' => $opts['machine_models'], 'environments' => $opts['environments'],
        'fitted'    => $fitted,
        'fittable'  => $fittable,
        'currentHost' => $currentHost,
        'installableMachines' => $installableMachines,
        'images'    => $images,
    ]);
}

/**
 * A client for the general item-links API, gated to installed_in -
 * the same real endpoints /items/{id}/links already handles for the
 * other three relations, just presented here the way the real app's
 * own hardware form does: install one, or remove one, right from the
 * machine's own edit page rather than a separate links screen.
 */
function items_fitted_install(int $id): void
{
    require_login();
    csrf_verify();

    $partId = (int) ($_POST['fit'] ?? 0);
    if ($partId <= 0) {
        redirect('/items/' . $id . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/items/' . $id . '/links', [
        'other_id' => $partId, 'relation' => 'installed_in', 'direction' => 'contains',
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not fit that.'));
    } else {
        flash('ok', 'Fitted.');
    }
    redirect('/items/' . $id . '/edit');
}

function items_fitted_remove(int $id): void
{
    require_login();
    csrf_verify();

    $linkId = (int) ($_POST['remove'] ?? 0);
    if ($linkId <= 0) {
        redirect('/items/' . $id . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/items/' . $id . '/links/' . $linkId);

    if ($status !== 200 && $status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not remove that.');
    } else {
        flash('ok', 'Removed.');
    }
    redirect('/items/' . $id . '/edit');
}

/**
 * The same link as items_fitted_install(), set from a peripheral's own
 * edit page instead of a machine's - the real app's own "Installed in
 * machine" select. A peripheral is in one machine or none, so removing
 * the value simply means never sending a new link at all: nothing here
 * deletes an existing one on its own, that stays items_fitted_remove()'s
 * job whichever page reaches it from.
 */
function items_installed_in_save(int $id): void
{
    require_login();
    csrf_verify();

    $machineId = (int) ($_POST['installed_in_item_id'] ?? 0);
    if ($machineId <= 0) {
        redirect('/items/' . $id . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/items/' . $id . '/links', [
        'other_id' => $machineId, 'relation' => 'installed_in', 'direction' => 'inside',
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not fit that.'));
    } else {
        flash('ok', 'Fitted.');
    }
    redirect('/items/' . $id . '/edit');
}

/**
 * The pickers an entry form needs, scoped to one library.
 *
 * `$libraryId` is the entry's own when editing, and the working library when
 * adding. Both matter, and using the second for the first was a real bug: build
 * 109 scoped these to `working_library()` to stop a picker offering another
 * library's taxonomy, which was right for the add form and wrong for the edit
 * form. Editing an entry on a shelf that is not the one currently selected then
 * drew every picker from the wrong library - so the platform and category the
 * entry actually has were not among the options, both selects fell back to
 * "Choose one", and the hardware model picker vanished entirely because models
 * are per library and the other one had none.
 *
 * Every list here is per library: platforms, the tree, locations, packaging
 * models, hardware models. One argument decides all of them, so they cannot
 * disagree about which shelf is being filled.
 */
function items_form_options(?string $role = null, ?int $libraryId = null,
                            ?string $domain = null): array
{
    $client = CoreEngineClient::forSession();
    $lib = working_library();
    if ($libraryId === null) {
        $libraryId = $lib === null ? null : (int) $lib['id'];
    }
    $scope = $libraryId === null ? [] : ['library_id' => $libraryId];
    [$pBody] = $client->get('/platforms', $scope);
    $platforms = $pBody['data'] ?? [];

    // Only the machines this side of the shop uses.
    //
    // "Add a movie" offered the C64 and the Amiga; "add a game" offered Blu-ray
    // and CD. `platforms.domains` has said which sections a platform takes part
    // in since it replaced machine_class, and the browse filter beside this has
    // used it for a long time - the add form did not, so a picker meant to
    // narrow a choice listed every machine on the instance.
    //
    // The same rule as browse, deliberately: a platform offered in one place and
    // hidden in the other is a difference somebody has to work out.
    //
    // A platform declaring no domains at all is kept: that is a row somebody
    // added by hand without saying, and hiding it would make their own machine
    // vanish from the form with no way to tell why.
    if ($domain !== null) {
        $platforms = array_values(array_filter($platforms, static function (array $p) use ($domain): bool {
            $d = $p['domains'] ?? [];
            return $d === [] || in_array($domain, (array) $d, true);
        }));
    }
    [$lBody] = $client->get('/locations', ['library_id' => $libraryId ?? 0]);

    // A failure leaves it empty and the form falls back to the entry's own
    // value, which is better than a select with nothing in it.
    [$cBody, $cStatus] = $client->get('/currencies');
    $currencies = $cStatus === 200 ? ($cBody['data'] ?? []) : [];

    // One library's tree, matching the platform list beside it.
    //
    // Unscoped, a picker for filing an entry offered every branch of every
    // library the account can read - and choosing one would have filed the entry
    // into a different library's taxonomy than the entry itself belongs to. The
    // platform list here has always been scoped; the category list was not.
    $catScope = $scope;
    if ($role === null) {
        [$cBody] = $client->get('/categories', $catScope);
        $categories = categories_depth_first($cBody['data'] ?? []);
    } else {
        // A role filter returns only the matching leaves, not the
        // ancestors above them - categories_depth_first() walks down
        // from a root by following parent_id, and a leaf whose own
        // parent is missing from the list (because that parent's own
        // role is 'other', not the one being filtered for) is never
        // reached at all. There's no tree to walk here anyway for an
        // "Add a game" picker - a flat list, sorted by its own full
        // breadcrumb, is what the dropdown actually needs.
        [$cBody] = $client->get('/categories', $catScope + ['role' => $role]);
        $categories = $cBody['data'] ?? [];
        usort($categories, fn($a, $b) => strcmp((string) ($a['path'] ?? ''), (string) ($b['path'] ?? '')));

        // Narrowed to the machines this kind actually exists on - "Add
        // a game" showing a printer or a monitor is a picker offering a
        // choice that can only ever be wrong. Derived from the
        // categories just fetched rather than a second request: a
        // category with no platform_id of its own applies to every
        // platform by definition (the same rule category_to_api's own
        // effective-image walk and the form's hardware gating both
        // already lean on), so its presence means the filter can't
        // narrow anything and every platform stays offered.
        $appliesEverywhere = false;
        $matchingIds = [];
        foreach ($categories as $c) {
            $pid = $c['platform_id'] ?? null;
            if ($pid === null) {
                $appliesEverywhere = true;
                break;
            }
            $matchingIds[(int) $pid] = true;
        }
        if (!$appliesEverywhere) {
            $platforms = array_values(array_filter(
                $platforms, fn($p) => isset($matchingIds[(int) $p['id']])
            ));
        }
    }

    [$mBody] = $client->get('/software-models', $scope);
    [$hmBody] = $client->get('/hardware-models', $scope);

    // The two lists the compatibility boxes are built from.
    //
    // Machines only for the hardware side: the question is "which machines does
    // this fit", and offering a peripheral as an answer to it is offering a
    // choice that can only ever be wrong. Environments come whole, since they
    // are already per-platform and the form narrows them client-side the same
    // way it narrows everything else.
    [$machBody] = $client->get('/hardware-models', $scope + ['role' => 'machine']);
    [$envBody] = $client->get('/environments', $scope);

    return [
        // What money an entry can record a price in.
        //
        // The engine's list, so it matches what the instance can convert - a
        // client keeping its own would be a second place to add a currency to.
        'currencies' => $currencies,
        'platforms'  => $platforms,
        'categories' => $categories,
        'models'     => $mBody['data'] ?? [],
        'hardware_models' => $hmBody['data'] ?? [],
        'machine_models'  => $machBody['data'] ?? [],
        'environments'    => $envBody['data'] ?? [],
        'locations'  => location_breadcrumbs($lBody['data'] ?? []),
    ];
}

/**
 * The readable breadcrumb for each location - "Retroway 22 › Basement ›
 * Book Shelf 1" - built here rather than read from the API's own `path`,
 * which is an id path ("/1/7/") for subtree queries, not what a person
 * reads. Matches exactly what the engine's own location_path input parser
 * expects back, since that is what it is compared against server-side.
 * Relies on the list already being depth-first, which /locations already
 * returns.
 */
function location_breadcrumbs(array $rows): array
{
    $stack = []; // depth => name, ancestors of whatever comes next
    $out = [];
    foreach ($rows as $r) {
        $depth = (int) ($r['depth'] ?? 0);
        $stack = array_slice($stack, 0, $depth);
        $stack[] = $r['name'];
        $out[] = ['id' => (int) $r['id'], 'breadcrumb' => implode(' › ', $stack)];
    }
    return $out;
}

/**
 * What this form actually asks about, read from $_POST - not the full breadth
 * the API accepts.
 *
 * Absent keys are left alone by the API, which is what lets a form omit a
 * question it did not ask rather than answering it wrongly.
 */
function items_payload(): array
{
    $payload = [
        'title'           => trim((string) ($_POST['title'] ?? '')),
        'platform_id'     => (int) ($_POST['platform_id'] ?? 0),
        // Sent on every save, blank or not - the hidden field keeps
        // whatever was linked unless the search box above is actually
        // typed into, which clears it via its own input handler. So an
        // edit that never touches the title search leaves the link
        // exactly as it was; one that does, without picking a fresh
        // result, genuinely unlinks it - the API sets whatever this
        // sends rather than treating a present key as "leave alone".
        'title_id'        => (int) ($_POST['title_id'] ?? 0) > 0 ? (int) $_POST['title_id'] : null,
        'category_id'     => (int) ($_POST['category_id'] ?? 0) > 0 ? (int) $_POST['category_id'] : null,
        // The catalogued model this unit is one of.
        //
        // The picker used to be UI only - a select with no name, which filled
        // two fields and was then forgotten. That was fine while it was a
        // convenience; it is not fine now that the fields it fills are held
        // against it, because reopening the entry would show them editable again
        // and the connection would exist only in whoever's memory. The column
        // has been writable through the API throughout.
        // Only when the picker was on the page.
        //
        // It is drawn for hardware, and only when the library has models at all
        // - so on a software entry, or a library whose models have been removed,
        // the field is absent and reading it as "no model" would quietly break
        // the link on the next save of an unrelated field. A marker beside it
        // says the question was asked, the same rule the compatibility lists
        // follow.
        // Sent only when the picker was on the page - see below.
        'model_id'        => (int) ($_POST['hardware_model_id'] ?? 0) > 0
            ? (int) $_POST['hardware_model_id'] : null,
        'developer'       => trim((string) ($_POST['developer'] ?? '')) !== '' ? trim((string) $_POST['developer']) : null,
        'publisher'       => trim((string) ($_POST['publisher'] ?? '')) !== '' ? trim((string) $_POST['publisher']) : null,
        'condition'       => (string) ($_POST['condition_grade'] ?? 'unknown'),
        'completeness'    => (string) ($_POST['completeness'] ?? 'unknown'),
        'status'          => (string) ($_POST['status'] ?? 'owned'),
        'notes'           => trim((string) ($_POST['notes'] ?? '')) !== '' ? trim((string) $_POST['notes']) : null,
        'barcode'         => trim((string) ($_POST['barcode'] ?? '')) !== '' ? trim((string) $_POST['barcode']) : null,
        // Which release this is. Blank means "not recorded", which is null -
        // sending an empty string would store one and make "no region" and
        // "region: nothing" two different states of the same fact.
        'catalog_number'  => trim((string) ($_POST['catalog_number'] ?? '')) !== '' ? trim((string) $_POST['catalog_number']) : null,
        'region'          => trim((string) ($_POST['region'] ?? '')) !== '' ? trim((string) $_POST['region']) : null,
        'language'        => trim((string) ($_POST['language'] ?? '')) !== '' ? trim((string) $_POST['language']) : null,
        'acquired_on'     => trim((string) ($_POST['acquired_on'] ?? '')) !== '' ? trim((string) $_POST['acquired_on']) : null,
        'acquired_from'   => trim((string) ($_POST['acquired_from'] ?? '')) !== '' ? trim((string) $_POST['acquired_from']) : null,
        'acquired_note'   => trim((string) ($_POST['acquired_note'] ?? '')) !== '' ? trim((string) $_POST['acquired_note']) : null,
        'currency'        => trim((string) ($_POST['currency'] ?? '')) !== '' ? trim((string) $_POST['currency']) : null,
        'sold_on'         => trim((string) ($_POST['sold_on'] ?? '')) !== '' ? trim((string) $_POST['sold_on']) : null,
        'sold_to'         => trim((string) ($_POST['sold_to'] ?? '')) !== '' ? trim((string) $_POST['sold_to']) : null,
        'sold_note'       => trim((string) ($_POST['sold_note'] ?? '')) !== '' ? trim((string) $_POST['sold_note']) : null,
        'sold_currency'   => trim((string) ($_POST['sold_currency'] ?? '')) !== '' ? trim((string) $_POST['sold_currency']) : null,
        'valued_on'       => trim((string) ($_POST['valued_on'] ?? '')) !== '' ? trim((string) $_POST['valued_on']) : null,
        'location_path'   => trim((string) ($_POST['location_path'] ?? '')),
    ];
    $year = trim((string) ($_POST['release_year'] ?? ''));
    $payload['release_year'] = $year !== '' && ctype_digit($year) ? (int) $year : null;
    $price = trim((string) ($_POST['acquired_price'] ?? ''));
    $payload['acquired_price'] = $price !== '' && is_numeric($price) ? (float) $price : null;
    $soldPrice = trim((string) ($_POST['sold_price'] ?? ''));
    $payload['sold_price'] = $soldPrice !== '' && is_numeric($soldPrice) ? (float) $soldPrice : null;
    $value = trim((string) ($_POST['current_value'] ?? ''));
    $payload['current_value'] = $value !== '' && is_numeric($value) ? (float) $value : null;
    $rating = trim((string) ($_POST['rating'] ?? ''));
    $payload['rating'] = $rating !== '' && ctype_digit($rating) ? (int) $rating : null;
    // Comma-separated names, find-or-create - the same shape sync_item_tags()
    // itself parses, sent through unchanged rather than split and rejoined
    // here for no reason.
    $payload['tags'] = array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['tags'] ?? '')))));

    // Compatibility and environments.
    //
    // Guarded by their own hidden marker fields, the same trick the hardware
    // half uses. Unticking every box has to send an empty list rather than no
    // key at all - the API leaves a list alone when the key is absent, so
    // without the marker the last tick could be added but never removed. And
    // the marker has to be conditional too: a form that never drew the section
    // must not send an empty list and silently wipe what was there.
    if (isset($_POST['compat_shown'])) {
        $payload['compatibility'] = array_values(array_filter(
            array_map('intval', (array) ($_POST['item_compatibility'] ?? [])),
            static fn(int $v): bool => $v > 0
        ));
    }
    if (isset($_POST['env_shown'])) {
        $payload['environments'] = array_values(array_filter(
            array_map('intval', (array) ($_POST['item_environments'] ?? [])),
            static fn(int $v): bool => $v > 0
        ));
    }

    // The hardware half - a side table on the engine, but sent through the
    // same PATCH body, so nothing here needs a second request. Only added
    // to the payload when the section was actually shown and posted -
    // items_hardware_shown() guards this, so a software title's payload
    // never carries hardware keys the API would otherwise have to ignore.
    if (isset($_POST['hw_shown'])) {
        $payload['working_state'] = (string) ($_POST['working_state'] ?? 'untested');
        // `provides` and `fits` are gone from the form and gone from here.
        //
        // Leaving them in the loop would have been worse than harmless: an
        // absent input reads as an empty string and is sent as null, so every
        // save of an unrelated field would have quietly cleared what a card
        // already said it provides and fits. A form that no longer asks a
        // question must also stop answering it.
        //
        // Both were specifications wearing a dedicated box - "8MB Fast RAM" is a
        // Specification row, and what a card fits is the checked list below it.
        foreach (['model', 'board_revision', 'firmware', 'serial_number', 'modifications',
                  'interface'] as $key) {
            $v = trim((string) ($_POST['hw_' . $key] ?? ''));
            $payload[$key] = $v !== '' ? $v : null;
        }
        foreach (['recapped_on', 'serviced_on'] as $key) {
            $v = trim((string) ($_POST['hw_' . $key] ?? ''));
            $payload[$key] = $v !== '' ? $v : null;
        }
        $year = trim((string) ($_POST['hw_manufactured_year'] ?? ''));
        $payload['manufactured_year'] = $year !== '' && ctype_digit($year) ? (int) $year : null;

        // Specification rows - Processor, Memory, whatever this machine has -
        // sent as parallel arrays from the repeater, rebuilt into the
        // {label, value} shape the API itself expects. A row with no label
        // is not a row; the API already drops those too, but there is no
        // reason to send a blank one.
        $labels = (array) ($_POST['spec_label'] ?? []);
        $values = (array) ($_POST['spec_value'] ?? []);
        $specs = [];
        foreach ($labels as $i => $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }
            $specs[] = ['label' => $label, 'value' => trim((string) ($values[$i] ?? ''))];
        }
        $payload['specs'] = $specs;
    }

    // The non-hardware counterpart above - its own repeater, its own
    // input names, its own payload key (item_specs, not specs, since
    // that name already belongs to the hardware block above and the
    // two forms never both render for the same entry anyway).
    if (isset($_POST['item_specs_shown'])) {
        $labels = (array) ($_POST['item_spec_label'] ?? []);
        $values = (array) ($_POST['item_spec_value'] ?? []);
        $specs = [];
        foreach ($labels as $i => $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }
            $specs[] = ['label' => $label, 'value' => trim((string) ($values[$i] ?? ''))];
        }
        $payload['item_specs'] = $specs;
    }

    // What it comes on - a row per medium, since a release is often more
    // than one ("6 x 3.5-inch disk" and "1 x CD-ROM" are two rows, not one
    // sentence). Applies to any item, not just hardware, so this sits
    // outside the hw_shown guard above.
    $media = (array) ($_POST['media_medium'] ?? []);
    $qty   = (array) ($_POST['media_qty'] ?? []);
    $rows = [];
    foreach ($media as $i => $medium) {
        $medium = trim((string) $medium);
        if ($medium === '') {
            continue;
        }
        $rows[] = ['medium' => $medium, 'quantity' => max(1, (int) ($qty[$i] ?? 1))];
    }
    $payload['media'] = $rows;

    // Reference links - MobyGames, Lemon Amiga, wherever this release is
    // documented elsewhere. Label is optional on the engine side (it falls
    // back to the URL's own host); a row with no URL at all is not a row.
    $linkLabels = (array) ($_POST['link_label'] ?? []);
    $linkUrls   = (array) ($_POST['link_url'] ?? []);
    $links = [];
    foreach ($linkUrls as $i => $url) {
        $url = trim((string) $url);
        if ($url === '') {
            continue;
        }
        $links[] = ['label' => trim((string) ($linkLabels[$i] ?? '')), 'url' => $url];
    }
    $payload['links'] = $links;

    // The catalogued model, only when the picker was on the page.
    //
    // It is drawn for hardware, and only when the library has models at all - so
    // on a software entry, or a library whose models have been removed, the
    // field is absent and reading that as "no model" would quietly break the
    // link on the next save of an unrelated field. The marker says the question
    // was asked; without it the key is dropped and the API leaves the stored
    // answer alone. The same rule the compatibility lists follow.
    if (!isset($_POST['model_shown'])) {
        unset($payload['model_id']);
    }

    return $payload;
}

function items_store(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $payload = items_payload();
    if ($payload['title'] === '' || $payload['platform_id'] <= 0 || $payload['category_id'] === null) {
        flash('error', 'An entry needs a title, a platform, and a category.');
        redirect('/items/new');
    }
    $payload['library_id'] = (int) $lib['id'];

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/items', $payload);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not add that.'));
        redirect('/items/new');
    }

    flash('ok', 'Entry added.');
    redirect('/items/' . $body['data']['id']);
}

function items_update_action(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/items/' . $id);
        if ($status !== 204 && $status !== 200) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/items/' . $id . '/edit');
        }
        flash('ok', 'Entry removed.');
        redirect('/items');
    }

    $payload = items_payload();
    if ($payload['title'] === '' || $payload['platform_id'] <= 0) {
        flash('error', 'An entry needs a title and a platform.');
        redirect('/items/' . $id . '/edit');
    }

    [$body, $status] = $client->patch('/items/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/items/' . $id . '/edit');
    }

    flash('ok', 'Saved.');
    redirect('/items/' . $id);
}

/**
 * Upload a photo - a real, working `upload()` helper on CoreEngineClient
 * already existed for this, built ahead of any screen that used it.
 * This is the first one to actually call it.
 */
function items_images_upload(int $itemId): void
{
    require_login();
    csrf_verify();

    // Back where the upload was started from.
    //
    // The upload forms live on the edit page now, and sending somebody to the
    // view page afterwards would throw them out of what they were doing after
    // every single photo. The Referer is only trusted to distinguish these two
    // pages of this application - never followed as a URL - so a forged one can
    // choose between two harmless destinations and nothing else.
    $ref  = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $back = str_contains($ref, '/items/' . $itemId . '/edit')
        ? '/items/' . $itemId . '/edit'
        : '/items/' . $itemId;

    if (!isset($_FILES['file']) || (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a photo to upload.');
        redirect($back);
    }

    $kind = (string) ($_POST['kind'] ?? 'other');
    // Which of the two galleries this is going into. Sent in the query string
    // beside kind because this is a multipart upload and the engine reads both
    // from either place. Anything but 'official' is somebody's own photograph,
    // which is the safe direction to round toward.
    $provenance = ($_POST['provenance'] ?? '') === 'official' ? 'official' : 'personal';

    // A caption, when one was given.
    //
    // The mobile clients have offered one since photographs were added there,
    // and this had no field for it - so a picture uploaded from a browser could
    // only be described afterwards, on a different screen, by somebody who knew
    // that screen existed.
    //
    // Sent as `image_captions[]`, which is the field the engine already reads -
    // one caption per file, in the order the browser sent them. A query
    // parameter would have been ignored: the multipart branch takes the kind and
    // the provenance from either place and the caption from the form only.
    $caption = trim((string) ($_POST['caption'] ?? ''));

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->upload(
        '/items/' . $itemId . '/images?kind=' . urlencode($kind)
            . '&provenance=' . urlencode($provenance),
        'file',
        $_FILES['file']['tmp_name'],
        $_FILES['file']['name'],
        $caption !== '' ? ['image_captions[]' => $caption] : []
    );

    if ($status !== 201) {
        $detail = $body['error']['details']['errors'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not upload that.'));
        redirect($back);
    }

    flash('ok', $provenance === 'official' ? 'Added to the first gallery.' : 'Photo added.');
    redirect($back);
}

/**
 * Move a picture from one gallery to the other - the correction somebody makes
 * after putting a scan of the box in with their own photographs, or the other
 * way round. A PATCH rather than a delete-and-reupload, so the picture keeps its
 * id, its caption, and its place as the cover if it was one.
 */
/**
 * Make one picture the cover.
 *
 * Any of them, artwork or photograph. The gallery outlined whichever one was the
 * cover and offered no way to change it - so the cover was whatever the metadata
 * agent happened to import first, and a better scan sat beside it unusable.
 *
 * The engine clears the flag on the others itself, which is why this sends one
 * field and not a list.
 */
/**
 * Correct or forget one recorded valuation.
 *
 * A market's quote is evidence rather than gospel - a different edition, a
 * mispriced listing, or simply wrong for a shelf in another country.
 */
function items_observation(int $id): void
{
    csrf_verify();
    $client = CoreEngineClient::forSession();

    // Adding one, which names no observation because there is not one yet.
    //
    // A market's quote is evidence and so is a shelf: somebody who watched three
    // copies sell locally knows something no source does, and had nowhere to say
    // it.
    if ((string) ($_POST['action'] ?? '') === 'add') {
        [$body, $status] = $client->post('/items/' . $id . '/observations', [
            'amount'      => (float) ($_POST['amount'] ?? 0),
            'observed_on' => (string) ($_POST['observed_on'] ?? ''),
            'band'        => (string) ($_POST['band'] ?? ''),
            'currency'    => (string) ($_POST['currency'] ?? ''),
            'sales_count' => (string) ($_POST['sales_count'] ?? ''),
            'volume_note' => (string) ($_POST['volume_note'] ?? ''),
        ]);
        if ($status === 200 || $status === 201) {
            flash('ok', 'Recorded.');
        } else {
            $detail = $body['error']['details'] ?? [];
            flash('error', $detail !== [] ? implode(' ', $detail)
                : ($body['error']['message'] ?? 'Could not record that.'));
        }
        redirect('/items/' . $id . '/edit');
    }

    $observationId = (int) ($_POST['observation_id'] ?? 0);
    if ($observationId <= 0) {
        flash('error', 'No observation was named.');
        redirect('/items/' . $id . '/edit');
    }

    if ((string) ($_POST['action'] ?? '') === 'delete') {
        [$body, $status] = $client->delete('/observations/' . $observationId);
        flash($status === 200 || $status === 204 ? 'ok' : 'error',
            $status === 200 || $status === 204
                ? 'Forgotten.'
                : ($body['error']['message'] ?? 'Could not forget that.'));
        redirect('/items/' . $id . '/edit');
    }

    // Sent as they were typed, blanks included: an empty sales count means
    // "unknown" and the engine stores that as null, which is different from
    // zero and from leaving the old number in place.
    [$body, $status] = $client->patch('/observations/' . $observationId, [
        'amount'      => (float) ($_POST['amount'] ?? 0),
        // The day it was seen, which the row could show and not change - and a
        // price is a fact about a day: the chart places it on a timeline and the
        // conversion uses that day's rate, so a mistyped one was permanent.
        'observed_on' => (string) ($_POST['observed_on'] ?? ''),
        'sales_count' => (string) ($_POST['sales_count'] ?? ''),
        'volume_note' => (string) ($_POST['volume_note'] ?? ''),
    ]);
    flash($status === 200 ? 'ok' : 'error',
        $status === 200 ? 'Corrected.' : ($body['error']['message'] ?? 'Could not save that.'));
    redirect('/items/' . $id . '/edit');
}

function items_images_cover(int $itemId, int $imageId): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/images/' . $imageId, ['is_primary' => true]);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not make that the cover.');
    } else {
        flash('ok', 'Cover set.');
    }
    redirect('/items/' . $itemId);
}

function items_images_move(int $itemId, int $imageId): void
{
    require_login();
    csrf_verify();

    $to = ($_POST['provenance'] ?? '') === 'official' ? 'official' : 'personal';
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/images/' . $imageId, ['provenance' => $to]);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not move that photo.');
    } else {
        flash('ok', $to === 'official'
            ? 'Moved to the release artwork.'
            : 'Moved to your own photos.');
    }
    redirect('/items/' . $itemId);
}

/**
 * What one photograph is of, and a line about it.
 *
 * The kind was chosen once for a whole upload - a batch default, applied to
 * every file in it - so a box front and its manual arriving together both got
 * whichever was picked. The caption could not be set from this client at all,
 * though the API has taken one throughout.
 *
 * Both per photograph now, edited where the photographs are.
 */
function items_images_describe(int $itemId, int $imageId): void
{
    require_login();
    csrf_verify();

    $payload = [];
    if (isset($_POST['kind'])) {
        $payload['kind'] = (string) $_POST['kind'];
    }
    if (isset($_POST['caption'])) {
        // Empty means "no caption", which the engine stores as null - so
        // clearing the box actually clears it rather than leaving what was
        // there.
        $payload['caption'] = trim((string) $_POST['caption']);
    }
    if ($payload === []) {
        redirect('/items/' . $itemId . '/edit');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/images/' . $imageId, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
    } else {
        flash('ok', 'Photo updated.');
    }
    // Back to the edit page, which is where the photographs are described.
    redirect('/items/' . $itemId . '/edit');
}

function items_images_delete(int $itemId, int $imageId): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/images/' . $imageId);

    if ($status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not remove that photo.');
    } else {
        flash('ok', 'Photo removed.');
    }
    redirect('/items/' . $itemId);
}

/**
 * Related items - this card is installed in that machine, this disk is
 * bundled with that box. Not a picker built here from a fresh list: a
 * library can hold hundreds of entries, so this is a real search
 * round-trip rather than one long select. Two steps rather than live
 * search - type a query, see matches, pick one - the same shape every
 * other server-rendered form in this client already takes, without
 * needing new client-side search machinery for one screen.
 */
function items_links_index(int $itemId): void
{
    $client = CoreEngineClient::forSession();
    [$itemBody, $itemStatus] = $client->get('/items/' . $itemId);
    if ($itemStatus !== 200) {
        flash('error', $itemBody['error']['message'] ?? 'The server did not accept that request.');
        redirect('/items');
    }

    [$linksBody] = $client->get('/items/' . $itemId . '/links');

    $q = !empty($itemBody['data']['can_edit']) ? trim((string) ($_GET['q'] ?? '')) : '';
    $results = [];
    if ($q !== '') {
        [$searchBody] = $client->get('/items', ['q' => $q, 'per_page' => 15]);
        $results = array_filter($searchBody['data'] ?? [], fn($r) => (int) $r['id'] !== $itemId);
    }

    render('items/links', [
        'pageTitle' => 'Where is it used? · ' . $itemBody['data']['title'],
        'item'      => $itemBody['data'],
        'contains'  => $linksBody['data']['contains'] ?? [],
        'inside'    => $linksBody['data']['inside'] ?? [],
        'relations' => $linksBody['meta']['relations'] ?? [],
        'q'         => $q,
        'results'   => array_values($results),
    ]);
}

function items_maintenance_save(int $itemId, ?int $entryId = null, bool $delete = false): void
{
    require_login();
    csrf_verify();
    $client = CoreEngineClient::forSession();
    $path = '/items/' . $itemId . '/maintenance';
    if ($delete) {
        [$body, $status] = $client->delete($path . '/' . $entryId);
    } else {
        $photo = (string) ($_POST['photo_id'] ?? '');
        $payload = [
            'kind' => (string) ($_POST['kind'] ?? ''),
            'happened_on' => (string) ($_POST['happened_on'] ?? ''),
            'note' => (string) ($_POST['note'] ?? ''),
            'photo_id' => $photo === '' ? null : (int) $photo,
        ];
        if ($entryId === null && isset($_POST['completed_due_on'])) {
            $payload['completed_due_on'] = (string) $_POST['completed_due_on'];
        }
        [$body, $status] = $entryId === null
            ? $client->post($path, $payload)
            : $client->put($path . '/' . $entryId, $payload);
    }
    if (in_array($status, [200, 201, 204], true)) {
        flash('ok', $delete ? 'Maintenance record removed.' : 'Maintenance record saved.');
    } else {
        $details = $body['error']['details'] ?? [];
        flash('error', $details !== [] ? implode(' ', $details)
            : ($body['error']['message'] ?? 'Could not save the maintenance record.'));
    }
    redirect('/items/' . $itemId, [], 'maintenance');
}

function items_links_create(int $itemId): void
{
    require_login();
    csrf_verify();

    $otherId = (int) ($_POST['other_id'] ?? 0);
    if ($otherId <= 0) {
        flash('error', 'Choose which entry to relate this to.');
        redirect('/items/' . $itemId . '/links');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/items/' . $itemId . '/links', [
        'other_id'  => $otherId,
        'relation'  => (string) ($_POST['relation'] ?? 'installed_in'),
        'direction' => (string) ($_POST['direction'] ?? 'contains'),
        'note'      => trim((string) ($_POST['note'] ?? '')) !== '' ? trim((string) $_POST['note']) : null,
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not relate those.'));
        redirect('/items/' . $itemId . '/links');
    }

    flash('ok', 'Related.');
    redirect('/items/' . $itemId . '/links');
}

function items_links_delete(int $itemId, int $linkId): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/items/' . $itemId . '/links/' . $linkId);

    if ($status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not remove that.');
    } else {
        flash('ok', 'Removed.');
    }
    redirect('/items/' . $itemId . '/links');
}

/**
 * Yes or no to a photograph that is waiting.
 *
 * Back where the decision was made. The queue lives on the library's edit page,
 * and the library id is not in this route - the engine reads it from the picture
 * itself, which is what stops a request approving a picture into a library it is
 * not in. So the return address comes from the Referer, trusted only to pick
 * between two pages of this application and never followed as a URL.
 */
function images_decide(int $imageId, bool $approve): void
{
    csrf_verify();

    $ref  = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $back = preg_match('#/libraries/(\d+)/edit#', $ref, $m) === 1
        ? '/libraries/' . (int) $m[1] . '/edit'
        : '/libraries';

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/images/' . $imageId . '/' . ($approve ? 'approve' : 'reject'));

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not decide on that photo.');
    } else {
        flash('ok', $approve
            ? 'Photograph approved. It shows on its entry now.'
            : 'Photograph refused and removed.');
    }
    redirect($back);
}

function items_maintenance_reminder(int $itemId): void
{
    csrf_verify();
    $date = (string) ($_POST['due_on'] ?? '');
    $repeat = (string) ($_POST['repeat_months'] ?? '');
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->put('/items/' . $itemId . '/maintenance-reminder', [
        'due_on' => $date === '' ? null : $date,
        'repeat_months' => $date === '' || $repeat === '' ? null : (int) $repeat,
    ]);
    if ($status === 204) {
        flash('ok', $date === '' ? 'Maintenance reminder cleared.' : 'Maintenance reminder scheduled.');
    } else {
        flash('error', $body['error']['message'] ?? 'Could not save the reminder.');
    }
    redirect('/items/' . $itemId, [], 'maintenance');
}

function items_maintenance_reminders(): void
{
    $library = working_library();
    if ($library === null) {
        not_found('Choose a library first.');
    }
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/libraries/' . (int) $library['id'] . '/maintenance-reminders');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not load maintenance reminders.');
        redirect('/items');
    }
    render('items/maintenance-reminders', [
        'pageTitle' => 'Maintenance reminders', 'library' => $library, 'reminders' => $body['data'],
    ]);
}
