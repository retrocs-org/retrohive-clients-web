<?php
declare(strict_types=1);

const COLLECTION_CLEANUP_VIEWS = [
    'duplicate_barcode' => ['Duplicate barcodes', ['duplicate_barcode' => '1']],
    'missing_photos' => ['Missing photos', ['photos' => 'none']],
    'missing_parts' => ['Incomplete sets', ['missing_parts' => '1']],
    'ungraded' => ['Ungraded items', ['condition' => 'unknown']],
];

function items_library_health(): void
{
    $library = collection_library();
    [$body, $status] = CoreEngineClient::forSession()->get('/libraries/' . (int) $library['id'] . '/health');
    if ($status !== 200 || !is_array($body['data']['counts'] ?? null)) {
        flash('error', 'Library health is unavailable for this library.');
        redirect('/items', ['library' => $library['slug']]);
    }
    render('items/health', [
        'pageTitle' => 'Library health', 'library' => $library, 'counts' => $body['data']['counts'],
        'history' => $body['data']['history'] ?? [],
    ]);
}

function items_copy_link_context(int $id): array
{
    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/items/' . $id);
    $item = $body['data'] ?? [];
    if ($status !== 200 || empty($item['can_edit']) || trim((string) ($item['barcode'] ?? '')) === '') {
        not_found('This entry is unavailable for linking copies.');
    }
    return [$client, $item];
}

function items_link_copies_review(int $id): void
{
    [$client, $item] = items_copy_link_context($id);
    $page = max(1, (int) ($_GET['page'] ?? 1));
    [$body, $status] = $client->get('/items', [
        'library' => $item['library']['slug'], 'platform' => $item['platform']['slug'],
        'barcode' => $item['barcode'], 'status' => 'all', 'per_page' => 24, 'page' => $page,
    ]);
    if ($status !== 200) {
        flash('error', 'Could not look up other copies.');
        redirect('/items', ['duplicate_barcode' => '1', 'library' => $item['library']['slug']]);
    }
    $candidates = array_filter($body['data'] ?? [], static fn(array $candidate): bool =>
        (int) $candidate['id'] !== $id && !empty($candidate['can_edit']));
    render('items/link_copies', [
        'pageTitle' => 'Link separate copies', 'item' => $item, 'candidates' => $candidates,
        'page' => $page, 'pages' => (int) ($body['meta']['pages'] ?? 1),
    ]);
}

function items_link_copies_apply(int $id): never
{
    csrf_verify();
    [$client, $item] = items_copy_link_context($id);
    $selected = is_array($_POST['item_ids'] ?? null) ? $_POST['item_ids'] : [];
    $ids = array_values(array_unique(array_map('intval', array_filter($selected, static fn($value): bool =>
        is_string($value) && ctype_digit($value) && (int) $value > 0))));
    if ($ids === [] || count($ids) > 24) {
        flash('error', 'Choose between 1 and 24 other copies.');
        redirect('/items/' . $id . '/copy-links');
    }
    [$body, $status] = $client->post('/items/' . $id . '/copy-links', ['item_ids' => $ids]);
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not link the copies.');
        redirect('/items/' . $id . '/copy-links');
    }
    flash('ok', count($body['data']['item_ids']) . ' separate copies now share a catalogue title.');
    redirect('/items', ['duplicate_barcode' => '1', 'library' => $item['library']['slug']]);
}

function titles_compare_copies(int $id): void
{
    $page = max(1, (int) ($_GET['page'] ?? 1));
    [$body, $status] = CoreEngineClient::forSession()->get('/titles/' . $id . '/copies', ['page' => $page]);
    if ($status !== 200 || !is_array($body['data'] ?? null)) {
        not_found('This catalogue title is unavailable for comparison.');
    }
    render('titles/compare_copies', ['pageTitle' => 'Compare copies', 'comparison' => $body['data']]);
}

function items_unlink_copy_review(int $id): void
{
    [$body, $status] = CoreEngineClient::forSession()->get('/items/' . $id);
    $item = $body['data'] ?? [];
    if ($status !== 200 || empty($item['can_edit']) || empty($item['title_ref']['id'])) {
        not_found('No editable title link is available for this copy.');
    }
    render('items/unlink_copy', ['pageTitle' => 'Unlink copy', 'item' => $item]);
}

function items_unlink_copy_apply(int $id): never
{
    csrf_verify();
    $title = filter_var($_POST['title_id'] ?? null, FILTER_VALIDATE_INT);
    if ($title === false || $title <= 0) {
        flash('error', 'Open the copy and review its current title link first.');
        redirect('/items/' . $id);
    }
    [$body, $status] = CoreEngineClient::forSession()->post('/items/' . $id . '/copy-unlink', ['title_id' => $title]);
    flash($status === 200 ? 'ok' : 'error', $status === 200 ? 'Copy unlinked from its catalogue title.'
        : ($body['error']['message'] ?? 'Could not unlink this copy.'));
    redirect('/items/' . $id);
}

function items_cleanup_next(): never
{
    $library = collection_library();
    $view = $_GET['view'] ?? null;
    $after = max(0, (int) ($_GET['after'] ?? 0));
    $back = ['library' => $library['slug']];
    if (!is_string($view) || !isset(COLLECTION_CLEANUP_VIEWS[$view])) {
        redirect('/items/health', $back);
    }
    [$body, $status] = CoreEngineClient::forSession()->get('/libraries/' . (int) $library['id'] . '/cleanup-next', [
        'view' => $view, 'after' => $after,
    ]);
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not open the next cleanup entry.');
        redirect('/items/health', $back);
    }
    $id = (int) ($body['data']['item_id'] ?? 0);
    if ($id === 0) {
        unset($_SESSION['cleanup_review']);
        flash('ok', $after > 0 ? 'You reached the end of this cleanup view.' : 'No entries match this cleanup view.');
        redirect('/items/health', $back);
    }
    $_SESSION['cleanup_review'] = [
        'id' => $id, 'library_id' => (int) $library['id'], 'view' => $view, 'user_id' => (int) current_user()['id'],
    ];
    redirect('/items/' . $id);
}

function items_cleanup_context(array $item): ?array
{
    $review = $_SESSION['cleanup_review'] ?? null;
    if ($review === null || $review['id'] !== (int) $item['id']
        || $review['library_id'] !== (int) ($item['library']['id'] ?? 0)
        || $review['user_id'] !== (int) current_user()['id']
        || !isset(COLLECTION_CLEANUP_VIEWS[$review['view']])) {
        return null;
    }
    return ['view' => $review['view'], 'label' => COLLECTION_CLEANUP_VIEWS[$review['view']][0]];
}
