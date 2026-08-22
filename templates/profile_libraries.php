<?php /** @var string $tab @var array $mine @var array $invites @var array $ownerOffers @var array $joinable */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Your account</span>
    <h1>Libraries</h1>
  </div>
</div>

<nav class="tabs" aria-label="Library access">
  <a href="<?= e(url('/profile/access')) ?>"
     class="tabs__tab <?= $tab === 'access' ? 'is-current' : '' ?>">
    You have access <span class="hint">· <?= count($mine) ?></span>
  </a>
  <a href="<?= e(url('/profile/access', ['tab' => 'invites'])) ?>"
     class="tabs__tab <?= $tab === 'invites' ? 'is-current' : '' ?>">
    Invitations <span class="hint">· <?= count($invites) + count($ownerOffers) ?></span>
  </a>
  <a href="<?= e(url('/profile/access', ['tab' => 'public'])) ?>"
     class="tabs__tab <?= $tab === 'public' ? 'is-current' : '' ?>">
    Open to join <span class="hint">· <?= count($joinable) ?></span>
  </a>
</nav>

<?php if ($tab === 'invites'): ?>
<section class="panel">
  <h2 class="panel__title">Waiting on you</h2>

  <?php foreach ($ownerOffers as $off): $lib = $off['library']; ?>
    <div class="noterow is-unread" style="margin-bottom:.6rem">
      <div class="noterow__text">
        <strong><?= e($lib['name']) ?></strong> — ownership offered
        <?php if (!empty($off['offered_by'])): ?>
          by <?= e((string) $off['offered_by']) ?>
        <?php endif; ?>
        <div class="hint" style="margin-top:.25rem">
          Accepting makes you responsible for this library. The current owner stays on
          as a Library Admin.
        </div>
      </div>
      <div class="noterow__actions">
        <form method="post" action="<?= e(url('/libraries/' . (int) $lib['id'] . '/ownership/accept')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--sm btn--accent" type="submit">Take it on</button>
        </form>
        <form method="post" action="<?= e(url('/libraries/' . (int) $lib['id'] . '/ownership/decline')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--sm" type="submit">Decline</button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($invites === [] && $ownerOffers === []): ?>
    <p class="lede" style="margin:0">
      No invitations. When somebody invites you to a library it waits here until you
      answer — it grants nothing before that.
    </p>
  <?php elseif ($invites !== []): ?>
    <table class="table">
      <thead><tr><th>Library</th><th>You would be</th><th>Invited by</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($invites as $inv): $lib = $inv['library']; ?>
        <tr>
          <td>
            <span class="spine" style="background:<?= e($lib['color']) ?>"></span>
            <strong><?= e($lib['name']) ?></strong>
            <?php if (!empty($lib['description'])): ?>
              <br><span class="hint"><?= e((string) $lib['description']) ?></span>
            <?php endif; ?>
          </td>
          <td><?= e($inv['access_label']) ?></td>
          <td><?= e((string) ($inv['invited_by'] ?? 'an administrator')) ?></td>
          <td style="text-align:right;white-space:nowrap">
            <form method="post" action="<?= e(url('/libraries/' . (int) $lib['id'] . '/invite/accept')) ?>" style="display:inline">
              <?= csrf_field() ?>
              <button class="btn btn--sm btn--accent" type="submit">Accept</button>
            </form>
            <form method="post" action="<?= e(url('/libraries/' . (int) $lib['id'] . '/invite/decline')) ?>" style="display:inline">
              <?= csrf_field() ?>
              <button class="btn btn--sm" type="submit">Decline</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($tab === 'access'): ?>
<section class="panel">
  <h2 class="panel__title">Yours, and the ones you have been let into</h2>
  <?php if ($mine === []): ?>
    <p class="lede" style="margin:0">None yet.</p>
  <?php else: ?>
  <table class="table">
    <thead><tr><th>Name</th><th>Your access</th><th>Members</th><th>Entries</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($mine as $l): ?>
      <tr>
        <td>
          <span style="display:inline-block;width:8px;height:14px;border-radius:1px;vertical-align:-2px;margin-right:.5rem;background:<?= e($l['color']) ?>"></span>
          <?= e($l['name']) ?>
          <?php if ($l['public_read'] || $l['public_write']): ?>
            <span class="chip" style="margin-left:.4rem">shared</span>
          <?php endif; ?>
          <?php if (!empty($l['description'])): ?>
            <br><span class="hint"><?= e(truncate((string) $l['description'], 70)) ?></span>
          <?php endif; ?>
        </td>
        <td><?= e($l['access_label']) ?></td>
        <td class="num"><?= (int) $l['member_count'] ?></td>
        <td class="num"><?= (int) ($l['item_count'] ?? 0) ?></td>
        <td style="text-align:right">
          <?php
          // Two destinations for two different jobs, matching the real
          // app's own split. "Manage members" opens the inline panel
          // below, on this same page - invite, remove, and (for the
          // owner) delete the library outright. "Edit" goes to the
          // fuller library editor - settings, structure sync - which
          // stays owner-or-instance-administrator only, the same as
          // before.
          $canManage = in_array((string) $l['access'], ['admin', 'owner'], true) || is_admin();
          $canEdit   = $l['access'] === 'owner' || is_admin();
          ?>
          <?php if ($canManage): ?>
            <a class="btn btn--sm" href="<?= e(url('/profile/access', ['edit' => (int) $l['id']])) ?>">Manage members</a>
          <?php endif; ?>
          <?php if ($canEdit): ?>
            <a class="btn btn--sm" href="<?= e(url('/libraries/' . (int) $l['id'] . '/edit')) ?>">Edit</a>
          <?php endif; ?>
          <?php $canLeave = !$l['is_personal'] && $l['access'] !== 'owner'; ?>
          <?php if ($canLeave): ?>
            <form method="post" style="display:inline"
                  action="<?= e(url('/libraries/' . (int) $l['id'] . '/leave')) ?>">
              <?= csrf_field() ?>
              <button class="btn btn--sm" type="submit">Leave</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($tab === 'public'): ?>
<section class="panel">
  <h2 class="panel__title">Open to join</h2>
  <?php if ($joinable === []): ?>
    <p class="lede" style="margin:0">Nothing published that you have not already joined.</p>
  <?php else: ?>
  <p class="lede" style="font-size:.9rem;margin-top:0">
    Shared libraries anybody signed in may read. Joining puts one in your library
    switcher; you can leave again at any time, and nothing you added goes with you.
  </p>
  <table class="table">
    <thead><tr><th>Library</th><th>You would get</th><th>Entries</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($joinable as $l): ?>
        <tr>
          <td>
            <span class="spine" style="background:<?= e($l['color']) ?>"></span>
            <strong><?= e($l['name']) ?></strong>
            <?php if (!empty($l['description'])): ?>
              <br><span class="hint"><?= e((string) $l['description']) ?></span>
            <?php endif; ?>
          </td>
          <td><?= e($l['would_get']) ?></td>
          <td><?= (int) ($l['item_count'] ?? 0) ?></td>
          <td>
            <form method="post" action="<?= e(url('/libraries/' . (int) $l['id'] . '/join')) ?>">
              <?= csrf_field() ?>
              <button class="btn btn--sm btn--accent" type="submit">Join</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($editing): ?>
<section class="panel" style="margin-top:1rem">
  <h2 class="panel__title">Who is in <?= e($editing['name']) ?></h2>
  <table class="table">
    <thead><tr><th>Person</th><th>Access</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($members as $m): ?>
      <tr>
        <td>
          <?= e($m['display_name'] ?: $m['username']) ?>
          <?php if ((string) $m['access'] === 'owner'): ?>
            <span class="chip" style="margin-left:.3rem">owner</span>
          <?php endif; ?>
        </td>
        <td>
          <?= e(access_label((string) $m['access'])) ?><?=
            (string) $m['status'] === 'accepted' ? '' : ', ' . e((string) $m['status']) ?>
        </td>
        <td style="text-align:right">
          <?php if ((string) $m['access'] !== 'owner'): ?>
            <form method="post" action="<?= e(url('/profile/access/members/' . (int) $editing['id'] . '/' . (int) $m['user_id'])) ?>"
                  data-confirm="Remove <?= e($m['username']) ?> from this library?">
              <?= csrf_field() ?>
              <button class="btn btn--sm btn--danger" type="submit">Remove</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <form method="post" action="<?= e(url('/profile/access/members/' . (int) $editing['id'])) ?>" style="margin-top:1rem">
    <?= csrf_field() ?>
    <div class="formgrid">
      <div class="field field--third">
        <label for="user_id">Add somebody</label>
        <select id="user_id" name="user_id" required>
          <?php foreach ($accounts as $a): ?>
            <option value="<?= (int) $a['id'] ?>"><?= e($a['display_name'] ?: $a['username']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--third">
        <label for="access">As</label>
        <select id="access" name="access">
          <?php foreach (['viewer', 'contributor', 'editor', 'curator', 'admin'] as $lvl): ?>
            <option value="<?= e($lvl) ?>"><?= e(access_label($lvl)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Invite</button>
      <span class="hint">
        Nothing changes until they accept - an invitation grants no access on its own.
      </span>
    </div>
  </form>
</section>

<?php if ((string) ($editing['access'] ?? '') === 'owner' && empty($editing['is_personal'])): ?>
<section class="panel" style="margin-top:1rem;border-left:4px solid var(--bad)">
  <h2 class="panel__title">Delete this library</h2>
  <p style="margin-top:0;font-size:.9rem;color:var(--dim)">
    Only possible once it is empty. Deleting a library should never be a way to
    lose a collection by accident.
  </p>
  <form method="post" action="<?= e(url('/profile/access/delete/' . (int) $editing['id'])) ?>"
        data-confirm="Delete <?= e($editing['name']) ?>?">
    <?= csrf_field() ?>
    <button class="btn btn--danger btn--sm" type="submit">Delete library</button>
  </form>
</section>
<?php endif; ?>
<?php endif; ?>
