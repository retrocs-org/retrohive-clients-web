<?php if ($drafts !== []): ?>
<section class="panel">
  <h2 class="panel__title">Your drafts (<?= count($drafts) ?>)</h2>
  <ul class="draft-list">
    <?php foreach ($drafts as $saved): ?>
      <?php $missing = quick_add_missing_fields($saved['fields']); ?>
      <li>
        <?php if ($saved['has_thumbnail']): ?>
          <img src="<?= e(url('/items/quick-add/thumbnail/' . $saved['id'])) ?>" width="56" height="56" loading="lazy" alt="">
        <?php endif; ?>
        <div>
          <a href="<?= e(url('/items/quick-add', ['library' => $library['slug'], 'draft' => $saved['id']])) ?>">
            <?= e($saved['fields']['title'] ?: 'Untitled draft') ?>
          </a>
          <div class="hint"><?= $missing === [] ? 'Ready to publish' : e('Needs ' . implode(', ', $missing)) ?></div>
        </div>
        <time datetime="<?= e($saved['updated_at']) ?>"><?= e(substr($saved['updated_at'], 0, 10)) ?></time>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
