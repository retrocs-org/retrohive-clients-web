<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Print QR labels · RetroHive</title>
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/labels.css')) ?>">
  <script defer src="<?= e(asset_url('/assets/vendor/qrcode-generator/qrcode.js')) ?>"></script>
  <script defer src="<?= e(asset_url('/assets/js/labels.js')) ?>"></script>
</head>
<body>
  <header class="controls">
    <a href="<?= e(url($back)) ?>">Back to <?= $itemId === null ? 'locations' : 'item' ?></a>
    <h1>Print QR labels</h1>
    <?php if (!$single): ?>
      <form method="get" action="<?= e(url('/labels')) ?>">
        <label>Find shelves or items <input name="q" value="<?= e($search) ?>"></label>
        <button>Search</button>
      </form>
    <?php endif; ?>
    <?php if (array_filter(array_column($labels, 'web')) !== []): ?>
      <label><input id="web-shelf-codes" type="checkbox"> Open shelf inventory in a phone browser</label>
    <?php endif; ?>
    <p>Print at actual size, or choose Save as PDF in the print dialog.</p>
    <button type="button" id="print-labels" disabled>Print selected labels</button>
    <noscript><p>Enable JavaScript to generate and print the QR labels.</p></noscript>
  </header>
  <?php if ($labels === []): ?><p>No labels match your search.</p><?php endif; ?>
  <main class="label-sheet">
    <?php foreach ($labels as $label): ?>
      <article class="label" data-code="<?= e($label['code']) ?>"
        <?php if (isset($label['web'])): ?>data-web="<?= e($label['web']) ?>"<?php endif; ?>>
        <label class="selector"><input type="checkbox" class="label-selected" <?= $single ? 'checked' : '' ?>> Include in printout</label>
        <canvas aria-label="RetroHive QR code"></canvas>
        <div><strong><?= e($label['title']) ?></strong><small><?= e($label['detail']) ?></small></div>
      </article>
    <?php endforeach; ?>
  </main>
</body>
</html>
