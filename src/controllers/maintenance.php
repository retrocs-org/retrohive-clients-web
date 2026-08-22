<?php
declare(strict_types=1);

/**
 * Instance-scope maintenance - a client for the engine's own
 * /admin/maintenance, which already runs every check and reports what
 * each found. Library-scope jobs stay where the real app itself moved
 * them: the library editor, where somebody is already looking at the
 * shelf they're about - not duplicated here.
 */
function maintenance_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/maintenance');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('maintenance', ['pageTitle' => 'Instance Status', 'jobs' => []]);
        return;
    }

    render('maintenance', ['pageTitle' => 'Instance Status', 'jobs' => $body['data'] ?? []]);
}

function maintenance_run(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $job = trim((string) ($_POST['job'] ?? ''));
    if ($job === '') {
        redirect('/admin/maintenance');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/maintenance/' . rawurlencode($job));

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not run that.');
    } else {
        flash(($body['data']['count'] ?? 0) > 0 ? 'error' : 'ok',
              ($body['data']['label'] ?? $job) . ' — ' . ($body['data']['message'] ?? 'Done.'));
    }
    redirect('/admin/maintenance');
}
