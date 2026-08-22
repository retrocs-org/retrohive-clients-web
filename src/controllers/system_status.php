<?php
declare(strict_types=1);

/**
 * Instance statistics - "System status" on the label until now, renamed
 * here since the page carries more than a health check these days: real
 * request volume, top routes, and now the most recently active clients
 * alongside the memory/load/disk figures a "status" name suggested on
 * its own. A client for the engine's own admin-only
 * /admin/system-status - the route and file names stay as they are;
 * only what a person actually reads has changed.
 */
function system_status_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/system-status');

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('system_status', ['pageTitle' => 'Instance statistics', 'data' => null]);
        return;
    }

    render('system_status', ['pageTitle' => 'Instance statistics', 'data' => $body['data'] ?? null]);
}
