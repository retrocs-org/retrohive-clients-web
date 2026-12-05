<?php
declare(strict_types=1);

/**
 * The web application's own sign-in.
 *
 * This used to check a username and password against the `users` table
 * directly and start a session. It cannot do that any more - there is no
 * `users` table reachable from here - so it does exactly what the iOS app's
 * SignInView does: POST /auth/login, get a token back, keep the token.
 *
 * The token is kept in this session, server-side, never sent to the browser
 * as a cookie of its own. A stolen session cookie is exactly as dangerous as
 * it was before this split and no more so - it is still the only credential
 * a browser holds - which is why this is not a regression, just the same
 * risk moved to sit beside a bearer token instead of beside a password hash.
 */
function auth_login_form(): void
{
    render('auth/login', ['pageTitle' => 'Sign in', 'bare' => true]);
}

function auth_login(): void
{
    csrf_verify();

    $client = new CoreEngineClient((string) config('core_engine_url'), null);
    [$body, $status] = $client->post('/auth/login', [
        'username'    => trim((string) ($_POST['username'] ?? '')),
        'password'    => (string) ($_POST['password'] ?? ''),
        'device_name' => 'Web (' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . ')',
    ]);

    // 201, not 200: signing in issues a new API token, and creating something
    // is what 201 means. api_login() on the engine sends it deliberately -
    // see its own final api_ok() call - this was checking for the read-request
    // status by habit and refusing every successful sign-in because of it.
    if ($status !== 201) {
        flash('error', $body['error']['message'] ?? 'Could not sign in.');
        redirect('/login');
    }

    session_regenerate_id(true);
    $_SESSION['api_token'] = $body['data']['token'];
    $_SESSION['username']  = $body['data']['user']['username'] ?? null;

    flash('ok', 'Welcome back.');
    $shelf = $_SESSION['shelf_label_return'] ?? null;
    if ($shelf !== null) {
        unset($_SESSION['shelf_label_return']);
        redirect('/locations/inventory', $shelf);
    }
    redirect('/');
}

function auth_logout(): void
{
    // The form carries a CSRF token; check it, so another site cannot sign
    // somebody out (and revoke their engine token) with a hidden form post.
    // A mismatch goes home rather than to the 419 page: nothing was changed.
    $sent = $_POST['_csrf'] ?? '';
    if (isset($_SESSION['api_token']) && (!is_string($sent) || !hash_equals(csrf_token(), $sent))) {
        redirect('/');
    }
    $client = CoreEngineClient::forSession();
    // Best effort: the token is revoked on the engine so it cannot be reused
    // even if it leaked, but a session that is about to be destroyed either
    // way should not fail to log somebody out just because the engine was
    // briefly unreachable.
    try {
        $client->post('/auth/logout');
    } catch (CoreEngineUnreachable | CoreEngineUnavailable) {
        // Both, now that a 5xx throws too. Signing out has to work when the
        // engine is broken - arguably especially then - and letting this
        // propagate would show the "temporarily unavailable" page to somebody
        // whose session this function is about to destroy anyway. The token
        // stays live on the engine until it expires, which is the same
        // best-effort position this always took.
    }

    session_destroy();
    redirect('/login');
}

/**
 * Ask for a second confirmation link - reachable from the login page's
 * own "unverified" state, before there is any session or token to send
 * this through. The same unauthenticated client construction
 * auth_login() already uses, not CoreEngineClient::forSession(), which
 * needs a token this request doesn't have yet.
 */
/**
 * Redeem a confirmation link.
 *
 * Signed out on purpose, and unauthenticated against the engine: the whole
 * situation this exists for is somebody who cannot sign in *because* their
 * address is unconfirmed. Asking them to sign in first would be a closed loop.
 *
 * The token arrives in the query string because it arrives in an email, and an
 * email carries a link somebody clicks - not a form they post.
 */
function verify_email(): void
{
    $token = trim((string) ($_GET['token'] ?? ''));

    $client = new CoreEngineClient((string) config('core_engine_url'), null);
    [$body, $status] = $client->post('/auth/verify', ['token' => $token]);

    if ($status === 200) {
        flash('ok', $body['meta']['message'] ?? 'Your address is confirmed. You can sign in now.');
    } else {
        // The engine answers the same way whether the token is wrong, used or
        // never existed, and that is deliberate - passing its message straight
        // through keeps it that way rather than inventing three of our own.
        flash('error', $body['error']['message'] ?? 'That link is not valid.');
    }
    redirect('/login');
}

function verify_resend(): void
{
    csrf_verify();

    $username = trim((string) ($_POST['username'] ?? ''));

    $client = new CoreEngineClient((string) config('core_engine_url'), null);
    $client->post('/auth/verify/resend', ['username' => $username]);

    // The engine's own answer is deliberately the same whether or not the
    // account exists, or already needs no confirming - a different
    // message here would undo that and let this page be used to check
    // which usernames are real. Shown as-is either way.
    flash('ok', 'If that account needs confirming, another link is on its way.');
    redirect('/login', $username !== '' ? ['unverified' => $username] : []);
}

/**
 * Ask the engine whether registration is open at all, and under what
 * name - registration_link_shown() from the monolith read a setting
 * straight from the database, which this web-only process genuinely
 * cannot do; MIGRATION.md named the gap rather than faking it.
 * GET /auth/register/status closes it now: a real, unauthenticated
 * endpoint built specifically so a client can ask this before it ever
 * shows a username field.
 */
function auth_register_form(string $route = 'register', string $token = ''): void
{
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['api_token'])) {
        redirect('/');
    }
    if (!in_array($route, ['register', 'join', 'invite'], true)) {
        $route = 'register';
    }

    $client = new CoreEngineClient((string) config('core_engine_url'), null);
    [$body, $status] = $client->get('/auth/register/status', ['route' => $route, 'token' => $token]);

    if ($status !== 200 || empty($body['data']['allowed'])) {
        // The same answer for a wrong secret, a closed instance, and an
        // address nobody ever issued - the engine's own reasoning,
        // carried straight through rather than a client being able to
        // tell the three apart by which message came back.
        not_found($body['data']['reason'] ?? 'This catalogue is not open for registration.');
    }

    // What was typed last time, if this is the second attempt.
    $old = take_old_input();

    render('auth/register', [
        'pageTitle'   => 'Create an account',
        'route'       => $route,
        'token'       => $token,
        'old'         => $old['values'],
        'errors'      => $old['errors'],
        'inviteEmail' => $body['data']['invite_email'] ?? null,
        'noindex'     => true,
        'bare'        => true,
    ]);
}

function auth_register_submit(string $route = 'register', string $token = ''): void
{
    csrf_verify();
    if (!in_array($route, ['register', 'join', 'invite'], true)) {
        $route = 'register';
    }
    $back = match ($route) {
        'join'   => '/join/' . $token,
        'invite' => '/invite/' . $token,
        default  => '/register',
    };

    $client = new CoreEngineClient((string) config('core_engine_url'), null);
    [$body, $status] = $client->post('/auth/register', [
        'route'            => $route,
        'token'            => $token,
        'username'         => trim((string) ($_POST['username'] ?? '')),
        'display_name'     => trim((string) ($_POST['display_name'] ?? '')),
        'email'            => trim((string) ($_POST['email'] ?? '')),
        'password'         => (string) ($_POST['password'] ?? ''),
        'password_confirm' => (string) ($_POST['password_confirm'] ?? ''),
    ]);

    if ($status !== 201) {
        // The fields come back with what was typed, and the complaints stay on
        // the fields that caused them.
        //
        // This used to implode() the engine's field-keyed `details` into one
        // sentence and redirect bare, so one mistyped confirmation cost the
        // username, the display name and the email as well - and the field to
        // fix was named in a sentence rather than marked where somebody was
        // already looking.
        //
        // The mechanism it said this client did not have is keep_input(), beside
        // flash() in helpers.php. Every form here can use it.
        $detail = $body['error']['details'] ?? [];
        keep_input($_POST, is_array($detail) ? $detail : []);
        flash('error', $body['error']['message'] ?? 'Could not create that account.');
        redirect($back);
    }

    if (($body['data']['status'] ?? '') === 'pending') {
        flash('ok', $body['data']['message'] ?? 'Your account is made and is waiting.');
        redirect('/login');
    }

    // Approved outright: the engine already issued a working token in
    // the same response a fresh login would - carried into a real
    // session here rather than asking for a second sign-in immediately
    // after creating the account. The same two session keys
    // auth_login() itself sets, so every other page that reads them
    // sees a genuine, working session either way it was reached.
    session_regenerate_id(true);
    $_SESSION['api_token'] = $body['data']['token'] ?? null;
    $_SESSION['username']  = $body['data']['user']['username'] ?? null;
    flash('ok', $body['data']['message'] ?? 'Welcome. Start by adding a library, then your first entry.');
    redirect('/');
}
