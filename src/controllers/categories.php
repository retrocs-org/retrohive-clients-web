<?php
declare(strict_types=1);

/**
 * The filing tree - one platform's branch at a time, not the whole
 * library at once. The real tree editor renders thousands of rows across
 * every machine a library holds and manages that with its own search and
 * machine/maker filters; this follows the same reasoning with a single
 * platform selector instead, agreed as the right simplification rather
 * than assumed.
 *
 * A real collapsible tree plus a detail panel, not a flat list - <details>
 * gives expand/collapse natively, and which node is selected is carried
 * in the URL (?node=) the same way the real screen does it, so there is
 * no client-side selection state to keep in sync with the server at all.
 *
 * Create, rename, move, reorder, delete, and set the branch's own picture.
 *
 * The note here used to list reordering among what was out of scope; it was
 * built afterwards and the note was not updated. What genuinely is not here:
 * copy-subtree, and the model-attachment and metadata-agent scoping the engine's
 * own detail panel shows. The role/section switch a rename performs is done by
 * the engine on its side of api_categories_update(), so it happens whether this
 * client knows about it or not.
 */
function categories_index(): void
{
    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    $client = CoreEngineClient::forSession();
    [$platBody, $platStatus] = $client->get('/platforms', ['library_id' => $lib['id']]);
    if ($platStatus === 401) {
        session_destroy();
        redirect('/login');
    }
    $platforms = $platBody['data'] ?? [];

    $platformId = isset($_GET['platform_id']) ? (int) $_GET['platform_id'] : 0;
    if ($platformId <= 0 && $platforms !== []) {
        $platformId = (int) $platforms[0]['id'];
    }

    $rows = [];
    if ($platformId > 0) {
        [$body, $status] = $client->get('/categories', ['platform_id' => $platformId]);
        if ($status !== 200) {
            flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        } else {
            // The API returns whatever order the query happens to give, and
            // the tree only reads correctly walked depth-first, parent
            // immediately before its own children - lost in an earlier
            // rewrite of this screen, which rendered the API's raw order
            // instead. A child landing after an unrelated sibling of its
            // parent, at the same indent, is exactly what that looks like:
            // not missing, just in the wrong place in the flat list the
            // tree's data-parent/data-node chain is built from.
            $rows = categories_depth_first($body['data'] ?? []);
        }
    }

    $byId = [];
    foreach ($rows as $r) {
        $byId[(int) $r['id']] = $r;
    }
    $selectedId = isset($_GET['node']) ? (int) $_GET['node'] : 0;
    $selected   = $byId[$selectedId] ?? null;

    // The pictures the engine ships, offered beside the upload field. Only
    // fetched when a node is actually selected, since that is the only state
    // where the picker is drawn.
    $stockImages = [];
    if ($selected !== null) {
        [$stockBody, $stockStatus] = $client->get('/stock-images');
        if ($stockStatus === 200) {
            $stockImages = $stockBody['data'] ?? [];
        }
    }

    // Which sources the selected branch is asked about.
    //
    // Only when a branch is selected - the panel belongs to that branch, and
    // fetching it for a page that is showing nothing in particular is a request
    // for a section nobody is looking at.
    //
    // A failure leaves it empty, so the panel simply does not appear rather than
    // showing a table that cannot be acted on.
    $sources    = [];
    $mayScope   = false;
    if ($selected !== null) {
        [$srcBody, $srcStatus] = $client->get('/categories/' . (int) $selected['id'] . '/sources');
        if ($srcStatus === 200) {
            $sources  = $srcBody['data'] ?? [];
            $mayScope = !empty($srcBody['meta']['can_edit']);
        }
    }

    // May this account reshape this library's tree?
    //
    // The screen has been drawing Add, Rename, Move and Delete for anybody who
    // could reach it, so a read-only member of somebody else's library was
    // offered four controls whose only possible outcome was a refusal from the
    // engine. Nothing could be damaged - the API checks on the write, which is
    // where the rule belongs - but a control that exists to say no is worse than
    // no control: following it is the only way to find out.
    //
    // The same question templates/companies/index.php has always asked, asked
    // here at last.
    $mayEdit = can_manage_library();

    render('categories/index', [
        'sources'    => $sources,
        'mayScope'   => $mayScope,
        'mayEdit'    => $mayEdit,
        'pageTitle'  => 'Categories',
        'library'    => $lib,
        'platforms'  => $platforms,
        'platformId' => $platformId,
        'rows'       => $rows,
        'byParent'   => categories_group_by_parent($rows),
        'selected'   => $selected,
        'stockImages' => $stockImages,
    ]);
}

/** Children grouped under their parent id, 0 meaning the platform's own root. */
function categories_group_by_parent(array $rows): array
{
    $byParent = [];
    foreach ($rows as $r) {
        $byParent[(int) ($r['parent_id'] ?? 0)][] = $r;
    }
    return $byParent;
}

/** Parent immediately before its own children, recursively - what the tree's flat data-parent/data-node chain actually needs. */
function categories_depth_first(array $rows): array
{
    $byParent = categories_group_by_parent($rows);

    // A root is a node whose parent is not in this set - not only one whose
    // parent_id is 0.
    //
    // This walked from 0 and nothing else, which worked by accident and then
    // stopped. A platform's root node is filed in one section, and for a
    // computer that section is Hardware: `?domain=hardware` therefore returned
    // the Amiga node and the walk found its way down from there, while
    // `?domain=software` returned the Software branch whose parent - the Amiga
    // node - had just been filtered out. No row had parent_id 0, the walk
    // emitted nothing, and the software browser's category filter was empty.
    // Video and audio were unaffected only because those platforms have one
    // section and their roots are in it.
    //
    // Reachability, not parentage, is the right test for a filtered subtree.
    $present = [];
    foreach ($rows as $r) {
        $present[(int) $r['id']] = true;
    }

    $out  = [];
    $seen = [];
    $walk = function (int $parentId) use (&$walk, &$out, &$seen, $byParent): void {
        foreach ($byParent[$parentId] ?? [] as $r) {
            $id = (int) $r['id'];
            // A cycle would otherwise hang the request rather than draw a wrong
            // tree, and this is drawing a filter, not validating a taxonomy.
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = $r;
            $walk($id);
        }
    };

    foreach ($rows as $r) {
        $parent = (int) ($r['parent_id'] ?? 0);
        if ($parent === 0 || !isset($present[$parent])) {
            $id = (int) $r['id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $out[] = $r;
            $walk($id);
        }
    }

    // Anything still unvisited, appended rather than dropped.
    //
    // Only reachable if the rows contain a cycle, which should not happen - but
    // a filter that silently omits rows is the exact failure this function has
    // just been fixed for, and losing them quietly a second time for a
    // different reason would be worse than showing them out of order.
    foreach ($rows as $r) {
        if (!isset($seen[(int) $r['id']])) {
            $seen[(int) $r['id']] = true;
            $out[] = $r;
        }
    }
    return $out;
}

function categories_save(): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $action = (string) ($_POST['action'] ?? 'save');
    $id     = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
    $platformId = (int) ($_POST['platform_id'] ?? 0);
    $back = ['platform_id' => (string) $platformId];

    if ($action === 'delete' && $id !== null) {
        [$body, $status] = $client->delete('/categories/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
            redirect('/categories', $back + ['node' => (string) $id]);
        }
        flash('ok', 'Removed.');
        redirect('/categories', $back);
    }

    // The + on a row: one press, a branch, and the rename box open on it.
    //
    // It used to be an anchor to the Add panel at the foot of the page - scroll,
    // type a name, press Add - which is the three steps the button was
    // introduced to save. The panel stays for adding one deliberately somewhere
    // else; this is for the common case, which is a branch under the row you are
    // looking at.
    if ($action === 'quick_add' && $id !== null) {
        // A name that cannot collide with the last one. Two branches called the
        // same thing in the same place are indistinguishable in a picker, and
        // the slug the engine derives has to be unique anyway - so a second
        // press must not produce a refusal where somebody expected a row.
        [$listBody] = $client->get('/categories', ['platform_id' => $platformId]);
        $taken = array_column($listBody['data'] ?? [], 'name');
        $base  = 'New branch';
        $name  = $base;
        for ($n = 2; in_array($name, $taken, true); $n++) {
            $name = $base . ' ' . $n;
        }

        [$body, $status] = $client->post('/categories', [
            'parent_id'   => $id,
            'name'        => $name,
            'platform_id' => $platformId > 0 ? $platformId : null,
        ]);
        if ($status !== 200 && $status !== 201) {
            $detail = $body['error']['details'] ?? [];
            flash('error', $detail !== [] ? implode(' ', $detail)
                : ($body['error']['message'] ?? 'Could not add that.'));
            redirect('/categories', $back + ['node' => (string) $id]);
        }
        // Opened, so the next keystroke is the rename - which is the whole point
        // of making it before asking what it is called.
        redirect('/categories', $back + ['node' => (string) ($body['data']['id'] ?? $id)]);
    }

    if ($action === 'shift' && $id !== null) {
        $direction = (string) ($_POST['direction'] ?? '');
        [$body, $status] = $client->get('/categories', ['platform_id' => $platformId]);
        $rows = $body['data'] ?? [];
        $byId = [];
        foreach ($rows as $r) { $byId[(int) $r['id']] = $r; }
        $node = $byId[$id] ?? null;
        if ($node === null) {
            not_found('No such category.');
        }
        // Siblings, in the same order the tree itself now shows them -
        // sort_order first, name second, matching what the API's own
        // ordering was just fixed to actually respect rather than silently
        // ignore. Swapping with whichever neighbour is genuinely adjacent
        // in that order, not just adjacent by id.
        $siblings = array_values(array_filter($rows, fn($r) =>
            ($r['parent_id'] ?? null) === $node['parent_id']));
        usort($siblings, fn($a, $b) =>
            [$a['sort_order'], $a['name']] <=> [$b['sort_order'], $b['name']]);
        $pos = null;
        foreach ($siblings as $i => $s) {
            if ((int) $s['id'] === $id) {
                $pos = $i;
                break;
            }
        }
        $swapWith = $direction === 'up' ? ($pos - 1) : ($pos + 1);
        if ($pos !== null && $swapWith >= 0 && $swapWith < count($siblings)) {
            $other = $siblings[$swapWith];
            $client->patch('/categories/' . $id, ['sort_order' => (int) $other['sort_order']]);
            $client->patch('/categories/' . (int) $other['id'], ['sort_order' => (int) $node['sort_order']]);
        }
        redirect('/categories', $back + ['node' => (string) $id]);
    }

    if ($action === 'order') {
        // A whole arrangement, written once.
        //
        // The tree lets somebody move rows about without a request per nudge -
        // five moves used to be five page loads, each one scrolling back to the
        // top of a tree they were part-way through arranging. This is the save
        // at the end of that.
        //
        // Only the rows that actually moved are written. A tree of forty
        // branches would otherwise be forty PATCHes for two changes, and every
        // one of them a chance to fail half-way.
        $wanted = array_values(array_filter(array_map('intval', (array) ($_POST['order'] ?? []))));
        if ($wanted === []) {
            redirect('/categories', $back);
        }

        [$body] = $client->get('/categories', ['platform_id' => $platformId]);
        $rows = $body['data'] ?? [];
        $byId = [];
        foreach ($rows as $r) { $byId[(int) $r['id']] = $r; }

        // Position within the parent, in the order the tree now shows them.
        $seen = [];
        foreach ($wanted as $nodeId) {
            $node = $byId[$nodeId] ?? null;
            if ($node === null) {
                continue;
            }
            $parent = $node['parent_id'] === null ? 0 : (int) $node['parent_id'];
            $seen[$parent] = ($seen[$parent] ?? 0) + 1;
            // Tens, so a later insertion has somewhere to go without renumbering
            // everything around it.
            $order = $seen[$parent] * 10;
            if ((int) $node['sort_order'] !== $order) {
                $client->patch('/categories/' . $nodeId, ['sort_order' => $order]);
            }
        }
        redirect('/categories', $back);
    }

    if ($action === 'move' && $id !== null) {
        $newParent = (int) ($_POST['new_parent_id'] ?? 0);
        [$body, $status] = $client->post('/categories/' . $id . '/move', ['parent_id' => $newParent]);
        if ($status !== 200) {
            $detail = $body['error']['details'] ?? [];
            flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not move that.'));
        } else {
            flash('ok', 'Moved.');
        }
        redirect('/categories', $back + ['node' => (string) $id]);
    }

    // Renaming a branch that exists, and nothing else.
    //
    // This used to create one too, when no id came with the post - that was the
    // "Add a branch" panel at the foot of the page, which is gone: the + on a
    // row makes a branch under it in one press through `quick_add` above.
    //
    // So the create half is removed rather than left as a handler no form
    // reaches. A screen with no way to send something is not a rule; a handler
    // that still accepts it is a second way in, and the interesting thing about
    // that panel was that it carried the only place a parent could be chosen
    // wrongly.
    if ($id === null) {
        flash('error', 'Press + on a row to add a branch under it.');
        redirect('/categories', $back);
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the branch a name.');
        redirect('/categories', $back + ['node' => (string) $id]);
    }

    $patch = ['name' => $name];
    // Only sent if the field was actually on the form - a root's detail panel
    // has no Kind select at all, and the API refuses a role on a root outright,
    // so there is nothing to send for one.
    if (isset($_POST['role'])) {
        $patch['role'] = (string) $_POST['role'];
    }
    [$body, $status] = $client->patch('/categories/' . $id, $patch);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/categories', $back + ['node' => (string) $id]);
    }

    flash('ok', 'Saved.');
    redirect('/categories', $back + ['node' => (string) $id]);
}

/**
 * What this branch's own entries look like with no photograph of their
 * own - a client for POST /categories/{id}/image, the same upload
 * machinery a profile picture already uses (CoreEngineClient::upload(),
 * not post()).
 */
/**
 * Switch a source on or off for this branch, or hand it back to the ancestry.
 */
function categories_source_set(int $id): void
{
    csrf_verify();
    $client = CoreEngineClient::forSession();

    [$body, $status] = $client->post('/categories/' . $id . '/sources', [
        'provider_id' => (int) ($_POST['provider_id'] ?? 0),
        'state'       => (string) ($_POST['state'] ?? ''),
        // Nothing sent for the platform.
        //
        // The form's `platform_id` is which machine's tree is on screen. The
        // API's `platform_id` is a *scope* - "this source, but only for entries
        // on that machine" - and passing one as the other wrote a machine-
        // specific exception every time somebody pressed the branch's own
        // button. The row it was meant to write was never touched, so the button
        // appeared to do nothing.
        //
        // Zero, which is the branch as a whole, is the default the API already
        // takes when this is absent.
    ]);
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not change that.');
    }
    // `node`, which is what the tree reads - `selected` is a key nothing looks
    // at, so every press came back to a page with no branch chosen and the panel
    // somebody was working in shut.
    //
    // The platform too: without it the page falls back to the first machine, and
    // a branch under a different one is not in the tree it draws.
    redirect('/categories', [
        'platform_id' => (int) ($_POST['platform_id'] ?? 0),
        'node'        => $id,
    ]);
}

function categories_image_upload(int $id): void
{
    require_login();
    csrf_verify();

    $platformId = (int) ($_POST['platform_id'] ?? 0);
    $back = ['platform_id' => (string) $platformId, 'node' => (string) $id];

    // Picking one of the pictures that ship with the engine, rather than
    // uploading one. The same endpoint takes both, so this is one extra field
    // rather than a second route.
    $stock = trim((string) ($_POST['stock'] ?? ''));
    if ($stock !== '') {
        $client = CoreEngineClient::forSession();
        [$body, $status] = $client->post('/categories/' . $id . '/image', ['stock' => $stock]);
        if ($status !== 200) {
            flash('error', $body['error']['message'] ?? 'Could not set that picture.');
        } else {
            flash('ok', 'Picture set for this branch.');
        }
        redirect('/categories', $back);
    }

    if (!isset($_FILES['image']) || (int) ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        flash('error', 'Choose a picture to upload, or pick one of the standard ones.');
        redirect('/categories', $back);
    }
    if ((int) $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'The picture did not arrive correctly. Try again.');
        redirect('/categories', $back);
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->upload('/categories/' . $id . '/image', 'image', $_FILES['image']['tmp_name'], $_FILES['image']['name']);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that picture.'));
    } else {
        flash('ok', 'Picture set for this branch.');
    }
    redirect('/categories', $back);
}

function categories_image_remove(int $id): void
{
    require_login();
    csrf_verify();

    $platformId = (int) ($_POST['platform_id'] ?? 0);
    $back = ['platform_id' => (string) $platformId, 'node' => (string) $id];

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/categories/' . $id . '/image');

    if ($status !== 200 && $status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not remove that.');
    } else {
        flash('ok', "This branch's own picture removed.");
    }
    redirect('/categories', $back);
}
