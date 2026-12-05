<?php
declare(strict_types=1);

require __DIR__ . '/../src/CoreEngineClient.php';
require __DIR__ . '/workflows.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function listenAddress(): string
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    check($socket !== false, "Cannot reserve a loopback port: $error");
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    return $address;
}

/** Start a PHP server and leave its process and pipes available for cleanup. */
function startServer(string $address, array $args, array $env, array &$servers): void
{
    $process = proc_open(
        [PHP_BINARY, '-S', $address, ...$args],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname(__DIR__),
        $env + getenv()
    );
    check(is_resource($process), 'Could not start the PHP server.');
    $servers[] = [$process, $pipes[2]];
    stream_set_timeout($pipes[2], 5);
    $line = fgets($pipes[2]);
    check(is_string($line) && str_contains($line, "(http://$address) started"),
        'PHP server did not start: ' . trim((string) $line));
    stream_set_blocking($pipes[2], false);
}

function expectException(string $type, callable $request): void
{
    try {
        $request();
    } catch (Throwable $exception) {
        if ($exception instanceof $type) {
            return;
        }
        throw $exception;
    }
    throw new RuntimeException("Expected $type.");
}

function webRequest(string $url): array
{
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
    ]);
    $body = curl_exec($handle);
    check($body !== false, curl_error($handle));
    return [
        (int) curl_getinfo($handle, CURLINFO_HTTP_CODE),
        curl_getinfo($handle, CURLINFO_REDIRECT_URL),
        $body,
    ];
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, E_DEPRECATED);

$servers = [];
$file = tempnam(sys_get_temp_dir(), 'retrohive-upload-');
$log = tempnam(sys_get_temp_dir(), 'retrohive-workflows-');
check($file !== false && $log !== false, 'Could not create test fixtures.');
try {
    file_put_contents($file, 'upload fixture');
    $core = listenAddress();
    startServer($core, ['tests/core-stub.php'], ['WORKFLOW_LOG' => $log], $servers);
    $engine = new CoreEngineClient("http://$core", 'test-token');

    [$body, $status] = $engine->upload('/upload', 'image', $file, 'picture.txt', [
        'image_captions[]' => 'A caption',
    ]);
    check($status === 201 && $body === [
        'method' => 'POST',
        'authorization' => 'Bearer test-token',
        'filename' => 'picture.txt',
        'contents' => 'upload fixture',
        'caption' => 'A caption',
    ], 'Multipart upload was not forwarded correctly.');

    foreach (['/unavailable' => CoreEngineUnavailable::class, '/expired' => CoreEngineSignedOut::class] as $path => $type) {
        expectException($type, fn() => $engine->get($path));
        expectException($type, fn() => $engine->upload($path, 'image', $file, 'picture.txt'));
    }
    check($engine->upload('/denied', 'image', $file, 'picture.txt') === [
        ['error' => ['code' => 'forbidden']], 403,
    ], 'Ordinary upload errors should be returned to the caller.');

    $web = listenAddress();
    $offline = listenAddress();
    $offlineEngine = new CoreEngineClient("http://$offline", null);
    expectException(CoreEngineUnreachable::class, fn() => $offlineEngine->get('/'));
    expectException(CoreEngineUnreachable::class, fn() => $offlineEngine->upload('/', 'image', $file, 'picture.txt'));

    startServer($web, ['-t', 'public', 'public/index.php'], [
        'APP_BASE_PATH' => '',
        'CORE_ENGINE_URL' => "http://$offline",
    ], $servers);

    [$status, $location] = webRequest("http://$web/");
    check($status === 303 && $location === "http://$web/login", 'Signed-out home request should redirect to login.');
    [$status, , $body] = webRequest("http://$web/assets/css/app.css?v=test");
    check($status === 200 && $body === file_get_contents(__DIR__ . '/../public/assets/css/app.css'),
        'The development server should serve CSS during a Core Engine outage.');
    [$status, , $body] = webRequest("http://$web/login");
    check($status === 503 && str_contains($body, 'Temporarily unavailable'), 'Login should show the outage page.');

    $workflow = listenAddress();
    startServer($workflow, ['-t', 'public', 'public/index.php'], [
        'APP_BASE_PATH' => '',
        'CORE_ENGINE_URL' => "http://$core",
    ], $servers);
    run_workflow_checks($workflow, $file, $log);

    echo "HTTP regression checks passed.\n";
} finally {
    foreach (array_reverse($servers) as [$process, $serverLog]) {
        proc_terminate($process);
        fclose($serverLog);
        proc_close($process);
    }
    unlink($file);
    unlink($log);
}
