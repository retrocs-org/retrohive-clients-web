<?php
declare(strict_types=1);

function items_bulk_job_history(): void
{
    [$body, $status] = CoreEngineClient::forSession()->get('/item-bulk-jobs');
    if ($status !== 200) {
        flash('error', 'Bulk edit history is unavailable.');
        redirect('/items');
    }
    render('items/bulk_jobs', [
        'pageTitle' => 'Bulk edit history', 'jobs' => $body['data'] ?? [], 'worker' => $body['meta']['worker'] ?? null,
    ]);
}

function items_bulk_job_preview(): never
{
    csrf_verify();
    $library = collection_library();
    $filters = item_filter_values($_POST);
    [$body, $status] = CoreEngineClient::forSession()->post('/item-bulk-jobs', [
        'library_id' => (int) $library['id'], 'filters' => (object) $filters,
    ]);
    if ($status !== 201) {
        flash('error', $status === 404 ? 'Cross-page bulk editing needs an updated Core Engine.'
            : ($body['error']['message'] ?? 'Could not review matching entries.'));
        redirect('/items', $filters + ['library' => $library['slug']]);
    }
    redirect('/items/bulk/jobs/' . (int) $body['data']['id']);
}

function items_bulk_job(int $id): array
{
    [$body, $status] = CoreEngineClient::forSession()->get('/item-bulk-jobs/' . $id);
    if ($status !== 200) {
        not_found('This bulk edit is no longer available.');
    }
    return $body['data'];
}

function items_bulk_job_status(int $id): void
{
    $job = items_bulk_job($id);
    $locations = [];
    if ($job['state'] === 'review') {
        [$payload] = CoreEngineClient::forSession()->get('/locations', ['library_id' => $job['library_id']]);
        $locations = array_column(location_breadcrumbs($payload['data'] ?? []), 'breadcrumb', 'id');
    }
    render('items/bulk_job', ['pageTitle' => 'Bulk edit', 'job' => $job, 'locations' => $locations]);
}

function items_bulk_job_submit(int $id): never
{
    csrf_verify();
    $client = CoreEngineClient::forSession();
    if (($_POST['action'] ?? '') === 'discard') {
        [, $status] = $client->delete('/item-bulk-jobs/' . $id);
        flash($status === 204 ? 'ok' : 'error', $status === 204 ? 'Bulk review discarded.' : 'Could not discard this review.');
        redirect('/items');
    }
    $changes = [];
    $location = $_POST['location'] ?? '';
    if ($location === 'none') {
        $changes['location_id'] = null;
    } elseif (is_string($location) && ctype_digit($location)) {
        $changes['location_id'] = (int) $location;
    }
    foreach (['condition', 'tags'] as $name) {
        if (is_string($_POST[$name] ?? null) && trim($_POST[$name]) !== '') {
            $changes[$name] = trim($_POST[$name]);
        }
    }
    [$body, $status] = $client->post('/item-bulk-jobs/' . $id, $changes);
    if ($status !== 202) {
        flash('error', $body['error']['message'] ?? 'Could not queue these changes.');
    }
    redirect('/items/bulk/jobs/' . $id);
}

function items_bulk_job_download(int $id): never
{
    $job = items_bulk_job($id);
    if ($job['state'] !== 'complete') {
        redirect('/items/bulk/jobs/' . $id);
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bulk-edit-' . $id . '.csv"');
    header('Cache-Control: private, no-store');
    $stream = fopen('php://output', 'w');
    fputcsv($stream, ['Item ID', 'Title', 'Outcome'], escape: '');
    $safe = static fn(string $text): string => preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $text)
        ? "'" . $text : $text;
    foreach ($job['results'] as $itemId => $result) {
        fputcsv($stream, [$itemId, $safe($result['title']), $safe($result['outcome'])], escape: '');
    }
    fclose($stream);
    exit;
}
