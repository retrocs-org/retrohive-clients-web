<?php
declare(strict_types=1);

function import_index(): void
{
    render('import', ['pageTitle' => 'Import CSV', 'batch' => null]);
}

function import_run(): void
{
    csrf_verify();
    $lib = working_library();
    if ($lib === null) {
        redirect('/login');
    }

    $file = $_FILES['csv'] ?? [];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        flash('error', 'Choose a CSV file no larger than 2 MB.');
        redirect('/import');
    }

    $stream = fopen($file['tmp_name'], 'rb');
    if ($stream === false) {
        flash('error', 'The uploaded CSV could not be read.');
        redirect('/import');
    }
    $header = fgetcsv($stream, escape: "\\");
    $rows = [];
    while (count($rows) <= 5000 && ($row = fgetcsv($stream, escape: "\\")) !== false) {
        $rows[count($rows) + 2] = $row;
    }
    fclose($stream);

    if (!$header || $rows === [] || count($rows) > 5000) {
        flash('error', 'Choose a CSV with a header and 1 to 5,000 records.');
        redirect('/import');
    }
    $columns = [];
    foreach ($header as $index => $label) {
        $columns[strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $label)))] = $index;
    }
    if (!isset($columns['title'])) {
        flash('error', 'The CSV needs a Title column.');
        redirect('/import');
    }

    $batch = [
        'token' => bin2hex(random_bytes(16)),
        'library' => (int) $lib['id'],
        'user' => (int) current_user()['id'],
        'header' => $header,
        'columns' => $columns,
        'rows' => $rows,
        'titles' => ($_POST['create_titles'] ?? '') === '1',
        'excluded' => [],
        'stage' => 'review',
    ];
    import_review_batch($batch);
}

function import_review_batch(array $batch): void
{
    $report = import_send_batch($batch, false);
    if ($report === null) {
        redirect('/import');
    }
    $batch['report'] = $report;
    $batch['review'] = array_column($report['review'] ?? [], null, 'record');
    $batch['issues'] = import_review_issues($batch, $report);
    $_SESSION['import_batch'] = $batch;
    render('import', ['pageTitle' => 'Import CSV', 'batch' => $batch]);
}

function import_review_issues(array $batch, array $report): array
{
    $issues = [];
    $seen = [];
    $columns = $batch['columns'];
    foreach ($batch['rows'] as $line => $row) {
        if (isset($batch['excluded'][$line])) {
            continue;
        }
        $title = import_cell($row, $columns, 'title');
        if ($title === '') {
            continue;
        }
        $id = import_cell($row, $columns, 'id');
        $key = ctype_digit($id) && (int) $id > 0
            ? 'id:' . (int) $id
            : json_encode(array_map('mb_strtolower', [
                import_cell($row, $columns, 'library'),
                import_cell($row, $columns, 'platform'),
                $title,
            ]), JSON_INVALID_UTF8_SUBSTITUTE);
        if (isset($seen[$key])) {
            $issues[$line]['duplicates'][] = 'Possible duplicate of CSV record ' . $seen[$key] . '.';
        } else {
            $seen[$key] = $line;
        }
    }

    foreach (['errors', 'warnings'] as $type) {
        foreach ($report[$type] as $message) {
            if (preg_match('/^Row (\d+): (.*)$/s', $message, $match) && isset($batch['rows'][(int) $match[1]])) {
                $issues[(int) $match[1]][$type][] = $match[2];
            }
        }
    }
    ksort($issues);
    return $issues;
}

function import_cell(array $row, array $columns, string $key): string
{
    $value = trim((string) ($row[$columns[$key] ?? -1] ?? ''));
    return str_starts_with($value, "'") ? substr($value, 1) : $value;
}

function import_send_batch(array $batch, bool $commit): ?array
{
    $client = CoreEngineClient::forSession();
    $fullPreview = false;
    if (!$commit) {
        [$metadata] = $client->get('/meta');
        $fullPreview = !empty($metadata['data']['import_review']);
    }
    $stream = tmpfile();
    if ($stream === false) {
        throw new RuntimeException('Could not stage the import CSV.');
    }
    try {
        fputcsv($stream, $batch['header'], escape: "\\");
        foreach ($batch['rows'] as $line => $row) {
            if (isset($batch['excluded'][$line])) {
                $row = [null]; // Keep record numbers aligned with Core Engine's report.
            } elseif (!$commit && !$fullPreview) {
                // Older engines resolve these names by creating companies even in a dry run.
                foreach (['developer', 'publisher'] as $field) {
                    $index = $batch['columns'][$field] ?? -1;
                    if (isset($row[$index])) {
                        $row[$index] = '';
                    }
                }
            }
            fputcsv($stream, $row, escape: "\\");
        }
        fflush($stream);
        $path = '/import?' . http_build_query([
            'library_id' => $batch['library'],
            'commit' => $commit ? '1' : '0',
            'review' => $commit ? '0' : '1',
            'create_titles' => ($commit || $fullPreview) && $batch['titles'] ? '1' : '0',
        ]);
        $revisions = array_column($batch['review'] ?? [], 'revision', 'record');
        $fields = $commit && $revisions !== [] ? ['review_revisions' => json_encode($revisions, JSON_THROW_ON_ERROR)] : [];
        [$body, $status] = $client->upload(
            $path, 'csv', stream_get_meta_data($stream)['uri'], 'collection.csv', $fields
        );
    } finally {
        fclose($stream);
    }
    if ($status !== 200 || !is_array($body['data'] ?? null)) {
        flash('error', $body['error']['message'] ?? 'Import failed.');
        return null;
    }
    return $body['data'];
}

function import_batch(): array
{
    $batch = $_SESSION['import_batch'] ?? null;
    $token = $_POST['token'] ?? null;
    $lib = working_library();
    if (!is_string($token) || $batch === null || !hash_equals($batch['token'], $token)
        || (int) ($lib['id'] ?? 0) !== $batch['library'] || (int) current_user()['id'] !== $batch['user']) {
        flash('error', 'This preview has expired or belongs to another library. Upload the CSV again.');
        redirect('/import');
    }
    return $batch;
}

function import_decide(): void
{
    csrf_verify();
    $batch = import_batch();
    if ($batch['stage'] !== 'review') {
        redirect('/import');
    }
    if (($_POST['review_complete'] ?? '') !== '1') {
        flash('error', 'Too many selected records. Split the CSV into smaller batches and try again.');
        redirect('/import');
    }
    $skip = is_array($_POST['skip'] ?? null) ? $_POST['skip'] : [];
    foreach ($skip as $line) {
        if (is_string($line) && ctype_digit($line) && isset($batch['issues'][(int) $line])) {
            $batch['excluded'][(int) $line] = true;
        }
    }
    $matches = is_array($_POST['match'] ?? null) ? $_POST['match'] : [];
    foreach ($matches as $line => $match) {
        if (isset($batch['excluded'][$line]) || !is_string($match) || !ctype_digit($match)
            || !in_array((int) $match, array_column($batch['review'][$line]['matches'] ?? [], 'id'), true)) {
            continue;
        }
        if (!isset($batch['columns']['id'])) {
            $batch['columns']['id'] = count($batch['header']);
            $batch['header'][] = 'ID';
        }
        $index = $batch['columns']['id'];
        $row = $batch['rows'][$line];
        if (count($row) <= $index) {
            $row = array_pad($row, $index + 1, '');
        }
        $row[$index] = $match;
        $batch['rows'][$line] = $row;
    }
    $batch['stage'] = 'confirm';
    $batch['token'] = bin2hex(random_bytes(16));
    import_review_batch($batch);
}

function import_apply(): void
{
    csrf_verify();
    $batch = import_batch();
    if ($batch['stage'] !== 'confirm' || $batch['report']['errors'] !== [] || $batch['report']['row_count'] <= 0) {
        redirect('/import');
    }
    $required = $batch['report']['stale_records'] ?? [];
    $acknowledged = is_array($_POST['acknowledge'] ?? null) ? $_POST['acknowledge'] : [];
    if (array_diff($required, array_filter($acknowledged, 'is_string')) !== []) {
        flash('error', 'Review and acknowledge every changed record before importing.');
        render('import', ['pageTitle' => 'Import CSV', 'batch' => $batch]);
        return;
    }
    unset($_SESSION['import_batch']);
    $report = import_send_batch($batch, true);
    if ($report === null) {
        redirect('/import');
    }
    if (!empty($report['stale_records'])) {
        $batch['report'] = $report;
        $batch['review'] = array_column($report['review'] ?? [], null, 'record');
        $batch['issues'] = import_review_issues($batch, $report);
        $batch['token'] = bin2hex(random_bytes(16));
        if ($report['errors'] !== []) {
            $batch['stage'] = 'review';
        }
        $_SESSION['import_batch'] = $batch;
        flash('error', 'The catalogue changed after preview. Review the refreshed records before importing.');
        render('import', ['pageTitle' => 'Import CSV', 'batch' => $batch]);
        return;
    }
    $batch['report'] = $report;
    $batch['stage'] = 'result';
    render('import', ['pageTitle' => 'Import CSV', 'batch' => $batch]);
}

function import_download(): never
{
    csrf_verify();
    $batch = import_batch();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="import-review.csv"');
    $stream = fopen('php://output', 'w');
    fputcsv($stream, ['Record', 'Title', 'Issue'], escape: '');
    $safe = fn(string $text): string => preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $text)
        ? "'" . $text : $text;
    foreach ($batch['issues'] as $line => $types) {
        $title = import_cell($batch['rows'][$line], $batch['columns'], 'title');
        foreach (array_merge(...array_values($types)) as $message) {
            fputcsv($stream, [$line, $safe($title), $safe($message)], escape: '');
        }
    }
    fclose($stream);
    exit;
}
