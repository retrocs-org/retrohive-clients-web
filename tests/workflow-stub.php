<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
$data = [];
$meta = [];
$user = ['id' => 1, 'username' => 'tester', 'display_name' => 'Tester', 'role' => 'admin'];
$library = ['id' => 2, 'name' => 'Shelf', 'slug' => 'shelf', 'access' => 'owner'];
$platform = ['id' => 3, 'name' => 'SNES', 'slug' => 'snes'];
$item = ['id' => 4, 'title' => 'Existing game', 'library' => $library, 'platform' => $platform,
         'can_edit' => true, 'tags' => ['Existing tag'], 'release_year' => null];
$record = static function (string $action, array $details): void {
    file_put_contents((string) getenv('WORKFLOW_LOG'), json_encode([$action, $details]) . "\n", FILE_APPEND);
};

switch ($path) {
    case '/item-drafts':
        http_response_code(404);
        break;
    case '/auth/login':
        http_response_code(201);
        $data = ['token' => 'test-token', 'user' => $user];
        break;
    case '/auth/me':
        $data = ['user' => $user];
        break;
    case '/libraries':
        $data = [$library];
        break;
    case '/platforms':
        $data = [$platform];
        break;
    case '/categories':
        $data = [['id' => 5, 'parent_id' => null, 'slug' => 'games', 'name' => 'Games', 'path' => 'Games']];
        break;
    case '/locations':
        $data = [['id' => 6, 'name' => 'Shelf A', 'depth' => 0]];
        break;
    case '/prefs':
        $data = (object) [];
        if ($method === 'PATCH') {
            $prefs = json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR);
            $record('prefs', $prefs);
            $data = (object) array_filter($prefs, static fn(string $value): bool => $value !== '');
        }
        break;
    case '/items':
        if ($method === 'POST') {
            http_response_code(201);
            $record('create', json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR));
            $data = ['id' => 7];
        } else {
            $data = [$item];
        }
        break;
    case '/items/4':
        if ($method === 'PATCH') {
            $record('patch', json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR));
        }
        $data = $item;
        break;
    case '/items/8':
        $data = ['id' => 8, 'title' => 'Test peripheral', 'domain' => 'hardware', 'kind' => 'peripheral',
                 'library' => $library, 'platform' => $platform, 'can_edit' => true,
                 'compatibility' => ['names' => ['Compatible machine model']]];
        break;
    case '/items/8/links':
        $data = ['inside' => [['id' => 9, 'link_id' => 10, 'title' => 'Host machine',
            'relation' => 'installed_in', 'location' => ['name' => 'Cabinet', 'path' => 'Workshop › Cabinet']]],
            'contains' => []];
        break;
    case '/items/8/images':
        $data = [['id' => 11, 'caption' => 'Board photo', 'provenance' => 'personal',
            'urls' => ['display' => '/photo.png', 'thumb' => '/thumb.png']]];
        break;
    case '/items/8/maintenance':
        if ($method === 'POST') {
            http_response_code(201);
            $record('maintenance_create', json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR));
        } else {
            $data = [['id' => 12, 'kind' => 'repair', 'happened_on' => '2025-01-03',
                'note' => 'Resoldered connector', 'photo_id' => 11]];
            $meta = ['kinds' => ['repair' => 'Repair']];
        }
        break;
    case '/items/8/maintenance/12':
        $record('maintenance_' . strtolower($method), $method === 'PUT'
            ? json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR) : []);
        if ($method === 'DELETE') {
            http_response_code(204);
            return;
        }
        break;
    case '/items/7/images':
        http_response_code(201);
        $record('photo', ['name' => $_FILES['file']['name'], 'content' => file_get_contents($_FILES['file']['tmp_name'])]);
        break;
    case '/import':
        $stream = fopen($_FILES['csv']['tmp_name'], 'rb');
        $header = fgetcsv($stream, escape: "\\");
        $records = [];
        while (($row = fgetcsv($stream, escape: "\\")) !== false) {
            if ($row !== [null]) {
                $records[] = $row;
            }
        }
        fclose($stream);
        $commit = $_GET['commit'] === '1';
        $record('import', ['commit' => $commit, 'titles' => $_GET['create_titles'], 'rows' => $records]);
        $warnings = array_search('Existing game', array_column($records, 0), true);
        $data = ['committed' => $commit, 'create_count' => count($records), 'update_count' => 0,
            'row_count' => count($records), 'errors' => [],
            'warnings' => $warnings === false ? [] : ['Row ' . ($warnings + 2) . ': Already on shelf.']];
        break;
}

echo json_encode(['data' => $data, 'meta' => $meta], JSON_THROW_ON_ERROR);
