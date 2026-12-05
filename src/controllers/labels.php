<?php
declare(strict_types=1);

function catalogue_label_key(CoreEngineClient $client): string
{
    [$meta] = $client->get('/meta');
    $root = $meta['data']['catalogue_label_root'] ?? config('core_engine_url');
    $parts = parse_url((string) $root);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host = strtolower($parts['host'] ?? '');
    $port = $parts['port'] ?? null;
    $path = rtrim($parts['path'] ?? '', '/');
    if (!str_ends_with($path, '/api/v1')) {
        $path .= '/api/v1';
    }
    $usePort = $port !== null && !(($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80));
    return substr(hash('sha256', $scheme . '://' . $host . ($usePort ? ':' . $port : '') . $path), 0, 24);
}

function catalogue_label_decode(string $code, CoreEngineClient $client): ?array
{
    if (!preg_match('/\ARH1:([a-f0-9]{24}):(i|l):([1-9][0-9]{0,9})(?::([1-9][0-9]{0,9}))?\z/', trim($code), $matches)
        || ($matches[2] === 'l') !== isset($matches[4])
        || !hash_equals(catalogue_label_key($client), $matches[1])) {
        return null;
    }
    return $matches[2] === 'i'
        ? ['kind' => 'item', 'id' => (int) $matches[3]]
        : ['kind' => 'location', 'library' => (int) $matches[3], 'id' => (int) $matches[4]];
}

function catalogue_labels(?int $itemId = null): void
{
    $client = CoreEngineClient::forSession();
    $key = catalogue_label_key($client);
    $library = working_library();
    $locationId = (int) ($_GET['location'] ?? 0);
    $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $labels = [];
    if ($itemId !== null) {
        [$body, $status] = $client->get('/items/' . $itemId);
        if ($status !== 200) {
            not_found('No readable item with that id.');
        }
        $items = [$body['data']];
        $back = '/items/' . $itemId;
    } else {
        if ($library === null) {
            not_found('Choose a library first.');
        }
        $libraryId = (int) $library['id'];
        [$places, $status] = $client->get('/locations', ['library_id' => $libraryId]);
        if ($status !== 200) {
            not_found('No readable locations for this library.');
        }
        foreach ($places['data'] as $location) {
            $id = (int) $location['id'];
            $name = $location['label'] ?? $location['name'];
            if (($locationId > 0 && $id !== $locationId)
                || ($search !== '' && mb_stripos($name, $search) === false)) {
                continue;
            }
            $labels[] = ['title' => $name, 'detail' => 'Shelf #' . $id,
                         'code' => "RH1:$key:l:$libraryId:$id",
                         'web' => url('/locations/inventory', ['library' => $libraryId, 'label' => "RH1:$key:l:$libraryId:$id"])];
        }
        if ($locationId > 0 && $labels === []) {
            not_found('No readable location with that id in this library.');
        }
        $items = [];
        if ($locationId === 0 && $search !== '') {
            [$found, $status] = $client->get('/items', [
                'library_id' => $libraryId, 'q' => $search, 'status' => 'all', 'per_page' => 40,
            ]);
            $items = $status === 200 ? $found['data'] : [];
        }
        $back = '/locations';
    }
    foreach ($items as $item) {
        $id = (int) $item['id'];
        $labels[] = ['title' => $item['title'], 'detail' => 'Copy #' . $id, 'code' => "RH1:$key:i:$id"];
    }

    $single = $itemId !== null || $locationId > 0;
    require APP_ROOT . '/templates/labels.php';
}
