<?php /** @var array $users @var int|null $rowId @var array $methods @var bool $adding */
$adding = $adding ?? false;
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Instance Users</h1>
  </div>
  <?php if (!$adding && $rowId === null): ?>
    <?php // Hidden while something else is open. Two forms on one screen, one of
          // them irrelevant, is a screen asking somebody which one they meant. ?>
    <div class="pagehead__actions">
      <a class="btn btn--accent" href="<?= e(url('/admin/users', ['add' => '1'])) ?>">New account</a>
    </div>
  <?php endif; ?>
</div>

<?php if ($adding): ?>
<section class="panel">
  <h2 class="panel__title">New account</h2>
  <form method="post" action="<?= e(url('/admin/users')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="formgrid">
      <div class="field field--third">
        <label for="new-username">Username</label>
        <input id="new-username" name="username" required autofocus
               pattern="[A-Za-z0-9._-]{3,60}" autocomplete="off">
        <span class="hint">Three to sixty characters: letters, digits, dot, dash or underscore.</span>
      </div>
      <div class="field field--third">
        <label for="new-display">Display name</label>
        <input id="new-display" name="display_name" autocomplete="off">
        <span class="hint">Blank falls back to the username.</span>
      </div>
      <div class="field field--third">
        <label for="new-email">Email</label>
        <input id="new-email" name="email" type="email" required autocomplete="off">
      </div>
    </div>
    <div class="formgrid">
      <div class="field field--third">
        <?php
        // Typed, not generated.
        //
        // A password this screen invents has to reach the person somehow, and
        // every way of doing that is worse than telling them: it would end up in
        // a flash message, a screenshot, or a chat window.
        ?>
        <label for="new-password">Password</label>
        <input id="new-password" name="password" type="password" required
               minlength="10" autocomplete="new-password">
        <span class="hint">At least ten characters. Tell them what you chose.</span>
      </div>
      <div class="field field--third">
        <label for="new-role">Role</label>
        <select id="new-role" name="role">
          <option value="user">Member</option>
          <option value="admin">Administrator</option>
        </select>
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Create</button>
      <a class="btn" href="<?= e(url('/admin/users')) ?>">Cancel</a>
    </div>
    <p class="hint">
      The account can sign in immediately. It has no library until you invite it to one,
      or it joins a public library from its own Library access page.
    </p>
  </form>
</section>
<?php endif; ?>

<?php
// Profile pictures waiting for a decision.
//
// Above the account list rather than a column inside it: this is a queue, it is
// usually empty, and when it is not the thing being asked is "is this an
// improvement on that" - which needs both pictures side by side at a size worth
// looking at. A thumbnail in a table row cannot ask it.
$awaiting = array_values(array_filter($users, fn(array $u): bool => !empty($u['avatar_pending'])));
?>
<?php if ($awaiting !== []): ?>
<section class="panel">
  <h2 class="panel__title">Profile pictures waiting</h2>
  <p class="hint" style="margin-top:0">
    Uploaded while approval is switched on in Instance Settings. The picture already in
    use stays up meanwhile - what is waiting is the change, not the removal. Refusing one
    deletes it and leaves the current picture alone.
  </p>
  <div style="display:flex;gap:1.4rem;flex-wrap:wrap">
    <?php foreach ($awaiting as $u): ?>
      <div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <div style="text-align:center">
            <?php if (!empty($u['avatar'])): ?>
              <img src="<?= e($u['avatar']) ?>" alt="" class="avatar avatar--lg">
            <?php else: ?>
              <span class="avatar avatar--lg avatar--initials">—</span>
            <?php endif; ?>
            <div class="hint">In use</div>
          </div>
          <span aria-hidden="true" class="hint">→</span>
          <div style="text-align:center">
            <img src="<?= e($u['avatar_pending']) ?>" alt="" class="avatar avatar--lg">
            <div class="hint">Waiting</div>
          </div>
        </div>
        <div style="margin-top:.4rem">
          <strong><?= e($u['display_name'] ?: $u['username']) ?></strong>
        </div>
        <div style="display:flex;gap:.35rem;margin-top:.35rem">
          <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/avatar/approve')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn--accent btn--sm" type="submit">Approve</button>
          </form>
          <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/avatar/reject')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn--sm" type="submit"
                    data-confirm="Refuse this picture? It is deleted and the current one stays.">Refuse</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php
// The editor above the list, not inside it.
//
// A row that expands into a form pushes the account being edited down by
// however tall the form is, so on a long list the click scrolls the person
// out of sight and lands somewhere in the middle of their own settings. The
// form goes where the eye already is; the table below is then the way of
// choosing the next account.
$editingUser = null;
foreach ($users as $u) { if ($rowId === (int) $u['id']) { $editingUser = $u; break; } }
?>
<?php if ($editingUser !== null): $u = $editingUser; ?>
<section class="panel">
  <?php
  // The heading names the account, not the person's preferred label - two
  // accounts may share a display name and only one of them is being edited.
  ?>
  <h2 class="panel__title">Edit <span class="mono"><?= e($u['username']) ?></span></h2>
  <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'])) ?>" class="form">
    <?= csrf_field() ?>
    <div class="formgrid">
      <div class="field field--third">
        <?php
        // Shown, and held. The username is set when the account is made and the
        // API has never accepted a change to it - it is what a directory matches
        // on and what every log entry names, so it is the one field here that is
        // nobody's to edit. Showing it disabled says so; leaving it off the form
        // left people editing an account they could not identify.
        ?>
        <label for="username">Username</label>
        <input id="username" value="<?= e($u['username']) ?>" disabled>
        <span class="hint">Set when the account was made.</span>
      </div>
      <div class="field field--third">
        <label for="display_name">Display name</label>
        <input id="display_name" name="display_name" value="<?= e($u['display_name']) ?>">
        <span class="hint">What the rest of the application calls them. Blank falls back to the username.</span>
      </div>
      <div class="field field--third">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="<?= e((string) ($u['email'] ?? '')) ?>">
      </div>
      <div class="field field--third">
        <label for="role">Role</label>
        <select id="role" name="role">
          <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Member</option>
          <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
        </select>
      </div>
    </div>

    <div class="formgrid">
      <div class="field field--third">
        <label for="auth_method_id">Signs in via</label>
        <select id="auth_method_id" name="auth_method_id">
          <option value="">Local database</option>
          <?php foreach ($methods as $m): ?>
            <option value="<?= (int) $m['id'] ?>" <?= (int) ($u['auth_method_id'] ?? 0) === (int) $m['id'] ? 'selected' : '' ?>>
              <?= e($m['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <?php
    // Your own account is not yours to switch off here.
    //
    // Deactivating it is the same door locked from the inside: the next request
    // is refused, on the screen that did it. A disabled box posts nothing and
    // absent reads as "clear it", so the value is sent explicitly beside it.
    $isSelf = (int) $u['id'] === (int) (current_user()['id'] ?? 0);
    ?>
    <label class="checkline" style="margin-bottom:.6rem">
      <input type="checkbox" name="is_active" value="1" <?= $u['is_active'] ? 'checked' : '' ?>
             <?= $isSelf ? 'disabled' : '' ?>>
      <span>Active<?= $isSelf ? ' — your own account cannot be deactivated here' : '' ?></span>
    </label>
    <?php if ($isSelf): ?><input type="hidden" name="is_active" value="1"><?php endif; ?>

    <?php
    // Confirming an address on somebody's behalf.
    //
    // Only shown once it can matter - the instance requires a confirmed address
    // to sign in - because on an instance that does not, this is a tick with no
    // consequence and one more thing to wonder about.
    //
    // Worth being plain about what it does: nobody has proved they can read the
    // address, an administrator has decided that is fine. Usually because the
    // account predates a working mail relay, which is the situation the
    // requirement creates and cannot itself fix.
    $verified = !empty($u['email_verified']);
    ?>
    <?php if (!empty($requireVerified)): ?>
      <label class="checkline" style="margin-bottom:.6rem">
        <input type="checkbox" name="email_verified" value="1" <?= $verified ? 'checked' : '' ?>>
        <span>Email address confirmed</span>
      </label>
      <?php // A tick that is off posts nothing, and absent would read as "leave
            // it alone" - which is right for most fields and wrong for this one,
            // where clearing it is a thing somebody may mean. ?>
      <input type="hidden" name="email_verified_shown" value="1">
      <span class="hint" style="display:block;margin:-.3rem 0 .8rem">
        <?= $verified
            ? 'Confirmed. Untick to require them to confirm it again.'
            : 'Not confirmed, so this account cannot sign in while the requirement is on.' ?>
      </span>
    <?php endif; ?>

    <?php // A plain fieldset, like every other section on every other form. This
          // one had its own border and a `.hint` legend, so it drew a box nothing
          // else has under a header matching nothing else either. ?>
    <fieldset>
      <legend>Reset password</legend>
      <div class="formgrid">
        <div class="field field--half">
          <label for="password">New password</label>
          <input id="password" name="password" type="password" autocomplete="new-password" minlength="10">
          <span class="hint">Leave blank to keep the current one. At least 10 characters.</span>
        </div>
        <div class="field field--half">
          <label for="password_confirm">Confirm</label>
          <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="10">
        </div>
      </div>
    </fieldset>

    <?php
    // Save, Remove, Cancel in one row.
    //
    // Remove was a second form below the first, which put a destructive button in
    // a block of its own as though it belonged to something else. It is one of
    // the three things you can do to an account and reads as one of three.
    //
    // Still its own form - a button cannot post to a different action than the
    // form it sits in - but `form=` lets it sit in this row while submitting
    // elsewhere.
    ?>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Save</button>
      <?php if (!$isSelf): ?>
        <button class="btn" type="submit" form="remove-user-<?= (int) $u['id'] ?>"
                data-confirm="Remove &quot;<?= e($u['username']) ?>&quot;? Their personal library and everything in it goes with them. Any other library they own is left without an owner for an administrator to reassign.">
          Remove
        </button>
      <?php endif; ?>
      <a class="btn" href="<?= e(url('/admin/users')) ?>">Cancel</a>
    </div>
  </form>

  <?php if (!$isSelf): ?>
    <form id="remove-user-<?= (int) $u['id'] ?>" method="post"
          action="<?= e(url('/admin/users/' . (int) $u['id'])) ?>" hidden>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
    </form>
  <?php else: ?>
    <p class="hint">This is your own account - you cannot remove or deactivate it here.</p>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
  <table class="table">
    <?php
    // Two columns, because they are two different things.
    //
    // This showed one "Account" column reading `display_name ?: username`, so
    // whenever somebody had a display name their real username was nowhere on
    // the page - and what looked like a username was not one. On a screen whose
    // job is administering accounts, the name somebody actually signs in with is
    // the identifying fact, and it was the one being hidden.
    //
    // Username first and in the monospaced face, because it is a handle rather
    // than prose: it is what appears in the log, what a directory matches on,
    // and what has to be typed exactly.
    ?>
    <thead><tr><th>Username</th><th>Display name</th><th>Role</th><th>Signs in via</th><th>Last seen</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
          <tr<?= $rowId === (int) $u['id'] ? ' class="is-current"' : '' ?>>
            <td class="mono"><?= e($u['username']) ?></td>
            <td>
              <?php // Em dash, not the username again: an account with no display
                    // name has none, and repeating the handle in both columns
                    // would make the two look like one fact shown twice. ?>
              <?= $u['display_name'] !== '' ? e($u['display_name']) : '—' ?>
              <?php if (!$u['is_active']): ?><span class="hint">(inactive)</span><?php endif; ?>
            </td>
            <td><?= e(instance_role_label($u['role'])) ?></td>
            <td class="hint"><?= e($u['signs_in_via'] ?? 'Local database') ?></td>
            <td class="hint"><?= e($u['last_login_at'] ?? 'Never') ?></td>
            <td style="width:1%">
              <a class="btn btn--sm" href="<?= e(url('/admin/users', ['row' => (int) $u['id']])) ?>">Change</a>
            </td>
          </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
