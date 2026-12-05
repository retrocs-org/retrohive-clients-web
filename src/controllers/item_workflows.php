<?php
declare(strict_types=1);

const ITEM_FILTERS = ['q', 'platform', 'kind', 'category', 'genre', 'min_rating', 'condition',
                      'photos', 'status', 'sort', 'tag', 'domain', 'view', 'missing_parts', 'duplicate_barcode'];
const BULK_CONDITIONS = ['unknown' => 'Not graded', 'mint' => 'Mint', 'near_mint' => 'Near mint',
                         'very_good' => 'Very good', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'];

function collection_library(): array
{
    $library = working_library();
    if ($library === null) {
        redirect('/login');
    }
    return $library;
}

function item_filter_values(array $input): array
{
    return array_filter(array_intersect_key($input, array_flip(ITEM_FILTERS)),
        static fn($value): bool => is_string($value) && trim($value) !== '');
}

function saved_item_filters(int $libraryId, array $prefs): array
{
    $prefix = 'shelf:' . $libraryId . ':';
    $filters = [];
    foreach ($prefs as $key => $value) {
        if (!str_starts_with($key, $prefix)) {
            continue;
        }
        $filter = json_decode($value, true);
        if (is_string($filter['name'] ?? null) && is_array($filter['query'] ?? null)) {
            $filters[$key] = $filter;
        }
    }
    uasort($filters, static fn(array $a, array $b): int =>
        ((int) !empty($b['pinned']) <=> (int) !empty($a['pinned'])) ?: strcasecmp($a['name'], $b['name']));
    return $filters;
}

function item_filter_save(): never
{
    csrf_verify();
    $library = collection_library();
    $back = item_filter_values($_POST) + ['library' => $library['slug']];
    $saved = saved_item_filters((int) $library['id'], user_prefs_all());
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $existing = $_POST['filter'] ?? null;
    if ($existing !== null && (!is_string($existing) || !isset($saved[$existing]))) {
        flash('error', 'That filter is no longer available.');
        redirect('/items', $back);
    }
    $key = $existing ?? ('shelf:' . (int) $library['id'] . ':' . bin2hex(random_bytes(10)));
    $filter = $saved[$key] ?? ['query' => item_filter_values($_POST), 'pinned' => false];
    if (isset($_POST['toggle_pin'])) {
        $filter['pinned'] = empty($filter['pinned']);
    } else {
        $filter['name'] = $name;
    }
    $value = json_encode($filter, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (($filter['name'] ?? '') === '' || mb_strlen($filter['name']) > 60 || mb_strlen($value) > 500) {
        flash('error', 'Use a name of 1–60 characters and shorten any long filter values.');
    } elseif (!isset($saved[$key]) && count($saved) >= 20) {
        flash('error', 'Remove a saved filter before adding another. Each library can hold 20.');
    } else {
        item_filter_write($key, $value);
    }
    redirect('/items', $back);
}

function item_filter_delete(): never
{
    csrf_verify();
    $library = collection_library();
    $key = $_POST['filter'] ?? null;
    if (is_string($key) && isset(saved_item_filters((int) $library['id'], user_prefs_all())[$key])) {
        item_filter_write($key, '');
    }
    redirect('/items', item_filter_values($_POST) + ['library' => $library['slug']]);
}

function item_filter_write(string $key, string $value): void
{
    [$body, $status] = CoreEngineClient::forSession()->patch('/prefs', [$key => $value]);
    if ($status !== 200 || !is_array($body['data'] ?? null)
        || ($body['data'][$key] ?? '') !== $value) {
        flash('error', 'Could not change saved filters.');
        return;
    }
    $_SESSION['prefs'] = array_map('strval', $body['data']);
    flash('ok', $value === '' ? 'Saved filter removed.' : 'Filter saved.');
}

function items_bulk_review(): void
{
    csrf_verify();
    $library = collection_library();
    $requested = is_array($_POST['item_ids'] ?? null) ? $_POST['item_ids'] : [];
    $ids = array_unique(array_filter($requested, static fn($id): bool => is_string($id) && ctype_digit($id) && (int) $id > 0));
    $back = item_filter_values($_POST) + ['library' => $library['slug']];
    if ($ids === [] || count($ids) > 24) {
        flash('error', 'Select between 1 and 24 editable entries from this page.');
        redirect('/items', $back);
    }
    $client = CoreEngineClient::forSession();
    $rows = [];
    foreach ($ids as $id) {
        [$result, $status] = $client->get('/items/' . (int) $id);
        $row = $result['data'] ?? [];
        if ($status !== 200 || !items_bulk_allowed($row, $library)) {
            flash('error', 'One or more selected entries are unavailable or read-only in this library.');
            redirect('/items', $back);
        }
        $rows[(int) $id] = $row['title'];
    }
    [$locations] = $client->get('/locations', ['library_id' => $library['id']]);
    $locations = array_column(location_breadcrumbs($locations['data'] ?? []), 'breadcrumb', 'id');
    $plan = ['token' => bin2hex(random_bytes(16)), 'library' => (int) $library['id'],
             'rows' => $rows, 'locations' => $locations, 'back' => $back, 'user' => (int) current_user()['id']];
    $_SESSION['bulk_edit'] = $plan;
    render('items/bulk', ['pageTitle' => 'Bulk edit', 'plan' => $plan]);
}

function items_bulk_allowed(array $row, array $library): bool
{
    return !empty($row['can_edit']) && (int) ($row['library']['id'] ?? 0) === (int) $library['id'];
}

function items_bulk_apply(): void
{
    csrf_verify();
    $library = collection_library();
    $plan = $_SESSION['bulk_edit'] ?? null;
    $token = $_POST['token'] ?? null;
    if ($plan === null || !is_string($token) || !hash_equals($plan['token'], $token)
        || $plan['library'] !== (int) $library['id'] || $plan['user'] !== (int) current_user()['id']) {
        flash('error', 'This selection has expired or belongs to another library.');
        redirect('/items');
    }
    $changes = [];
    $location = $_POST['location'] ?? '';
    if ($location === 'none') {
        $changes['location_id'] = null;
    } elseif (is_string($location) && ctype_digit($location) && isset($plan['locations'][(int) $location])) {
        $changes['location_id'] = (int) $location;
    }
    $condition = $_POST['condition'] ?? '';
    if (is_string($condition) && isset(BULK_CONDITIONS[$condition])) {
        $changes['condition'] = $condition;
    }
    $tags = is_string($_POST['tags'] ?? null) ? trim($_POST['tags']) : '';
    $newTags = array_values(array_filter(array_map('trim', explode(',', $tags)),
        static fn(string $tag): bool => $tag !== ''));
    if (mb_strlen($tags) > 240 || ($changes === [] && $newTags === [])) {
        flash('error', 'Choose at least one change.');
        render('items/bulk', ['pageTitle' => 'Bulk edit', 'plan' => $plan]);
        return;
    }

    unset($_SESSION['bulk_edit']);
    $client = CoreEngineClient::forSession();
    $results = [];
    $interrupted = false;
    foreach ($plan['rows'] as $id => $title) {
        if ($interrupted) {
            $results[$id] = 'Not attempted because Core Engine stopped responding.';
            continue;
        }
        try {
            [$result, $status] = $client->get('/items/' . $id);
            $row = $result['data'] ?? [];
            if ($status !== 200 || !items_bulk_allowed($row, $library)) {
                $results[$id] = 'Skipped because this entry is unavailable or read-only.';
                continue;
            }
            $payload = $changes;
            if ($newTags !== []) {
                $payload['tags'] = array_values(array_unique(array_merge($row['tags'] ?? [], $newTags)));
            }
            [$result, $status] = $client->patch('/items/' . $id, $payload);
            $results[$id] = $status === 200 ? 'Updated' : ($result['error']['message'] ?? 'Update refused.');
        } catch (CoreEngineUnavailable | CoreEngineUnreachable) {
            $results[$id] = 'Update could not be confirmed. Check this entry before retrying.';
            $interrupted = true;
        }
    }
    render('items/bulk', ['pageTitle' => 'Bulk edit results', 'plan' => $plan, 'results' => $results]);
}

function quick_add_draft(array $library): array
{
    $draft = $_SESSION['quick_add_draft'] ?? [];
    return ($draft['library'] ?? null) === (int) $library['id']
        && ($draft['user'] ?? null) === (int) current_user()['id'] ? $draft : [];
}

function quick_add_remote_drafts(CoreEngineClient $client, array $library): ?array
{
    [$body, $status] = $client->get('/item-drafts', ['library_id' => $library['id']]);
    return $status === 404 ? null : ($status === 200 ? ($body['data'] ?? []) : []);
}

function quick_add_thumbnail(int $id): never
{
    [$body, $status] = CoreEngineClient::forSession()->get('/item-drafts/' . $id . '/thumbnail');
    $image = $status === 200 ? base64_decode($body['data']['jpeg'] ?? '', true) : false;
    if ($image === false || $image === '') {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/jpeg');
    header('Cache-Control: private, no-store');
    echo $image;
    exit;
}

function quick_add_photo_fields(array $photo): ?array
{
    if (($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $photo['size'] > 2 * 1024 * 1024
        || !is_string($contents = file_get_contents($photo['tmp_name']))) {
        return null;
    }
    return ['photo_name' => $photo['name'], 'photo' => base64_encode($contents)];
}

function quick_add_capture_json(): never
{
    csrf_verify();
    $library = collection_library();
    $key = $_POST['capture_key'] ?? null;
    $photo = quick_add_photo_fields($_FILES['photo'] ?? []);
    if ((ACCESS_RANK[$library['access'] ?? 'none'] ?? 0) < ACCESS_RANK['contributor']) {
        $status = 403;
        $result = ['message' => 'This library is read-only.'];
    } elseif ((string) $library['id'] !== ($_POST['capture_library'] ?? null)
        || (string) current_user()['id'] !== ($_POST['capture_user'] ?? null)) {
        $status = 403;
        $result = ['message' => 'Reopen the original account and library before retrying.'];
    } elseif ($photo === null || !is_string($key) || !preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $key)) {
        $status = 422;
        $result = ['message' => 'Choose a photo no larger than 2 MB.'];
    } else {
        $client = CoreEngineClient::forSession();
        [$metadata] = $client->get('/meta');
        if (empty($metadata['data']['idempotent_draft_capture'])) {
            $status = 409;
            $result = ['message' => 'Safe capture retries require an updated Core Engine.'];
        } else {
            [$body, $status] = $client->post('/item-drafts', ['library_id' => (int) $library['id']] + $photo, $key);
            $result = $status === 201
                ? ['draft_id' => (int) $body['data']['id'], 'draft_url' => url('/items/quick-add', [
                    'library' => $library['slug'], 'draft' => (int) $body['data']['id'],
                ])]
                : ['message' => $body['error']['message'] ?? 'Could not save this photo.'];
        }
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}

function quick_add_store_remote(CoreEngineClient $client, array $library, int $id, string $action, array $fields,
                                array $photo, bool $removePhoto): never
{
    $query = ['library' => $library['slug']];
    if ($action === 'capture') {
        $query['capture'] = '1';
    }
    if ($id > 0) {
        $query['draft'] = $id;
    }
    if ($action === 'discard') {
        [, $status] = $client->delete('/item-drafts/' . $id);
        flash($status === 204 ? 'ok' : 'error', $status === 204 ? 'Draft discarded.' : 'Could not discard this draft.');
        redirect('/items/quick-add', ['library' => $library['slug']]);
    }
    $payload = $fields + ['library_id' => (int) $library['id'], 'id' => $id, 'remove_photo' => $removePhoto];
    if ($id > 0) {
        $payload['revision'] = is_string($_POST['revision'] ?? null) ? $_POST['revision'] : '';
    }
    if (($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $photoFields = quick_add_photo_fields($photo);
        if ($photoFields === null) {
            flash('error', 'Draft photos must be no larger than 2 MB.');
            redirect('/items/quick-add', $query);
        }
        $payload += $photoFields;
    }
    [$body, $status] = $client->post('/item-drafts', $payload);
    if (!in_array($status, [200, 201], true)) {
        flash('error', $body['error']['message'] ?? 'Could not save this draft.');
        redirect('/items/quick-add', $query);
    }
    $draftId = (int) $body['data']['id'];
    if ($id === 0 && $action !== 'capture' && quick_add_draft($library) !== []) {
        unset($_SESSION['quick_add_draft']);
    }
    if ($action === 'capture') {
        flash('ok', 'Photo saved to the capture queue.');
        redirect('/items/quick-add', $query);
    }
    $query['draft'] = $draftId;
    if ($action === 'draft') {
        flash('ok', 'Draft saved to your account.');
        redirect('/items/quick-add', $query);
    }
    [$body, $status] = $client->post('/item-drafts/' . $draftId . '/publish', ['revision' => $body['data']['revision']]);
    if ($status !== 201) {
        flash('error', $body['error']['message'] ?? 'Could not publish this draft.');
        redirect('/items/quick-add', $query);
    }
    $photoError = $body['data']['photo_error'] ?? null;
    flash($photoError === null ? 'ok' : 'error', $photoError === null ? 'Entry added.' : 'Entry added. ' . $photoError);
    redirect('/items/' . (int) $body['data']['id']);
}

function quick_add_missing_fields(array $fields): array
{
    $missing = [];
    if (trim((string) ($fields['title'] ?? '')) === '') {
        $missing[] = 'title';
    }
    foreach (['platform', 'category'] as $name) {
        if (empty($fields[$name . '_id'])) {
            $missing[] = $name;
        }
    }
    return $missing;
}

function items_quick_add(): void
{
    $library = collection_library();
    if ((ACCESS_RANK[$library['access'] ?? 'none'] ?? 0) < ACCESS_RANK['contributor']) {
        flash('error', 'This library is read-only.');
        redirect('/items');
    }
    $client = CoreEngineClient::forSession();
    $drafts = quick_add_remote_drafts($client, $library);
    if (($_GET['capture'] ?? '') === '1' && $drafts !== null) {
        render('items/capture_queue', ['pageTitle' => 'Capture queue', 'library' => $library, 'drafts' => $drafts]);
        return;
    }
    $scope = ['library_id' => (int) $library['id']];
    [$platforms] = $client->get('/platforms', $scope);
    [$categories] = $client->get('/categories', $scope);
    [$locations] = $client->get('/locations', $scope);
    $activeId = (int) ($_POST['draft_id'] ?? $_GET['draft'] ?? 0);
    $selected = array_column($drafts ?? [], null, 'id')[$activeId] ?? null;
    $draft = $selected === null ? quick_add_draft($library) : $selected['fields'] + [
        'id' => $activeId,
        'revision' => $selected['revision'],
        'photo' => $selected['photo_name'] === null ? null : ['name' => $selected['photo_name']],
    ];
    $requestedLocation = filter_var($_GET['location_id'] ?? null, FILTER_VALIDATE_INT);
    $locationRows = location_breadcrumbs($locations['data'] ?? []);
    $presetLocation = $activeId === 0 && $requestedLocation > 0
        && in_array($requestedLocation, array_column($locationRows, 'id'), true) ? $requestedLocation : null;
    render('items/quick_add', [
        'pageTitle' => 'Quick add', 'library' => $library, 'draft' => $draft, 'drafts' => $drafts,
        'platforms' => $platforms['data'] ?? [],
        'categories' => categories_depth_first($categories['data'] ?? []),
        'locations' => $locationRows, 'presetLocation' => $presetLocation,
    ]);
}

function items_quick_store(): void
{
    csrf_verify();
    $library = collection_library();
    if ((ACCESS_RANK[$library['access'] ?? 'none'] ?? 0) < ACCESS_RANK['contributor']) {
        redirect('/items');
    }
    $back = ['library' => $library['slug']];
    $action = $_POST['action'] ?? 'publish';
    $draft = quick_add_draft($library);

    $title = is_string($_POST['title'] ?? null) ? mb_substr(trim($_POST['title']), 0, 220) : '';
    $platform = filter_var($_POST['platform_id'] ?? null, FILTER_VALIDATE_INT);
    $category = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
    $location = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
    $photo = $_FILES['photo'] ?? [];
    $photoError = $photo['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!in_array($photoError, [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
        flash('error', 'The photo could not be uploaded.');
        items_quick_add();
        return;
    }
    $client = CoreEngineClient::forSession();
    if ($action === 'capture') {
        if ($photoError !== UPLOAD_ERR_OK || quick_add_remote_drafts($client, $library) === null) {
            flash('error', 'Choose a photo and try again. The capture queue requires cross-device drafts.');
            redirect('/items/quick-add', $back + ['capture' => '1']);
        }
        quick_add_store_remote($client, $library, 0, 'capture', [], $photo, false);
    }
    $draftId = filter_var($_POST['draft_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $fields = [
        'title' => $title, 'platform_id' => $platform ?: null, 'category_id' => $category ?: null,
        'location_id' => $location ?: null,
    ];
    if ($draftId > 0 || ($action === 'draft' && quick_add_remote_drafts($client, $library) !== null)) {
        if ($action === 'draft' && $draftId === 0 && $photoError === UPLOAD_ERR_NO_FILE
            && empty($_POST['remove_photo']) && isset($draft['photo'])) {
            $fields += ['photo' => base64_encode($draft['photo']['contents']), 'photo_name' => $draft['photo']['name']];
        }
        quick_add_store_remote($client, $library, $draftId, $action, $fields, $photo, !empty($_POST['remove_photo']));
    }
    if ($action === 'discard') {
        if ($draft !== []) {
            unset($_SESSION['quick_add_draft']);
        }
        flash('ok', 'Draft discarded.');
        redirect('/items/quick-add', $back);
    }
    $savedPhoto = empty($_POST['remove_photo']) ? ($draft['photo'] ?? null) : null;
    if ($action === 'draft') {
        if ($photoError === UPLOAD_ERR_OK) {
            if ($photo['size'] > 2 * 1024 * 1024 || !is_string($contents = file_get_contents($photo['tmp_name']))) {
                flash('error', 'Draft photos must be no larger than 2 MB.');
                items_quick_add();
                return;
            }
            $savedPhoto = ['name' => $photo['name'], 'contents' => $contents];
        }
        $_SESSION['quick_add_draft'] = [
            'user' => (int) current_user()['id'], 'library' => (int) $library['id'],
            'title' => $title, 'platform_id' => $platform, 'category_id' => $category,
            'location_id' => $location, 'photo' => $savedPhoto,
        ];
        flash('ok', 'Draft saved in this session.');
        redirect('/items/quick-add', $back);
    }
    if ($title === '' || $platform <= 0 || $category <= 0) {
        flash('error', 'Enter a title, platform, and category.');
        items_quick_add();
        return;
    }

    [$body, $status] = $client->post('/items', [
        'library_id' => (int) $library['id'], 'title' => $title,
        'platform_id' => $platform, 'category_id' => $category,
        'location_id' => $location > 0 ? $location : null, 'status' => 'owned',
    ]);
    if ($status !== 201) {
        flash('error', $body['error']['message'] ?? 'Could not save this entry.');
        items_quick_add();
        return;
    }
    $id = (int) $body['data']['id'];
    if ($draft !== []) {
        unset($_SESSION['quick_add_draft']);
    }
    if ($photoError === UPLOAD_ERR_OK || $savedPhoto !== null) {
        $stream = null;
        $status = 0;
        $body = [];
        try {
            if ($photoError === UPLOAD_ERR_OK) {
                $path = $photo['tmp_name'];
                $name = $photo['name'];
            } else {
                $stream = tmpfile();
                if ($stream === false || fwrite($stream, $savedPhoto['contents']) !== strlen($savedPhoto['contents'])) {
                    throw new CoreEngineUnreachable('Could not stage the draft photo.');
                }
                $path = stream_get_meta_data($stream)['uri'];
                $name = $savedPhoto['name'];
            }
            [$body, $status] = $client->upload(
                '/items/' . $id . '/images?kind=other&provenance=personal', 'file', $path, $name
            );
        } catch (CoreEngineUnavailable | CoreEngineUnreachable) {
            // The entry already exists even when the photo request fails.
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
        if ($status !== 201) {
            flash('error', 'Entry saved. Check its photos before uploading again. '
                . ($body['error']['message'] ?? 'The photo upload could not be confirmed.'));
            redirect('/items/' . $id . '/edit');
        }
    }
    flash('ok', 'Entry saved. You can fill in the remaining details any time.');
    redirect('/items/' . $id);
}
