<?php
declare(strict_types=1);

/**
 * Your own account - view, edit display name, email, password, and
 * picture. API tokens, library access grants, invitations, and recent
 * sign-in history are each a real, separate piece of the 45-function
 * file this was carved out of, and stay their own, later work.
 */
function profile_index(): void
{
    require_login();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/profile');

    if ($status !== 200) {
        if ($status === 401) {
            session_destroy();
            redirect('/login');
        }
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('profile', ['pageTitle' => 'Your profile', 'profile' => null, 'tokenCount' => 0]);
        return;
    }

    // A count only - the tokens themselves are their own page's job
    // (/profile/tokens), the same split the real app's own account
    // menu already makes. Fetched here only for the "Devices" line in
    // the Account panel, which just says how many and links onward.
    [$tokensBody] = $client->get('/tokens');
    $tokenCount = count($tokensBody['data'] ?? []);

    render('profile', ['pageTitle' => 'Your profile', 'profile' => $body['data'], 'tokenCount' => $tokenCount]);
}

function profile_avatar_upload(): void
{
    require_login();
    csrf_verify();

    if (isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1') {
        $client = CoreEngineClient::forSession();
        [$body, $status] = $client->delete('/profile/avatar');
        if ($status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            flash('ok', 'Picture removed.');
        }
        redirect('/profile');
    }

    if (!isset($_FILES['avatar']) || (int) ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        flash('error', 'Choose a picture to upload.');
        redirect('/profile');
    }
    if ((int) $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'The picture did not arrive correctly. Try again.');
        redirect('/profile');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->upload('/profile/avatar', 'avatar', $_FILES['avatar']['tmp_name'], $_FILES['avatar']['name']);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not save that picture.');
    } elseif (!empty($body['meta']['pending'])) {
        // "Picture updated" would be a lie here: the picture on screen is still
        // the old one, and saying it changed is how somebody comes back an hour
        // later thinking the upload failed.
        flash('ok', $body['meta']['message'] ?? 'Your picture is waiting for approval.');
    } else {
        flash('ok', 'Picture updated.');
    }
    // The cached copy of this account is now wrong either way - approved means a
    // new avatar, pending means a new pending flag - so the next page reads it
    // afresh rather than drawing the old one.
    unset($_SESSION['prefs']);
    redirect('/profile');
}

function profile_save(): void
{
    require_login();
    csrf_verify();

    $action = (string) ($_POST['action'] ?? 'details');
    $client = CoreEngineClient::forSession();

    if ($action === 'password') {
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');
        if ($new !== $confirm) {
            flash('error', 'The two new passwords do not match.');
            redirect('/profile');
        }
        [$body, $status] = $client->patch('/profile', [
            'current_password' => (string) ($_POST['current_password'] ?? ''),
            'password'          => $new,
        ]);
        if ($status !== 200) {
            $detail = $body['error']['details'] ?? [];
            flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not change that.'));
            redirect('/profile');
        }
        flash('ok', 'Password changed.');
        redirect('/profile');
    }

    [$body, $status] = $client->patch('/profile', [
        'display_name' => trim((string) ($_POST['display_name'] ?? '')),
        'email'         => trim((string) ($_POST['email'] ?? '')),
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/profile');
    }

    flash('ok', 'Profile updated.');
    redirect('/profile');
}

/**
 * Which flavour this browser wears.
 *
 * The choice is saved both as a cookie (so it applies to the sign-in page too)
 * and to the core engine (so every device picks it up on its next sync). If the
 * server has a saved preference, it overrides the cookie.
 */
function appearance_show(): void
{
    require_login();
    $client = CoreEngineClient::forSession();
    $serverFlavour = null;
    try {
        [$prefs] = $client->get('/profile/prefs');
        if (isset($prefs['data']['theme.flavour'])) {
            $serverFlavour = $prefs['data']['theme.flavour'];
        }
    } catch (\Throwable $e) {
        // The cookie is still valid - no need to block the page on this.
    }
    // Server wins over the cookie.
    $current = $serverFlavour !== null && $serverFlavour !== '' ? $serverFlavour : flavour();
    render('appearance', ['pageTitle' => 'Appearance', 'current' => $current]);
}

function appearance_save(): void
{
    require_login();
    csrf_verify();
    // An unrecognised value is ignored rather than refused: the only way to send
    // one is by hand, and the page it would complain on is a page about how
    // things look.
    flavour_set((string) ($_POST['flavour'] ?? ''));
    // Persist the choice to the core engine so every device picks it up
    // on its next sync. A silent failure is fine - the cookie is still
    // there and the next sync will catch up.
    $client = CoreEngineClient::forSession();
    try {
        $client->patch('/profile/prefs', ['theme.flavour' => (string) ($_POST['flavour'] ?? '')]);
    } catch (\Throwable $e) {
        // Not worth a flash message - the local cookie is still correct.
    }
    flash('ok', 'Appearance saved.');
    redirect('/appearance');
}
