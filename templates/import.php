<div class="pagehead">
  <h1>Import CSV</h1>
</div>

<?php if ($batch !== null):
    $report = $batch['report'];
    $stage = $batch['stage'];
    $canApply = $stage === 'confirm' && $report['errors'] === [] && $report['row_count'] > 0;
?>
<section class="panel">
  <h2 class="panel__title"><?= e(match ($stage) {
      'review' => 'Review import', 'confirm' => 'Confirm import',
      default => $report['committed'] ? 'Import complete' : 'Import could not be applied',
  }) ?></h2>
  <p><?= (int) $report['create_count'] ?> <?= $report['committed'] ? 'created' : 'to create' ?>,
     <?= (int) $report['update_count'] ?> <?= $report['committed'] ? 'updated' : 'to update' ?>,
     <?= count($batch['excluded']) ?> skipped.</p>

  <?php if ($stage !== 'result'): ?>
    <details>
      <summary>CSV records</summary>
      <table class="table">
        <thead><tr><th>Record</th><th>Title</th><th>Existing ID</th><th>Review status</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($batch['rows'], 0, 100, true) as $record => $row):
              if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) continue;
              $title = import_cell($row, $batch['columns'], 'title');
              $id = import_cell($row, $batch['columns'], 'id');
              $status = isset($batch['excluded'][$record]) ? 'Skipped'
                  : (isset($batch['issues'][$record]['errors']) ? 'Needs correction'
                  : (isset($batch['issues'][$record]) ? 'Review needed' : (($batch['review'][$record]['mode'] ?? ($id === '' ? 'create' : 'update')) === 'create' ? 'Create' : 'Update')));
          ?>
            <tr><td><?= (int) $record ?></td><td><?= e($title) ?></td>
              <td><?= e($id) ?></td><td><?= e($status) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (count($batch['rows']) > 100): ?><p>Showing the first 100 CSV records. The review below covers the whole batch.</p><?php endif; ?>
    </details>
  <?php endif; ?>

  <?php if ($stage === 'review'): ?>
    <p>Review possible duplicates and select any records you want to skip. An unselected duplicate will be included in the import.</p>
    <?php if ($batch['issues'] !== []): ?>
      <form method="post" action="<?= e(url('/import/review.csv')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($batch['token']) ?>">
        <button class="btn btn--sm">Download review issues (CSV)</button>
      </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/import/review')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($batch['token']) ?>">
      <?php foreach ($batch['issues'] as $record => $types): ?>
        <label class="checkline">
          <input type="checkbox" name="skip[]" value="<?= (int) $record ?>">
          <span>Skip record <?= (int) $record ?> ·
            <?= e(import_cell($batch['rows'][$record], $batch['columns'], 'title') ?: 'Untitled') ?>
            <br><small><?= e(implode(' ', array_merge(...array_values($types)))) ?></small>
          </span>
        </label>
        <?php $matches = $batch['review'][$record]['matches'] ?? []; ?>
        <?php if ($matches !== []): ?>
          <fieldset>
            <legend>Record <?= (int) $record ?> · Duplicate matches</legend>
            <label class="checkline">
              <input type="radio" name="match[<?= (int) $record ?>]" value="" checked> Keep both
            </label>
            <?php foreach ($matches as $match): ?>
              <div>
                <label class="checkline">
                  <input type="radio" name="match[<?= (int) $record ?>]" value="<?= (int) $match['id'] ?>">
                  <?php if (!empty($match['thumbnail'])): ?>
                    <img width="48" height="48" loading="lazy" src="<?= e($match['thumbnail']) ?>" alt="">
                  <?php endif; ?>
                  Update <?= e($match['title']) ?> · <?= e($match['platform']) ?>
                  <?php if ($match['barcode'] !== null): ?> · <?= e($match['barcode']) ?><?php endif; ?>
                </label>
                <?php partial('import_changes', ['changes' => $match['changes']]); ?>
              </div>
            <?php endforeach; ?>
          </fieldset>
        <?php endif; ?>
      <?php endforeach; ?>
      <input type="hidden" name="review_complete" value="1">
      <button class="btn btn--accent" type="submit">Review selected import</button>
    </form>
  <?php endif; ?>

  <?php if ($stage === 'confirm' && $report['warnings'] !== []): ?>
    <h3>Warnings for included records</h3>
    <ul><?php foreach ($report['warnings'] as $warning): ?><li><?= e($warning) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>

  <?php if ($report['errors'] !== []): ?>
    <h3>Validation errors</h3>
    <ul><?php foreach ($report['errors'] as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>

  <?php if ($stage === 'confirm'): ?>
    <?php foreach ($batch['review'] as $record => $row): ?>
      <?php if ($row['mode'] === 'update' && $row['changes'] !== []): ?>
        <details><summary>Record <?= (int) $record ?> · Changes to item <?= (int) $row['id'] ?></summary>
          <?php partial('import_changes', ['changes' => $row['changes']]); ?>
        </details>
      <?php endif; ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($canApply): ?>
    <form method="post" action="<?= e(url('/import/apply')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($batch['token']) ?>">
      <?php foreach ($report['stale_records'] ?? [] as $record): ?>
        <fieldset>
          <legend>Changed record <?= (int) $record ?> · <?= e(import_cell($batch['rows'][$record], $batch['columns'], 'title')) ?></legend>
          <?php $current = $batch['review'][$record] ?? []; ?>
          <?php if (($current['mode'] ?? '') === 'create'): ?>
            <p>This record now creates a new entry. Check the warnings above for possible duplicates.</p>
          <?php else: ?>
            <?php partial('import_changes', ['changes' => $current['changes'] ?? []]); ?>
          <?php endif; ?>
          <label class="checkline">
            <input type="checkbox" required name="acknowledge[]" value="<?= (int) $record ?>"> I reviewed this record again
          </label>
        </fieldset>
      <?php endforeach; ?>
      <?php if ($batch['titles']): ?><p>Matching titles will be created during import.</p><?php endif; ?>
      <button class="btn btn--accent" type="submit">Import reviewed CSV</button>
    </form>
  <?php elseif ($stage === 'result' && $report['committed']): ?>
    <p><a class="btn btn--accent" href="<?= e(url('/items')) ?>">Go to collection</a></p>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Choose a file</h2>
  <form method="post" action="<?= e(url('/import')) ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label for="csv">CSV file</label>
      <input id="csv" name="csv" type="file" accept=".csv,text/csv" required>
      <span class="hint">Use the library export headers. A row with an existing ID updates that entry. A row without an ID creates one.</span>
    </div>
    <label class="checkline">
      <input type="checkbox" name="create_titles" value="1">
      Create matching catalogue titles during import
    </label>
    <div class="formactions"><button class="btn btn--accent" type="submit">Preview CSV</button></div>
  </form>
</section>
