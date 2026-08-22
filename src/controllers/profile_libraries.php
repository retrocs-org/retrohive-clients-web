<?php
declare(strict_types=1);

/**
 * "Your account -> Library access" - three tabs, a client for the
 * engine's own GET /profile/libraries and the five write actions
 * behind it, matching the real app's own auth/libraries.php: what you
 * can already reach, what's waiting on an answer (an invitation or an
 * ownership offer, treated as the same kind of thing), and a published
 * shelf you haven't taken on yet.
 */
function profile_libraries_index(): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/profile/libraries');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        $body = ['data' => ['mine' => [], 'invites' => [], 'owner_offers' => [], 'joinable' => []]];
    }

    $tab = in_array((string) ($_GET['tab'] ?? ''), ['invites', 'public'], true)
        ? (string) $_GET['tab'] : 'access';

    // The inline "manage" panel - a real client for the same edit id
    // the old app carried in this same page's own query string. mine
    // already told the caller their own access on the library, so
    // whether they may see this at all is just a lookup rather than a
    // second round trip.
    $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
    $editing = null;
    $members = [];
    $accounts = [];
    if ($editId > 0) {
        foreach ($body['data']['mine'] ?? [] as $l) {
            if ((int) $l['id'] === $editId) {
                $editing = $l;
                break;
            }
        }
        $mayAdminister = $editing !== null
            && in_array((string) ($editing['access'] ?? ''), ['admin', 'owner'], true);
        if (!$mayAdminister) {
            flash('error', 'That library is not one you may manage.');
            redirect('/profile/access');
        }
        [$memBody, $memStatus] = $client->get('/libraries/' . $editId . '/members');
        if ($memStatus === 200) {
            $members = $memBody['data'] ?? [];
        }
        [$dirBody, $dirStatus] = $client->get('/directory');
        if ($dirStatus === 200) {
            $accounts = $dirBody['data'] ?? [];
        }
    }

    render('profile_libraries', [
        'pageTitle'   => 'Libraries',
        'tab'         => $tab,
        'mine'        => $body['data']['mine'] ?? [],
        'invites'     => $body['data']['invites'] ?? [],
        'ownerOffers' => $body['data']['owner_offers'] ?? [],
        'joinable'    => $body['data']['joinable'] ?? [],
        'editing'     => $editing,
        'members'     => $members,
        'accounts'    => $accounts,
    ]);
}

function profile_library_member_grant(int $id): void
{
    require_login();
    csrf_verify();

    $userId = (int) ($_POST['user_id'] ?? 0);
    $access = (string) ($_POST['access'] ?? 'viewer');
    if ($userId <= 0) {
        redirect('/profile/access', ['edit' => $id]);
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/members', ['user_id' => $userId, 'access' => $access]);

    if ($status !== 201) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not invite that person.'));
    } else {
        flash('ok', 'Invitation sent. They will see it next time they sign in, and nothing changes until they accept.');
    }
    redirect('/profile/access', ['edit' => $id]);
}

function profile_library_member_revoke(int $id, int $memberId): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/libraries/' . $id . '/members/' . $memberId);

    if ($status !== 200 && $status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not remove that person.');
    } else {
        flash('ok', 'Access removed.');
    }
    redirect('/profile/access', ['edit' => $id]);
}

function profile_library_delete(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->delete('/libraries/' . $id);

    if ($status !== 200 && $status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not delete that library.');
        redirect('/profile/access', ['edit' => $id]);
    }
    flash('ok', 'Library deleted.');
    redirect('/profile/access');
}

function profile_library_invite_respond(int $id, string $action): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/invite/' . $action, []);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not answer that.');
    } else {
        $name = $body['data']['library_name'] ?? 'the library';
        flash('ok', $action === 'accept'
            ? 'You are now a member of ' . $name . '.'
            : 'Invitation to ' . $name . ' declined.');
    }
    redirect('/profile/access', $action === 'accept' ? [] : ['tab' => 'invites']);
}

function profile_library_ownership_respond(int $id, string $action): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/ownership/' . $action, []);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not answer that.');
    } else {
        $name = $body['data']['library_name'] ?? 'the library';
        flash('ok', $action === 'accept' ? $name . ' is yours now.' : 'Offer declined.');
    }
    redirect('/profile/access', $action === 'accept' ? [] : ['tab' => 'invites']);
}

function profile_library_join(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/join', []);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not join that.');
    } else {
        flash('ok', ($body['data']['name'] ?? 'The library') . ' is on your shelf now.');
    }
    redirect('/profile/access');
}

function profile_library_leave(int $id): void
{
    require_login();
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/libraries/' . $id . '/leave', []);

    if ($status !== 200 && $status !== 204) {
        flash('error', $body['error']['message'] ?? 'Could not leave that.');
    } else {
        flash('ok', 'That library is off your shelf. You can join it again.');
    }
    redirect('/profile/access');
}
