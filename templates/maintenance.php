<?php /** @var array $jobs */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Instance Status</h1>
  </div>
</div>

<?php if (!$jobs): ?>
  <div class="empty"><h2>Could not load</h2></div>
<?php else: ?>
<?php foreach ($jobs as $j): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e($j['label']) ?></h2>
    <p class="hint"><?= e($j['blurb']) ?></p>
    <p>
      <?= (int) $j['count'] > 0 ? '⚠ ' : '✓ ' ?><?= e($j['message'] ?: ($j['count'] > 0 ? (int) $j['count'] . ' found.' : 'Nothing found.')) ?>
    </p>
    <?php if ($j['rows']): ?>
      <ul style="margin:.4rem 0">
        <?php foreach (array_slice($j['rows'], 0, 10) as $r): ?>
          <li class="hint"><?= e(is_array($r) ? implode(' — ', $r) : (string) $r) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($j['repairable'] && (int) $j['count'] > 0): ?>
      <form method="post" action="<?= e(url('/admin/maintenance')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="job" value="<?= e($j['job']) ?>">
        <button class="btn btn--accent" type="submit"
                data-confirm="Run &quot;<?= e($j['repair_label'] ?: $j['label']) ?>&quot;?">
          <?= e($j['repair_label'] ?: 'Repair') ?>
        </button>
      </form>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php endif; ?>
