<?php /** @var array|null $report */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Bring in a collection</span>
    <h1>Import CSV</h1>
  </div>
</div>

<?php if ($report !== null): ?>
<section class="panel">
  <h2 class="panel__title"><?= $report['committed'] ? 'Imported' : 'Preview - nothing written yet' ?></h2>

  <p>
    <?= (int) $report['create_count'] ?> to create,
    <?= (int) $report['update_count'] ?> to update
    (<?= (int) $report['row_count'] ?> row<?= $report['row_count'] === 1 ? '' : 's' ?> total).
  </p>

  <?php if ($report['errors']): ?>
    <h3 style="margin-top:1rem">Errors - fix these and try again</h3>
    <ul style="margin:0">
      <?php foreach ($report['errors'] as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
    </ul>
  <?php elseif (!$report['committed']): ?>
    <p class="hint">No errors. Choose the same file again below and tick &ldquo;Actually import&rdquo; to apply this.</p>
  <?php endif; ?>

  <?php if ($report['warnings']): ?>
    <h3 style="margin-top:1rem">Worth checking</h3>
    <ul style="margin:0">
      <?php foreach ($report['warnings'] as $w): ?><li><?= e($w) ?></li><?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php if ($report['committed']): ?>
    <p style="margin-top:1rem"><a class="btn btn--accent" href="<?= e(url('/items')) ?>">Go to the collection</a></p>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Choose a file</h2>
  <form method="post" action="<?= e(url('/import')) ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>

    <div class="field" style="margin-bottom:.7rem">
      <label for="csv">CSV file</label>
      <input id="csv" name="csv" type="file" accept=".csv,text/csv" required>
      <span class="hint">Exported from this library, or a spreadsheet built to match those column headers. A row with an ID updates that entry; a row without one creates.</span>
    </div>

    <label class="checkline" style="margin-bottom:.4rem">
      <input type="checkbox" name="create_titles" value="1">
      Also create a matching title for a new entry that names none
    </label>

    <label class="checkline" style="margin-bottom:.8rem">
      <input type="checkbox" name="commit" value="1">
      Actually import - unticked previews only, nothing is written
    </label>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Run</button>
    </div>
  </form>
</section>
