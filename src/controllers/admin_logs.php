<?php
declare(strict_types=1);

/**
 * The log: reading it, and throwing away what the retention rule says to.
 *
 * A client for the engine's own /admin/logs, which already carries the channel
 * tabs' counts and the known-events list for a filter, so this asks for nothing
 * extra to build the page around it.
 *
 * This opened with "the log, read-only" and then said pruning had arrived two
 * sentences later. Both were true and the first word of the two was the wrong
 * one to lead with.
 */
function admin_logs_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $channel = (string) ($_GET['channel'] ?? 'all');
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $per     = 100;

    $query = ['channel' => $channel, 'limit' => $per, 'offset' => ($page - 1) * $per];
    foreach (['event', 'actor', 'since', 'q', 'severity'] as $key) {
        if (trim((string) ($_GET[$key] ?? '')) !== '') {
            $query[$key] = trim((string) $_GET[$key]);
        }
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/logs', $query);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('admin_logs', [
            'pageTitle' => 'Instance Logs', 'rows' => [], 'channels' => [], 'events' => [],
            'channel' => $channel, 'query' => $query, 'page' => $page, 'per' => $per,
            'prunable' => 0, 'retentionDays' => 0,
        ]);
        return;
    }

    render('admin_logs', [
        'pageTitle' => 'Instance Logs',
        'rows'      => $body['data'] ?? [],
        'channels'  => $body['meta']['channels'] ?? [],
        'events'    => $body['meta']['events'] ?? [],
        'channel'   => $channel,
        'query'     => $query,
        'page'      => $page,
        'per'       => $per,
        'prunable'      => (int) ($body['meta']['prunable'] ?? 0),
        'retentionDays' => (int) ($body['meta']['retention_days'] ?? 0),
    ]);
}

/**
 * Throw away what the retention rule says to.
 *
 * Back to the log afterwards with the channel and filters intact - somebody who
 * has just tidied the log is still looking at the same view of it, rather than
 * at page one of everything.
 */
function admin_logs_prune(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/logs/prune');

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not prune the log.');
    } else {
        flash('ok', $body['meta']['message'] ?? 'Old entries removed.');
    }

    // Whatever view they were on, minus the page number: a prune can shorten the
    // log past the page somebody was reading, and page 7 of a log that now has
    // three is an empty screen that looks like the prune deleted everything.
    $back = [];
    foreach (['channel', 'event', 'actor', 'since', 'q', 'severity'] as $key) {
        if (trim((string) ($_POST[$key] ?? '')) !== '') {
            $back[$key] = trim((string) $_POST[$key]);
        }
    }
    redirect('/admin/logs', $back);
}
