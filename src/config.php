<?php
declare(strict_types=1);

/**
 * Configuration for the web application.
 *
 * There is no 'db' key here, on purpose - not trimmed for tidiness, but
 * because this process has no database driver loaded and no credentials to
 * misuse if it were compromised. Everything it knows is that the core engine
 * exists at a URL, and a bearer token.
 */

function env_str(string $key, string $default = ''): string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function env_int(string $key, int $default = 0): int
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : (int) $v;
}

$config = [
    'app_name'    => env_str('APP_NAME', 'RetroHive'),
    'app_tagline' => env_str('APP_TAGLINE', 'Retro software collection'),
    'currency'    => env_str('APP_CURRENCY', 'SEK'),
    'timezone'    => env_str('APP_TIMEZONE', 'Europe/Stockholm'),
    'debug'       => env_str('APP_DEBUG', '0') === '1',
    'per_page'    => env_int('APP_PER_PAGE', 24),
    'base_url'    => env_str('APP_BASE_URL', ''),

    // Where the engine is, for CoreEngineClient, and where it serves the
    // uploaded images it owns - a second setting because the two need not be
    // the same host once this is genuinely split across machines behind a
    // CDN or a reverse proxy for static files.
    'core_engine_url'         => env_str('CORE_ENGINE_URL', 'http://127.0.0.1/api/v1'),
    'core_engine_uploads_url' => env_str('CORE_ENGINE_UPLOADS_URL', 'http://127.0.0.1/uploads'),
];

return $config;
