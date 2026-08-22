<?php /** @var string $route @var string $token @var string|null $inviteEmail */
$action = match ($route) {
    'join'   => url('/join/' . $token),
    'invite' => url('/invite/' . $token),
    default  => url('/register'),
};
?>
<div class="authcard">
  <span class="eyebrow"><?= $inviteEmail !== null ? 'Invitation' : 'New account' ?></span>
  <h1>Create an account</h1>

  <?php if ($inviteEmail !== null): ?>
    <p class="lede" style="font-size:.9rem;margin-bottom:1.2rem">
      This invitation was sent to <strong><?= e($inviteEmail) ?></strong> and can be used once.
    </p>
  <?php endif; ?>

  <?php
  // What was typed last time, and what the engine said about each field.
  //
  // A form that refuses and comes back empty makes somebody retype four fields
  // to fix one - and the field to fix was named in a sentence at the top rather
  // than marked where they were already looking.
  $was = fn(string $k) => e((string) ($old[$k] ?? ''));
  $bad = fn(string $k) => isset($errors[$k]) ? ' field--error' : '';
  $why = function (string $k) use ($errors) {
      return isset($errors[$k])
          ? '<span class="hint">' . e((string) $errors[$k]) . '</span>'
          : '';
  };
  ?>
  <form method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="field<?= $bad('username') ?>">
      <label for="username">Username</label>
      <input id="username" name="username" type="text" autocomplete="username" required autofocus
             pattern="[A-Za-z0-9._-]{3,64}" value="<?= $was('username') ?>">
      <?= $why('username') ?>
    </div>
    <div class="field<?= $bad('display_name') ?>">
      <label for="display_name">Display name</label>
      <input id="display_name" name="display_name" type="text" autocomplete="name"
             value="<?= $was('display_name') ?>">
      <?= $why('display_name') ?>
    </div>

    <?php
    // On an invitation the address is the one that was invited and is not a
    // field: an invitation to one person is not an invitation for whoever
    // holds the link to sign up as somebody else - the same reasoning the
    // engine's own registration_submit() already enforces server-side;
    // disabling the field here is just this page agreeing with it.
    ?>
    <?php if ($inviteEmail !== null): ?>
      <div class="field">
        <label>Email</label>
        <input type="email" value="<?= e($inviteEmail) ?>" disabled>
        <span class="hint">The address this invitation was sent to.</span>
      </div>
    <?php else: ?>
      <div class="field<?= $bad('email') ?>">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required
               value="<?= $was('email') ?>">
        <?= $why('email') ?>
      </div>
    <?php endif; ?>

    <div class="field">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="new-password" required minlength="10">
    </div>
    <?php
    // Marked, never refilled. Retyping a password is the point of asking twice,
    // and keep_input() drops both fields before anything reaches the session.
    ?>
    <div class="field<?= $bad('password_confirm') ?><?= $bad('password') ?>">
      <label for="password_confirm">Repeat it</label>
      <input id="password_confirm" name="password_confirm" type="password"
             autocomplete="new-password" required minlength="10">
      <?= $why('password_confirm') ?><?= $why('password') ?>
    </div>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Create the account</button>
    </div>
  </form>
</div>
