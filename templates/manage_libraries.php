<?php /** @var array $libraries @var bool $hasShared @var array $users @var int|null $manageId */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Instance Libraries</h1>
  </div>
  <?php if (!$hasShared): ?>
  <div class="pagehead__actions">
    <form method="post" action="<?= e(url('/admin/libraries/example')) ?>">
      <?= csrf_field() ?>
      <button class="btn btn--accent" type="submit">Create a shared example library</button>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php if (!$hasShared): ?>
  <section class="panel">
    <p class="hint" style="margin:0">
      No shared library on this instance yet. Creating one adds a real, separate library -
      "The club shelf" - with examples across hardware, software, video, and audio, so there's
      something to look at without touching anyone's own personal shelf. Publish it or invite
      people to it afterward from its own edit page, or leave it as it is.
    </p>
  </section>
<?php endif; ?>

<?php if (!$libraries): ?>
  <div class="empty"><h2>No shared libraries yet</h2><p>Personal libraries aren't managed from here.</p></div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead><tr><th>Name</th><th>Owner</th><th>Kind</th><th>Entries</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($libraries as $l): ?>
        <tr>
          <td>
            <a href="<?= e(url('/libraries/' . (int) $l['id'] . '/edit')) ?>"><?= e($l['name']) ?></a>
            <?php if (!empty($l['is_default'])): ?><span class="hint">(default)</span><?php endif; ?>
          </td>
          <?php
          // A library with no owner is not the same as one whose owner has no
          // display name. It happens when an account is removed: its personal
          // shelf goes, and everything else it owned is left standing for
          // somebody to take on. A dash says nothing about that, and Force
          // ownership below is exactly the thing to do about it.
          $ownerless = empty($l['owner']['id']);
          ?>
          <td class="hint">
            <?php if ($ownerless): ?>
              <span style="color:var(--warn)">No owner</span>
            <?php else: ?>
              <?= e($l['owner']['name'] ?? '—') ?>
            <?php endif; ?>
          </td>
          <td><?= e(ucfirst($l['kind'])) ?></td>
          <td><?= (int) $l['item_count'] ?></td>
          <td><?= $l['is_active'] ? 'Active' : '<span class="hint">Disabled</span>' ?></td>
          <td style="text-align:right;white-space:nowrap">
            <form method="post" action="<?= e(url('/admin/libraries/' . (int) $l['id'] . '/toggle')) ?>" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="is_active" value="<?= $l['is_active'] ? '0' : '1' ?>">
              <button class="btn btn--sm" type="submit"><?= $l['is_active'] ? 'Disable' : 'Enable' ?></button>
            </form>
            <a class="btn btn--sm" href="<?= e(url('/admin/libraries', ['manage' => (int) $l['id']])) ?>">Manage</a>
          </td>
        </tr>
        <?php if ($manageId === (int) $l['id']): ?>
        <tr>
          <td colspan="6">
            <div class="cols cols--2" style="margin:.6rem 0">
              <form method="post" action="<?= e(url('/admin/libraries/' . (int) $l['id'] . '/owner')) ?>" class="panel">
                <?= csrf_field() ?>
                <h3 class="panel__title">Force ownership</h3>
                <div class="field" style="margin-bottom:.6rem">
                  <label for="new-owner-<?= (int) $l['id'] ?>">New owner</label>
                  <select id="new-owner-<?= (int) $l['id'] ?>" name="user_id" required>
                    <option value="">Pick an account</option>
                    <?php foreach ($users as $u): ?>
                      <?php // The username too: handing a library to the wrong
                            // account is not something to leave resting on two
                            // people having chosen different display names. ?>
                      <option value="<?= (int) $u['id'] ?>">
                        <?= e($u['display_name'] ?: $u['username']) ?> (<?= e($u['username']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button class="btn btn--accent btn--sm" type="submit"
                        data-confirm="Hand &quot;<?= e($l['name']) ?>&quot; to this account? They become its owner immediately, without an offer to accept.">
                  Force ownership
                </button>
              </form>

              <form method="post" action="<?= e(url('/admin/libraries/' . (int) $l['id'] . '/purge')) ?>" class="panel">
                <?= csrf_field() ?>
                <h3 class="panel__title">Delete entirely</h3>
                <div class="field" style="margin-bottom:.6rem">
                  <label for="confirm-name-<?= (int) $l['id'] ?>">Type "<?= e($l['name']) ?>" to confirm</label>
                  <input id="confirm-name-<?= (int) $l['id'] ?>" name="confirm_name" required placeholder="<?= e($l['name']) ?>">
                </div>
                <button class="btn btn--sm btn--danger" type="submit"
                        data-confirm="This is permanent. Delete &quot;<?= e($l['name']) ?>&quot; and everything in it?">
                  Delete entirely
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endif; ?>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
