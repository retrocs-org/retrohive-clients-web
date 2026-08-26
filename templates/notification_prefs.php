<?php /** @var array $prefs @var bool $mailEnabled */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Your account</span>
    <h1>Notification settings</h1>
  </div>
</div>

<?php if (!$prefs): ?>
  <div class="empty"><h2>Could not load settings</h2></div>
<?php else: ?>
<section class="panel">
  <form method="post" action="<?= e(url('/profile/notifications')) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="_kinds" value="<?= e(implode(',', array_column($prefs, 'kind'))) ?>">

    <table class="table">
      <thead>
        <tr>
          <th>Notice</th>
          <th style="text-align:center;width:6rem">In app</th>
          <th style="text-align:center;width:6rem">By mail<?php if (!$mailEnabled): ?><br><span class="hint">(mail not set up)</span><?php endif; ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($prefs as $p): ?>
          <tr>
            <td>
              <?= e($p['label']) ?>
              <?php if (!empty($p['description'])): ?><span class="hint" style="display:block"><?= e($p['description']) ?></span><?php endif; ?>
            </td>
            <td style="text-align:center">
              <input type="checkbox" name="in_app[<?= e($p['kind']) ?>]" value="1" <?= $p['in_app'] ? 'checked' : '' ?>>
            </td>
            <td style="text-align:center">
              <input type="checkbox" name="by_mail[<?= e($p['kind']) ?>]" value="1" <?= $p['by_mail'] ? 'checked' : '' ?> <?= $mailEnabled ? '' : 'disabled' ?>>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Save</button>
    </div>
  </form>
</section>

<section class="panel">
  <h2>Push notifications</h2>
  <p class="hint">Receive RetroHive notifications in your browser, even when the tab is closed.</p>
  <div data-push-settings></div>
</section>
<?php endif; ?>
