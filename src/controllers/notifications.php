<?php
declare(strict_types=1);

/**
 * Notifications - what has happened that names you. A client for the
 * engine's own /notifications, which already does the real work: unread
 * count, the cursor for paging forward, marking one or many read.
 */
function notifications_index(): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    $unreadOnly = isset($_GET['unread']);
    [$body, $status] = $client->get('/notifications', $unreadOnly ? ['unread' => '1'] : []);

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('notifications', ['pageTitle' => 'Notifications', 'items' => [], 'unread' => 0, 'unreadOnly' => $unreadOnly]);
        return;
    }

    render('notifications', [
        'pageTitle'  => 'Notifications',
        'items'      => $body['data'] ?? [],
        'unread'     => $body['meta']['unread'] ?? 0,
        'unreadOnly' => $unreadOnly,
    ]);
}

function notifications_mark_read(): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $id = (int) ($_POST['id'] ?? 0);

    $ids = ($_POST['all'] ?? '') === '1' ? [] : ($id > 0 ? [$id] : []);
    if ($ids === [] && ($_POST['all'] ?? '') !== '1') {
        redirect('/notifications');
    }

    $client->post('/notifications/read', $ids === [] ? ['ids' => 'all'] : ['ids' => $ids]);

    redirect('/notifications' . (isset($_POST['unread']) ? '?unread=1' : ''));
}
