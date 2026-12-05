<?php /** @var array $title */ ?>

<div class="titleblock" style="--spine: var(--accent-2)">
  <span class="eyebrow"><?= e($title['platform']['name'] ?? 'Unknown platform') ?></span>
  <h1><?= e($title['name']) ?></h1>
  <?php if (!empty($title['subtitle'])): ?>
    <p class="sub"><?= e($title['subtitle']) ?></p>
  <?php endif; ?>
  <p class="sub mono" style="font-size:.85rem">
    <?php if ($title['developer']): ?><?= e($title['developer']) ?><?php endif; ?>
    <?php if ($title['publisher'] && $title['publisher'] !== $title['developer']): ?>
      · published by <?= e($title['publisher']) ?>
    <?php endif; ?>
    <?php if ($title['release_year']): ?> · <?= (int) $title['release_year'] ?><?php endif; ?>
  </p>
  <p>
    <?php if ($title['external_url']): ?>
      <a class="chip" href="<?= e($title['external_url']) ?>" target="_blank" rel="noopener noreferrer external">External link</a>
    <?php endif; ?>
    <a class="btn btn--sm" href="<?= e(url('/titles/' . (int) $title['id'] . '/edit')) ?>">Edit</a>
  </p>
</div>

<?php if ($title['synopsis']): ?>
  <section class="panel"><div class="notes"><?= e($title['synopsis']) ?></div></section>
<?php endif; ?>

<?php
/*
 * The copies on the shelf.
 *
 * This said the list was "part of the items conversion, not yet done" and would
 * need a second, unscoped request. It does not: `GET /items?title_id=` is a
 * documented filter and is scoped by the same library rules as every other item
 * read. The note was written before that filter existed and outlived it.
 */
$copies = $copies ?? null;
?>
<section class="panel">
  <h2 class="panel__title">Copies on the shelf</h2>
  <p><a class="btn btn--sm" href="<?= e(url('/titles/' . (int) $title['id'] . '/copies')) ?>">Compare copies</a></p>

  <?php if ($copies === null): ?>
    <p class="hint">Could not read the copies.</p>
  <?php elseif ($copies === []): ?>
    <p class="hint">
      Nothing on file points at this title yet.
      <?php // A title with no copies is ordinary - it is what a metadata lookup
            // leaves behind before anybody catalogues the box. ?>
    </p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Entry</th><th>Platform</th><th>Condition</th><th>Status</th><th>Where</th></tr>
      </thead>
      <tbody>
        <?php foreach ($copies as $c): ?>
        <tr>
          <td><a href="<?= e(url('/items/' . (int) $c['id'])) ?>"><?= e($c['title']) ?></a></td>
          <td><?= e($c['platform']['name'] ?? '—') ?></td>
          <td><?= e($c['condition_label'] ?? $c['condition'] ?? '—') ?></td>
          <td><?= e($c['status_label'] ?? $c['status'] ?? '—') ?></td>
          <td class="hint"><?= e($c['location']['path'] ?? $c['location']['name'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
