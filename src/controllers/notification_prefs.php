<?php
declare(strict_types=1);

/**
 * Notification preferences - which kinds of notice you get, and by
 * which channel. A client for the already-complete
 * /profile/notifications, which describes each kind's own label and
 * description itself, so this never needs to know what the kinds mean
 * in advance - a kind added later shows up here without this file
 * changing, the same principle the generic settings renderer already
 * uses.
 */
function notification_prefs_index(): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/profile/notifications');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('notification_prefs', ['pageTitle' => 'Notification settings', 'prefs' => [], 'mailEnabled' => false]);
        return;
    }

    render('notification_prefs', [
        'pageTitle'   => 'Notification settings',
        'prefs'       => $body['data'] ?? [],
        'mailEnabled' => $body['meta']['mail_enabled'] ?? false,
    ]);
}

function notification_prefs_save(): void
{
    require_login();
    csrf_verify();

    // Every kind arrives from the form, checked or not, so absence is
    // exactly as meaningful as presence - the same reasoning the
    // settings page's own bool fields already needed, applied here per
    // kind rather than once.
    //
    // Array-bracket field names, not in_app_<kind> concatenated into the
    // name itself: kind names contain dots ("library.invited"), and PHP
    // silently rewrites a dot in a top-level $_POST key to an
    // underscore - so a field literally named in_app_library.invited
    // never matches isset($_POST['in_app_library.invited']) at all.
    // Bracket notation is parsed as a real array key and is not touched
    // by that rewrite.
    $kinds = array_filter(explode(',', (string) ($_POST['_kinds'] ?? '')));
    $inApp  = (array) ($_POST['in_app'] ?? []);
    $byMail = (array) ($_POST['by_mail'] ?? []);
    $prefs = [];
    foreach ($kinds as $kind) {
        $prefs[$kind] = [
            'in_app'  => isset($inApp[$kind]),
            'by_mail' => isset($byMail[$kind]),
        ];
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/profile/notifications', ['prefs' => $prefs]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
    } else {
        flash('ok', 'Saved.');
    }
    redirect('/profile/notifications');
}
