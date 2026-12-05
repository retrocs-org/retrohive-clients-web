<?php
declare(strict_types=1);

header('Content-Type: application/json');

switch ($_SERVER['REQUEST_URI']) {
    case '/unavailable':
        http_response_code(503);
        echo '{"error":{"message":"Core unavailable"}}';
        break;
    case '/expired':
        http_response_code(401);
        echo '{"error":{"code":"token_invalid"}}';
        break;
    case '/denied':
        http_response_code(403);
        echo '{"error":{"code":"forbidden"}}';
        break;
    case '/upload':
        http_response_code(201);
        $file = $_FILES['image'] ?? [];
        echo json_encode([
            'method' => $_SERVER['REQUEST_METHOD'],
            'authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
            'filename' => $file['name'] ?? null,
            'contents' => isset($file['tmp_name']) ? file_get_contents($file['tmp_name']) : null,
            'caption' => $_POST['image_captions'][0] ?? null,
        ], JSON_THROW_ON_ERROR);
        break;
    default:
        require __DIR__ . '/workflow-stub.php';
}
