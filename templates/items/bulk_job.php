<div class="pagehead"><h1>Bulk edit</h1></div>
<section class="panel">
  <?php if ($job['state'] === 'review'): ?>
    <h2 class="panel__title">Review <?= (int) $job['total'] ?> matching entries</h2>
    <ul>
      <?php foreach ($job['preview'] as $id => $title): ?>
        <li><a href="<?= e(url('/items/' . $id)) ?>"><?= e($title) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($job['total'] > count($job['preview'])): ?>
      <p class="hint">Showing the first <?= count($job['preview']) ?> entries. Changes apply to the full reviewed selection.</p>
    <?php endif; ?>
    <form class="form" method="post" action="<?= e(url('/items/bulk/jobs/' . $job['id'])) ?>">
      <?= csrf_field() ?>
      <?php partial('bulk_fields', ['locations' => $locations]); ?>
      <div class="formactions">
        <button type="submit" class="btn btn--accent">Queue changes</button>
        <button type="submit" name="action" value="discard" class="btn" formnovalidate>Discard review</button>
      </div>
    </form>
  <?php elseif ($job['state'] === 'queued'): ?>
    <h2 class="panel__title">Bulk edit queued</h2>
    <p><?= (int) $job['processed'] ?> of <?= (int) $job['total'] ?> entries processed.</p>
    <a class="btn" href="<?= e(url('/items/bulk/jobs/' . $job['id'])) ?>">Refresh progress</a>
  <?php else: ?>
    <h2 class="panel__title">Bulk edit complete</h2>
    <p><?= count(array_filter($job['results'], static fn(array $result): bool => $result['outcome'] === 'Updated')) ?>
      of <?= (int) $job['total'] ?> entries updated.</p>
    <a class="btn" href="<?= e(url('/items/bulk/jobs/' . $job['id'] . '/results.csv')) ?>">Download results (CSV)</a>
  <?php endif; ?>
  <p><a href="<?= e(url('/items')) ?>">Back to collection</a></p>
</section>
