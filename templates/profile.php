<?php /** @var array|null $profile @var int $tokenCount */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Your account</span>
    <h1>Your profile</h1>
  </div>
</div>

<?php if ($profile === null): ?>
  <div class="empty"><h2>Could not load your profile</h2></div>
<?php else: ?>

<div class="cols cols--main">
  <div>
    <section class="panel">
      <h2 class="panel__title">Picture</h2>
      <div style="display:flex;gap:1.25rem;align-items:flex-start;flex-wrap:wrap">
        <?php if (!empty($profile['avatar'])): ?>
          <img class="avatar avatar--lg" src="<?= e($profile['avatar']) ?>" alt="">
        <?php else:
            $name = trim((string) ($profile['display_name'] ?? $profile['username'] ?? '?'));
            $parts = preg_split('/\s+/', $name) ?: [];
            $initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1));
            if (count($parts) > 1) { $initials .= mb_strtoupper(mb_substr((string) end($parts), 0, 1)); }
            $hues = ['#f38ba8', '#fab387', '#a6e3a1', '#94e2d5', '#89b4fa', '#cba6f7', '#f5c2e7'];
            $hue = $hues[crc32((string) ($profile['username'] ?? $name)) % count($hues)];
        ?>
          <span class="avatar avatar--lg avatar--initials" style="--tint: <?= e($hue) ?>"><?= e($initials) ?></span>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/profile/avatar')) ?>" enctype="multipart/form-data" style="flex:1 1 20rem">
          <?= csrf_field() ?>
          <input type="hidden" name="avatar_crop_x"    data-crop-x    value="">
          <input type="hidden" name="avatar_crop_y"    data-crop-y    value="">
          <input type="hidden" name="avatar_crop_size" data-crop-size value="">
          <div class="dropzone" data-dropzone data-dropzone-plain data-dropzone-crop data-max="1">
            <div class="dropzone__prompt">
              <strong>Drop a picture here</strong>
              <span>or click to browse</span>
            </div>
            <span class="dropzone__hint">A square image works best. It's only ever shown small.</span>
            <input id="avatar" name="avatar" type="file" accept="image/*">
            <div class="dropzone__list" data-dropzone-list></div>
          </div>
          <div data-crop-stage hidden style="margin-top:.8rem"></div>
          <div style="display:flex;gap:.6rem;margin-top:.8rem;flex-wrap:wrap;align-items:center">
            <button class="btn btn--accent btn--sm" type="submit">Save picture</button>
            <?php if (!empty($profile['avatar'])): ?>
              <label class="checkline"><input type="checkbox" name="remove_avatar" value="1"> Remove it instead</label>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </section>

    <section class="panel">
      <h2 class="panel__title">Name and email</h2>
      <form method="post" action="<?= e(url('/profile')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="details">
        <div class="formgrid">
          <div class="field field--half">
            <label for="display_name">Display name</label>
            <input id="display_name" name="display_name" type="text" maxlength="120"
                   value="<?= e($profile['display_name'] ?? '') ?>">
          </div>
          <div class="field field--half">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="190" value="<?= e($profile['email'] ?? '') ?>">
            <span class="hint">Not used for anything automatic yet — it's there for your own records.</span>
          </div>
        </div>
        <div class="formactions">
          <button class="btn btn--accent" type="submit">Save changes</button>
          <span class="hint">
            Your username is <span class="mono"><?= e($profile['username'] ?? '') ?></span> and cannot be changed here.
          </span>
        </div>
      </form>
    </section>

    <section class="panel">
      <h2 class="panel__title">Password</h2>
      <form method="post" action="<?= e(url('/profile')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="formgrid">
          <div class="field field--third">
            <label for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
          </div>
          <div class="field field--third">
            <label for="new_password">New password</label>
            <input id="new_password" name="new_password" type="password" autocomplete="new-password" required minlength="10">
            <span class="hint">At least 10 characters.</span>
          </div>
          <div class="field field--third">
            <label for="new_password_confirm">New password again</label>
            <input id="new_password_confirm" name="new_password_confirm" type="password" autocomplete="new-password" required minlength="10">
          </div>
        </div>
        <div class="formactions">
          <button class="btn btn--accent" type="submit">Change password</button>
          <span class="hint">You stay signed in here; other devices using a token are unaffected.</span>
        </div>
      </form>
    </section>
  </div>

  <aside>
    <section class="panel">
      <h2 class="panel__title">Account</h2>
      <dl class="spec">
        <dt>Username</dt><dd class="mono"><?= e($profile['username'] ?? '') ?></dd>
        <dt>Role</dt><dd><?= e(instance_role_label($profile['role'] ?? null)) ?></dd>
        <dt>Devices</dt>
        <dd><a href="<?= e(url('/tokens')) ?>"><?= (int) $tokenCount ?> connected</a></dd>
        <?php if (!empty($profile['last_login_at'])): ?>
          <dt>Last sign-in</dt><dd class="mono" style="font-size:.8rem"><?= e(substr((string) $profile['last_login_at'], 0, 16)) ?></dd>
        <?php endif; ?>
      </dl>
    </section>
  </aside>
</div>

<?php endif; ?>
