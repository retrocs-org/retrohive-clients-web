<?php
declare(strict_types=1);

/**
 * Instance settings - a genuinely generic client for the engine's own
 * schema-driven /admin/settings, not a hand-built form per section. The
 * API already describes every field's kind, label, and options; this
 * renders whatever it says rather than hardcoding section names, so a
 * field added to the schema later shows up here without this file
 * changing.
 *
 * "Updates" is a special first tab rather than another schema section -
 * it is derived, read-only status from a real release feed, not stored
 * configuration, and has no fields to save. Kept genuinely first,
 * matching the real settings page's own default.
 */
function admin_settings_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/settings');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('admin_settings', ['pageTitle' => 'Instance settings', 'sections' => [], 'meta' => [], 'update' => null, 'registration' => null]);
        return;
    }

    [$regBody] = $client->get('/admin/registration');
    $registration = $regBody['data'] ?? null;
    if ($registration !== null && !empty($registration['secret_url'])) {
        // The engine's own secret_url points at itself - it has no way
        // to know this client's own address, let alone which of
        // possibly several clients (web, iOS, Android) somebody is
        // meant to be handed a link for. Rebuilt here using this
        // page's own request - scheme, host, and this client's own
        // /join route - keeping only the token the engine generated.
        // A relative path from url() would not do: this address is
        // meant to be copied out of the browser entirely, into an
        // email or a chat message, where a relative path means nothing.
        $token  = basename(parse_url((string) $registration['secret_url'], PHP_URL_PATH));
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $registration['secret_url'] = $scheme . '://' . $host . url('/join/' . $token);
    }

    $tab = (string) ($_GET['tab'] ?? 'updates');
    $sections = $body['data'] ?? [];
    // "registration" is a dedicated tab, not a schema section - the
    // real shape here (four modes including invite, a rotatable secret
    // URL that is computed rather than stored) doesn't fit the
    // generic select/bool/secret vocabulary the schema loop below
    // renders, the same reasoning "updates" is already a special case
    // rather than a section of its own.
    $validTabs = array_merge(['updates', 'registration'], array_column($sections, 'key'));
    $activeKey = in_array($tab, $validTabs, true) ? $tab : 'updates';

    // Registration moved onto the Security tab, so ?tab=registration is folded
    // into it rather than left pointing at a tab that no longer exists. Kept
    // valid above rather than dropped, because a bookmark that lands on
    // Software updates is a bookmark that looks broken.
    if ($activeKey === 'registration') {
        $activeKey = 'security';
    }
    // Logging is drawn on Security now, where the engine's own screen has it.
    // The old tab keeps working rather than dropping somebody on Software
    // updates.
    if ($activeKey === 'logging') {
        $activeKey = 'security';
    }

    $update = null;
    if ($activeKey === 'updates') {
        [$updateBody] = $client->get('/admin/update');
        $update = $updateBody['data'] ?? null;
    }

    // What rates are held, for the General tab's refresh panel. Only fetched for
    // the tab that shows it: three tabs out of four have no use for it.
    $rates = [];
    if ($activeKey === 'general') {
        [$rateBody, $rateStatus] = $client->get('/admin/exchange-rates');
        if ($rateStatus === 200) {
            $rates = $rateBody['data'] ?? [];
        }
    }

    // Where mail confirmation stands. Only on the tab that shows it - the other
    // tabs have no use for it, and an extra request per settings page load to
    // draw nothing would be a real cost for a cosmetic one.
    $mail = null;
    if ($activeKey === 'mail') {
        [$mailBody, $mailStatus] = $client->get('/admin/mail');
        if ($mailStatus === 200) {
            $mail = $mailBody['data'] ?? null;
        }
    }

    $rateDates = array_column($rates, 'observed_on');
    render('admin_settings', [
        'pageTitle'    => 'Instance settings',
        'sections'     => $sections,
        'activeKey'    => $activeKey,
        'meta'         => $body['meta'] ?? [],
        'update'       => $update,
        'registration' => $registration,
        'mail'         => $mail,
        'rates'        => $rates,
        'latestRateDate' => $rateDates === [] ? null : max($rateDates),
    ]);
}

/**
 * Fetch today's rates, because somebody asked.
 *
 * A press rather than a side effect of saving a setting - see the engine's own
 * comment where that fetch used to be.
 */
function admin_exchange_rates_refresh(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/exchange-rates/refresh', []);

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not fetch the rates.');
    } else {
        $n = (int) ($body['data']['written'] ?? 0);
        flash('ok', $n > 0
            ? sprintf('%d exchange rates fetched.', $n)
            : 'The rate source answered with nothing to write.');
    }
    redirect('/admin/settings', ['tab' => 'general']);
}

function admin_update_check(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/update/check');

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not check.');
    } elseif (!empty($body['data']['error'])) {
        flash('error', $body['data']['error']);
    } elseif (!empty($body['data']['no_published_release'])) {
        flash('ok', 'No stable release has been published yet.');
    } else {
        flash('ok', !empty($body['data']['update_available'])
            ? 'A newer version is available.' : 'You are up to date.');
    }
    redirect('/admin/settings', ['tab' => 'updates']);
}

function admin_settings_save(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $tab = (string) ($_POST['tab'] ?? '');

    // Booleans arrive only when checked, so an unticked box has to be
    // filled in as false rather than simply absent - the same problem
    // every checkbox-backed setting has, solved once here with the list
    // of bool fields the page itself rendered.
    $boolFields = array_filter(explode(',', (string) ($_POST['_bool_fields'] ?? '')));
    $settings = [];
    foreach ($_POST as $key => $value) {
        if ($key === '_csrf' || $key === 'tab' || str_starts_with($key, '_')) {
            continue;
        }
        $settings[$key] = $value;
    }
    foreach ($boolFields as $field) {
        $settings[$field] = isset($_POST[$field]) ? '1' : '';
    }
    // A secret field left blank means "keep the stored one" - dropped
    // from the payload entirely rather than sent as an empty string that
    // would overwrite it, matching the engine's own rule for credentials
    // elsewhere in this application.
    foreach (array_filter(explode(',', (string) ($_POST['_secret_fields'] ?? ''))) as $field) {
        if (array_key_exists($field, $settings) && trim((string) $settings[$field]) === '') {
            unset($settings[$field]);
        }
    }

    if ($settings === []) {
        redirect('/admin/settings', $tab !== '' ? ['tab' => $tab] : []);
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->patch('/admin/settings', ['settings' => $settings]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
    } else {
        flash('ok', 'Saved.');
    }
    redirect('/admin/settings', $tab !== '' ? ['tab' => $tab] : []);
}

function admin_registration_save(): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();

    if (!empty($_POST['rotate_secret'])) {
        // Its own button, not a side effect of saving mode or approval -
        // a secret that changes every time this page is saved is a
        // secret nobody can hand out.
        [$body, $status] = $client->patch('/admin/registration', ['rotate_secret' => true]);
        flash($status === 200 ? 'ok' : 'error',
              $status === 200 ? 'A new address. The old one stops working immediately.'
                               : ($body['error']['message'] ?? 'Could not rotate that.'));
        redirect('/admin/settings', ['tab' => 'registration']);
    }

    [$body, $status] = $client->patch('/admin/registration', [
        'mode'     => (string) ($_POST['mode'] ?? 'closed'),
        'approval' => (string) ($_POST['approval'] ?? 'auto'),
    ]);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
    } else {
        $mode = $body['data']['mode'] ?? 'closed';
        flash('ok', match ($mode) {
            'public' => 'Anyone can create an account, and the sign-in page says so.',
            'secret' => 'Only people who have the address can create an account.',
            'invite' => 'Only people you invite can create an account.',
            default  => 'Only administrators can create accounts.',
        });
    }
    redirect('/admin/settings', ['tab' => 'registration']);
}

/**
 * Send a confirmation code, and redeem one.
 *
 * Two actions on one route, told apart by which field arrived - the panel has
 * two small forms and a third route for the second would be a route whose only
 * difference is a word.
 */
function admin_mail_verify(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $back   = ['tab' => 'mail'];

    if (isset($_POST['code']) && trim((string) $_POST['code']) !== '') {
        [$body, $status] = $client->post('/admin/mail/confirm-code', ['code' => trim((string) $_POST['code'])]);
        if ($status !== 200) {
            $detail = $body['error']['details']['code'] ?? null;
            flash('error', $detail ?? ($body['error']['message'] ?? 'That code was not accepted.'));
        } else {
            flash('ok', $body['meta']['message'] ?? 'Mail delivery confirmed.');
        }
        redirect('/admin/settings', $back);
    }

    [$body, $status] = $client->post('/admin/mail/send-code', ['to' => trim((string) ($_POST['to'] ?? ''))]);
    if ($status !== 200) {
        // The engine's message names the actual failure - a refused sender, a
        // host that will not answer - and is far more use than "could not send".
        flash('error', $body['error']['message'] ?? 'Could not send that.');
    } else {
        flash('ok', $body['meta']['message'] ?? 'Code sent.');
    }
    redirect('/admin/settings', $back);
}

/**
 * Replace or remove one of the instance's own logos.
 *
 * Two, told apart by the path: `small` heads the page, `large` heads the sign-in
 * screen. A single picture used for both would be wrong at one of the two sizes.
 */
function admin_logo_save(string $which): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }
    csrf_verify();

    $client = CoreEngineClient::forSession();
    $back   = ['tab' => 'general'];

    if (($_POST['action'] ?? '') === 'remove') {
        [$body, $status] = $client->delete('/admin/logo/' . $which);
        flash($status === 200 ? 'ok' : 'error',
              $status === 200 ? 'Logo removed.' : ($body['error']['message'] ?? 'Could not remove that.'));
        unset($_SESSION['logos']);
        redirect('/admin/settings', $back);
    }

    if (!isset($_FILES['logo']) || (int) ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a picture to upload.');
        redirect('/admin/settings', $back);
    }

    [$body, $status] = $client->upload('/admin/logo/' . $which, 'logo',
                                       $_FILES['logo']['tmp_name'], $_FILES['logo']['name']);
    if ($status !== 200) {
        $detail = $body['error']['details']['errors'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not upload that.'));
    } else {
        flash('ok', 'Logo saved.');
    }
    // The cached copy is what the header draws from, and it has just changed.
    unset($_SESSION['logos']);
    redirect('/admin/settings', $back);
}
