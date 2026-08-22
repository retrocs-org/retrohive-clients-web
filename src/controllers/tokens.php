<?php
declare(strict_types=1);

/**
 * API tokens - the devices and scripts that can act as you, outside a
 * browser session. The same mechanism this client itself authenticates
 * with, made visible and manageable rather than something only the
 * database can answer questions about.
 */
function tokens_index(): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/tokens');

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('tokens', ['pageTitle' => 'App access', 'tokens' => [], 'freshToken' => null]);
        return;
    }

    $fresh = $_SESSION['fresh_token'] ?? null;
    unset($_SESSION['fresh_token']);

    render('tokens', ['pageTitle' => 'App access', 'tokens' => $body['data'] ?? [], 'freshToken' => $fresh]);
}

function tokens_save(): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'revoke') {
        $id = (int) ($_POST['id'] ?? 0);
        [$body, $status] = $client->delete('/tokens/' . $id);
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not revoke that.');
        } else {
            flash('ok', 'Token revoked. That device loses access on its next request.');
        }
        redirect('/tokens');
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Give the token a name so you can tell devices apart.');
        redirect('/tokens');
    }

    $expiresAt = trim((string) ($_POST['expires_at'] ?? ''));

    [$body, $status] = $client->post('/tokens', [
        'name'       => $name,
        'scope'      => ($_POST['scope'] ?? 'write') === 'read' ? 'read' : 'write',
        'platform'   => trim((string) ($_POST['platform'] ?? '')) !== '' ? trim((string) $_POST['platform']) : null,
        'expires_at' => $expiresAt !== '' ? $expiresAt : null,
    ]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not create that.'));
        redirect('/tokens');
    }

    // Shown once, on the next page load, then dropped - the same real
    // constraint the engine itself states: the plain value is not
    // recoverable, so this is the only chance to see it.
    $_SESSION['fresh_token'] = $body['data']['token'] ?? null;
    flash('ok', 'Token created. Copy it now, it is not shown again.');
    redirect('/tokens');
}
