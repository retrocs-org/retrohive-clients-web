<div class="pagehead"><h1>Bulk edit history</h1></div>
<?php if ($worker !== null):
    $stateLabel = [
        'healthy' => 'Healthy', 'running' => 'Running', 'stalled' => 'Queue stalled',
        'failed' => 'Last run failed', 'never_run' => 'Never run',
    ][$worker['state']] ?? 'Unknown';
?>
<section class="panel">
  <h2 class="panel__title">Bulk worker · <?= e($stateLabel) ?></h2>
  <dl>
    <dt>Last started</dt>
    <dd><?= e($worker['last_started_at'] === null ? 'Never' : str_replace(['T', 'Z'], [' ', ' UTC'], $worker['last_started_at'])) ?></dd>
    <dt>Last successful run</dt>
    <dd><?= e($worker['last_completed_at'] === null ? 'Never' : str_replace(['T', 'Z'], [' ', ' UTC'], $worker['last_completed_at'])) ?></dd>
    <dt>Jobs waiting</dt><dd><?= (int) $worker['waiting'] ?></dd>
    <?php if ($worker['oldest_wait_seconds'] !== null): ?>
      <?php $age = (int) $worker['oldest_wait_seconds']; ?>
      <dt>Oldest queued job</dt>
      <dd><?= $age < 60 ? 'Less than one minute' : intdiv($age, 60) . ' min' ?></dd>
    <?php endif; ?>
  </dl>
  <?php if (in_array($worker['state'], ['stalled', 'failed', 'never_run'], true)): ?>
    <p>Check that the Core Engine scheduler is running <code>php bin/bulk-edits.php</code> and review its logs.</p>
  <?php endif; ?>
</section>
<?php endif; ?>
<section class="panel">
  <?php if ($jobs === []): ?><p>There are no bulk edits yet.</p><?php endif; ?>
  <ul>
    <?php foreach ($jobs as $job): ?>
      <li><a href="<?= e(url('/items/bulk/jobs/' . $job['id'])) ?>">Bulk edit <?= (int) $job['id'] ?></a>
        · <?= e(ucfirst($job['state'])) ?> · <?= e($job['created_at']) ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <p><a href="<?= e(url('/items')) ?>">Back to collection</a></p>
</section>
