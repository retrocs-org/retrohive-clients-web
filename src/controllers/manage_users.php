<?php
declare(strict_types=1);

/**
 * Instance Users - a client for /admin/users in full: role, active
 * status, display name, email, password reset, which directory an
 * account signs in through, and account deletion. Invitation
 * management stays a real, separate piece - a list of people waiting
 * to join, not a switch on an existing account.
 */
function manage_users_index(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->get('/admin/users');
    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'The server did not accept that request.');
        render('manage_users', ['pageTitle' => 'Instance Users', 'users' => [], 'rowId' => null, 'methods' => []]);
        return;
    }

    [$methodsBody] = $client->get('/admin/auth-methods');

    // Whether a confirmed address is required to sign in. The tick that lets an
    // administrator vouch for one is only drawn when it can matter.
    [$settingsBody] = $client->get('/admin/settings');
    $requireVerified = false;
    foreach ($settingsBody['data'] ?? [] as $section) {
        foreach ($section['fields'] ?? [] as $name => $field) {
            if ($name === 'require_email_verification') {
                $requireVerified = !empty($field['value']);
            }
        }
    }

    render('manage_users', [
        'pageTitle' => 'Instance Users',
        'users'     => $body['data'] ?? [],
        'rowId'     => isset($_GET['row']) ? (int) $_GET['row'] : null,
        // Only for picking a directory to reassign to - a protected
        // (local) method is never offered here, since "local" is what
        // leaving the picker on its own default already means.
        'methods'   => array_values(array_filter($methodsBody['data'] ?? [], fn($m) => empty($m['is_protected']))),
        // `?add` opens the new-account form in the same place the editor opens,
        // rather than on a page of its own. One screen, one thing at a time.
        'adding'    => isset($_GET['add']),
        'requireVerified' => $requireVerified,
    ]);
}

/**
 * Make an account.
 *
 * `POST /admin/users` has existed throughout and no screen called it, so the
 * only way to add somebody was an invitation they had to accept or a shell on
 * the server. An administrator setting up an instance for other people needs to
 * be able to make them an account.
 *
 * No password is generated here. A password this screen invents has to be
 * carried to the person somehow, and the ways of doing that are all worse than
 * typing one and telling them - it would end up in a flash message, a screenshot
 * or a chat window.
 */
function manage_users_create(): void
{
    require_login();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post('/admin/users', [
        'username'     => trim((string) ($_POST['username'] ?? '')),
        'password'     => (string) ($_POST['password'] ?? ''),
        'email'        => trim((string) ($_POST['email'] ?? '')),
        'display_name' => trim((string) ($_POST['display_name'] ?? '')),
        'role'         => ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user',
    ]);

    if ($status !== 201 && $status !== 200) {
        // Field by field where the engine said so. "Some fields need attention"
        // on its own leaves somebody guessing which.
        $details = $body['error']['details'] ?? [];
        flash('error', $details !== []
            ? implode(' ', array_map(
                static fn(string $f, string $m): string => ucfirst($f) . ': ' . $m,
                array_keys($details), array_values($details)))
            : ($body['error']['message'] ?? 'Could not add that account.'));
        redirect('/admin/users', ['add' => '1']);
    }

    $new = $body['data'] ?? [];
    flash('ok', sprintf('%s created.', (string) ($new['username'] ?? 'The account')));
    // Straight to their row, because the next thing anybody does is give them
    // access to a library.
    redirect('/admin/users', isset($new['id']) ? ['row' => (int) $new['id']] : []);
}

function manage_users_save(int $id): void
{
    require_login();
    csrf_verify();
    if (!is_admin()) {
        flash('error', 'That area is for administrators.');
        redirect('/');
    }

    $client = CoreEngineClient::forSession();

    if (($_POST['action'] ?? '') === 'delete') {
        // 200 with a body now, not 204.
        //
        // Removing an account deletes its personal library and leaves every
        // other library it owned without an owner - so there is something to
        // say, and the engine says it. This tested for 204 and would have
        // reported every successful deletion as a failure.
        [$body, $status] = $client->delete('/admin/users/' . $id);
        if ($status !== 200 && $status !== 204) {
            flash('error', $body['error']['message'] ?? 'Could not remove that.');
        } else {
            // The engine's sentence, which names how many libraries were left
            // for somebody to take on. "Account removed." would be true and
            // would not mention the thing an administrator now has to do.
            flash('ok', $body['meta']['message'] ?? 'Account removed.');
        }
        redirect('/admin/users');
    }

    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');
    if ($password !== '' && $password !== $confirm) {
        flash('error', 'The two passwords do not match.');
        redirect('/admin/users', ['row' => $id]);
    }

    $authMethodId = trim((string) ($_POST['auth_method_id'] ?? ''));

    $payload = [
        'role'         => ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user',
        'is_active'    => isset($_POST['is_active']),
        'display_name' => trim((string) ($_POST['display_name'] ?? '')),
        'email'        => trim((string) ($_POST['email'] ?? '')),
        // Blank in the picker means "local database" - sent as null,
        // the same "not a real id" signal the API reads as the
        // protected local method rather than any directory at all.
        'auth_method_id' => $authMethodId === '' ? null : (int) $authMethodId,
    ];
    if ($password !== '') {
        $payload['password'] = $password;
    }
    // Only when the form drew it.
    //
    // The tick is hidden unless the instance requires a confirmed address, and a
    // hidden tick posts nothing - which is indistinguishable from an unticked
    // one. Sending it anyway would withdraw a confirmation every time somebody
    // saved an unrelated field on an instance with the requirement off. The
    // marker beside it says the question was asked.
    if (isset($_POST['email_verified_shown'])) {
        $payload['email_verified'] = isset($_POST['email_verified']);
    }

    [$body, $status] = $client->patch('/admin/users/' . $id, $payload);

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Could not save that.'));
        redirect('/admin/users', ['row' => $id]);
    }

    flash('ok', 'Saved.');
    redirect('/admin/users');
}

/**
 * Yes or no to somebody's new profile picture.
 *
 * The engine refuses anybody but an administrator, and an administrator's own
 * picture never reaches the queue - avatar_approval_required() exempts them - so
 * there is no case here of approving your own.
 */
function admin_avatar_decide(int $userId, bool $approve): void
{
    csrf_verify();

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->post(
        '/admin/users/' . $userId . '/avatar/' . ($approve ? 'approve' : 'reject')
    );

    if ($status !== 200) {
        flash('error', $body['error']['message'] ?? 'Could not decide on that picture.');
    } else {
        flash('ok', $approve
            ? 'Profile picture approved.'
            : 'Profile picture refused. The one already in use is unchanged.');
    }
    redirect('/admin/users');
}
