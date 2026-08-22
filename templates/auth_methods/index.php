<?php /** @var array $methods */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Authentication</h1>
  </div>
  <div class="pagehead__actions"><a class="btn btn--accent" href="<?= e(url('/auth-methods/new')) ?>">Add a directory</a></div>
</div>

<?php partial('admin_tabs', ['currentPage' => 'auth']) ?>

<section class="panel">
  <table class="table">
    <thead><tr><th>Name</th><th>Type</th><th>Accounts</th><th></th><th></th></tr></thead>
    <tbody>
      <?php foreach ($methods as $m): ?>
        <tr>
          <td>
            <?php if (empty($m['is_protected'])): ?>
              <a href="<?= e(url('/auth-methods/' . (int) $m['id'] . '/edit')) ?>"><?= e($m['name']) ?></a>
            <?php else: ?>
              <?= e($m['name']) ?> <span class="hint">(built in)</span>
            <?php endif; ?>
          </td>
          <td class="mono"><?= e(strtoupper($m['type'])) ?></td>
          <td><?= (int) $m['user_count'] ?></td>
          <td>
            <?php if (empty($m['is_protected'])): ?>
            <form method="post" action="<?= e(url('/auth-methods/' . (int) $m['id'])) ?>" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="is_enabled" value="<?= $m['is_enabled'] ? '0' : '1' ?>">
              <button class="btn btn--sm" type="submit"><?= $m['is_enabled'] ? 'Enabled' : 'Disabled' ?></button>
            </form>
            <?php else: ?>
              <span class="hint">Always enabled</span>
            <?php endif; ?>
          </td>
          <td style="width:1%">
            <?php if (empty($m['is_protected'])): ?>
            <form method="post" action="<?= e(url('/auth-methods/' . (int) $m['id'])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <button class="btn btn--sm" type="submit" data-confirm="Remove <?= e($m['name']) ?>? Accounts must not still use it.">Remove</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
