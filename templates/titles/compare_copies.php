<?php $title = $comparison['title']; $copies = $comparison['copies']; ?>
<div class="pagehead">
  <div><span class="eyebrow"><?= e($title['name']) ?></span><h1>Compare copies</h1></div>
  <a class="btn" href="<?= e(url('/titles/' . $title['id'])) ?>">Back to catalogue title</a>
</div>
<?php if ($copies === []): ?>
  <p>No readable copies are linked to this title.</p>
<?php else: ?>
  <section class="panel copy-comparison" aria-label="Copy comparison" tabindex="0">
    <table class="table">
      <thead><tr><th scope="col">Copy</th>
        <?php foreach ($copies as $copy): ?>
          <th scope="col"><a href="<?= e(url('/items/' . $copy['id'])) ?>"><?= e($copy['title']) ?></a></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
        <tr><th scope="row">Library</th>
          <?php foreach ($copies as $copy): ?><td><?= e($copy['library']['name']) ?></td><?php endforeach; ?>
        </tr>
        <tr><th scope="row">Status</th>
          <?php foreach ($copies as $copy): ?><td><?= e($copy['status_label'] ?? '—') ?></td><?php endforeach; ?>
        </tr>
        <tr><th scope="row">Condition</th>
          <?php foreach ($copies as $copy): ?><td><?= e($copy['condition_label'] ?? 'Ungraded') ?></td><?php endforeach; ?>
        </tr>
        <tr><th scope="row">Missing parts</th>
          <?php foreach ($copies as $copy): ?>
            <td><?= e($copy['has_checklist'] ? (implode(', ', $copy['missing_parts']) ?: 'None') : 'No checklist') ?></td>
          <?php endforeach; ?>
        </tr>
        <tr><th scope="row">Location</th>
          <?php foreach ($copies as $copy): ?>
            <td><?= e($copy['location']['path'] ?? $copy['location']['name'] ?? 'No location') ?></td>
          <?php endforeach; ?>
        </tr>
        <tr><th scope="row">Photos</th>
          <?php foreach ($copies as $copy): ?>
            <td>
              <?php foreach ($copy['photos'] as $image): ?>
                <a href="<?= e($image['urls']['display']) ?>" data-full="<?= e($image['urls']['original']) ?>">
                  <img src="<?= e($image['urls']['thumb']) ?>" width="64" height="64" loading="lazy"
                    alt="<?= e($image['caption'] ?? ('Photo of ' . $copy['title'])) ?>">
                </a>
              <?php endforeach; ?>
              <?php if ($copy['photos'] === []): ?>No photos<?php endif; ?>
              <?php if ($copy['image_count'] > count($copy['photos'])): ?>
                <a href="<?= e(url('/items/' . $copy['id'] . '/photos')) ?>">All <?= (int) $copy['image_count'] ?> photos</a>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
        <tr><th scope="row">Title link</th>
          <?php foreach ($copies as $copy): ?>
            <td><?php if ($copy['can_edit']): ?>
              <a class="btn btn--sm" href="<?= e(url('/items/' . $copy['id'] . '/copy-unlink')) ?>">Unlink copy</a>
            <?php endif; ?></td>
          <?php endforeach; ?>
        </tr>
      </tbody>
    </table>
  </section>
  <?php if ($comparison['pages'] > 1): ?>
    <nav class="formactions" aria-label="Comparison pages">
      <?php if ($comparison['page'] > 1): ?>
        <a class="btn" href="<?= e(url('/titles/' . $title['id'] . '/copies', ['page' => $comparison['page'] - 1])) ?>">Previous</a>
      <?php endif; ?>
      <span>Page <?= (int) $comparison['page'] ?> of <?= (int) $comparison['pages'] ?></span>
      <?php if ($comparison['page'] < $comparison['pages']): ?>
        <a class="btn" href="<?= e(url('/titles/' . $title['id'] . '/copies', ['page' => $comparison['page'] + 1])) ?>">Next</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
