<div class="pagehead">
  <div><span class="eyebrow"><?= e($item['library']['name']) ?></span><h1>Link separate copies</h1></div>
  <a class="btn" href="<?= e(url('/items', ['duplicate_barcode' => '1', 'library' => $item['library']['slug']])) ?>">Back to duplicates</a>
</div>
<section class="panel">
  <h2 class="panel__title"><?= e($item['title']) ?></h2>
  <p><?= e($item['platform']['name']) ?> · <?= e($item['barcode']) ?></p>
  <p>Selected entries will share a catalogue title. Each copy keeps its own condition, location, and photos.</p>
  <?php if ($candidates === []): ?>
    <p>No other editable copies on this page.</p>
  <?php else: ?>
    <form method="post" class="form" action="<?= e(url('/items/' . $item['id'] . '/copy-links')) ?>">
      <?= csrf_field() ?>
      <?php foreach ($candidates as $candidate): ?>
        <label class="checkline">
          <input type="checkbox" name="item_ids[]" value="<?= (int) $candidate['id'] ?>">
          <?php if (!empty($candidate['cover']['thumb'])): ?>
            <img src="<?= e($candidate['cover']['thumb']) ?>" width="48" height="48" loading="lazy" alt="">
          <?php endif; ?>
          <span>
            <?= e($candidate['title']) ?> · <?= e($candidate['condition_label'] ?? 'Ungraded') ?>
            <?php if (!empty($candidate['location']['name'])): ?> · <?= e($candidate['location']['name']) ?><?php endif; ?>
            <?php if (!empty($candidate['title_ref']['name'])): ?> · <?= e($candidate['title_ref']['name']) ?><?php endif; ?>
          </span>
        </label>
      <?php endforeach; ?>
      <div class="formactions"><button class="btn btn--accent" type="submit">Link selected copies</button></div>
    </form>
  <?php endif; ?>
  <div class="formactions">
    <?php if ($page > 1): ?><a href="<?= e(url('/items/' . $item['id'] . '/copy-links', ['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
    <?php if ($page < $pages): ?><a href="<?= e(url('/items/' . $item['id'] . '/copy-links', ['page' => $page + 1])) ?>">Next</a><?php endif; ?>
  </div>
</section>
