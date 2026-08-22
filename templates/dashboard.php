<?php /** @var array|null $stats @var array $recent @var array $topRated @var array $tabLibs @var string $tabCurrent */
$owned = (int) ($stats['owned'] ?? 0);
$byLibrary = $stats['by_library'] ?? [];
$byPlatform = $stats['by_platform'] ?? [];
$maxLibrary = max(1, (int) max(array_column($byLibrary, 'count') ?: [1]));
$maxPlatform = max(1, (int) max(array_column($byPlatform, 'count') ?: [1]));
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Collection overview</span>
    <h1><?= e(config('app_name') ?: 'RetroHive') ?></h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn" href="<?= e(url('/items', ['sort' => 'added'])) ?>">Recently added</a>
    <a class="btn" href="<?= e(url('/items', ['photos' => 'none'])) ?>">Missing photos</a>
  </div>
</div>

<?php if (count($tabLibs) > 1): ?>
  <nav class="tabs" aria-label="Which library">
    <a href="<?= e(url('/')) ?>" class="tabs__tab <?= $tabCurrent === '' ? 'is-current' : '' ?>">Everything</a>
    <?php foreach ($tabLibs as $tl): ?>
      <a href="<?= e(url('/', ['library' => (string) $tl['slug']])) ?>"
         class="tabs__tab <?= $tabCurrent === (string) $tl['slug'] ? 'is-current' : '' ?>"><?= e((string) $tl['name']) ?></a>
    <?php endforeach; ?>
  </nav>
<?php endif; ?>

<?php if ($stats === null): ?>
  <div class="empty">
    <h2>Could not load the overview</h2>
    <p>The server did not answer. Try again in a moment.</p>
  </div>
<?php elseif ($owned === 0 && (int) ($stats['items'] ?? 0) === 0): ?>
  <div class="empty">
    <h2><?= $tabCurrent === '' ? 'The shelf is empty' : 'Nothing on this shelf yet' ?></h2>
    <p>
      Add your first title and the catalogue starts building itself: counts per
      library, ratings, decade spread and the list of studios.
    </p>
    <a class="btn btn--accent" href="<?= e(url('/items/new')) ?>">Add the first title</a>
  </div>
<?php else: ?>

<div class="stats">
  <div class="stat">
    <span class="stat__n"><?= $owned ?></span>
    <span class="stat__label">Titles owned</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= count($byLibrary) ?></span>
    <span class="stat__label"><?= count($byLibrary) === 1 ? 'Library' : 'Libraries' ?></span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= (int) ($stats['photos'] ?? 0) ?></span>
    <span class="stat__label">Packaging photos</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= $stats['average_rating'] !== null ? number_format((float) $stats['average_rating'], 1) : '—' ?></span>
    <span class="stat__label">Average rating</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= $stats['year_range']['from'] !== null ? (int) $stats['year_range']['from'] . '–' . (int) $stats['year_range']['to'] : '—' ?></span>
    <span class="stat__label">Years covered</span>
  </div>
  <?php if (!empty($stats['total_value'])): ?>
  <div class="stat">
    <span class="stat__n" style="font-size:1.3rem"><?= number_format((float) $stats['total_value'], 0) ?> <?= e($stats['currency'] ?? '') ?></span>
    <span class="stat__label">Estimated value</span>
  </div>
  <?php endif; ?>
  <?php if (!empty($stats['total_spend'])): ?>
  <div class="stat">
    <span class="stat__n" style="font-size:1.3rem"><?= number_format((float) $stats['total_spend'], 0) ?> <?= e($stats['currency'] ?? '') ?></span>
    <span class="stat__label">Spent acquiring</span>
  </div>
  <?php endif; ?>
  <?php if ((int) ($stats['sold'] ?? 0) > 0): ?>
  <div class="stat">
    <span class="stat__n"><?= (int) $stats['sold'] ?></span>
    <span class="stat__label">Sold</span>
  </div>
  <?php endif; ?>
  <?php if (!empty($stats['total_recouped'])): ?>
  <div class="stat">
    <span class="stat__n" style="font-size:1.3rem"><?= number_format((float) $stats['total_recouped'], 0) ?> <?= e($stats['currency'] ?? '') ?></span>
    <span class="stat__label">Recouped from sales</span>
  </div>
  <?php endif; ?>
  <?php if ((int) ($stats['wishlist'] ?? 0) > 0): ?>
  <div class="stat">
    <span class="stat__n"><?= (int) $stats['wishlist'] ?></span>
    <span class="stat__label">On the wishlist</span>
  </div>
  <?php endif; ?>
</div>

<div class="cols cols--main">
  <div>
    <?php if ($recent): ?>
      <section class="panel">
        <h2 class="panel__title">Latest additions</h2>
        <div class="grid">
          <?php foreach ($recent as $it) partial('item_card', ['it' => $it]); ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($topRated): ?>
      <section class="panel">
        <h2 class="panel__title">Rated highest</h2>
        <div class="shelf">
          <?php foreach ($topRated as $it) partial('item_shelf_row', ['it' => $it]); ?>
        </div>
      </section>
    <?php endif; ?>
  </div>

  <aside>
    <?php if ($byLibrary): ?>
    <section class="panel">
      <h2 class="panel__title">By library</h2>
      <div class="shelfbar">
        <?php foreach ($byLibrary as $l): ?>
          <div class="shelfbar__row" style="--spine: <?= e($l['color'] ?? '#cba6f7') ?>">
            <a class="shelfbar__name" href="<?= e(url('/items', ['library' => $l['slug']])) ?>"><?= e($l['name']) ?></a>
            <span class="shelfbar__track"><span class="shelfbar__fill" style="width: <?= round((int) $l['count'] / $maxLibrary * 100) ?>%"></span></span>
            <span class="shelfbar__n"><?= (int) $l['count'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($byPlatform): ?>
    <section class="panel">
      <h2 class="panel__title">By platform</h2>
      <div class="shelfbar">
        <?php foreach ($byPlatform as $p): ?>
          <div class="shelfbar__row" style="--spine: <?= e($p['color'] ?? '#cba6f7') ?>">
            <span class="shelfbar__name"><?= e($p['name']) ?></span>
            <span class="shelfbar__track"><span class="shelfbar__fill" style="width: <?= round((int) $p['count'] / $maxPlatform * 100) ?>%"></span></span>
            <span class="shelfbar__n"><?= (int) $p['count'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($stats['by_category'])): ?>
    <section class="panel">
      <h2 class="panel__title">By category</h2>
      <div class="chips">
        <?php foreach (array_slice($stats['by_category'], 0, 16) as $c): ?>
          <span class="chip"><?= e($c['name']) ?> · <?= (int) $c['count'] ?></span>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($stats['by_decade'])): ?>
    <section class="panel">
      <h2 class="panel__title">By decade</h2>
      <?php $maxDec = max(1, (int) max(array_column($stats['by_decade'], 'count'))); ?>
      <div class="shelfbar">
        <?php foreach ($stats['by_decade'] as $d): ?>
          <div class="shelfbar__row" style="--spine: var(--accent-2)">
            <span class="shelfbar__name mono"><?= (int) $d['decade'] ?>s</span>
            <span class="shelfbar__track"><span class="shelfbar__fill" style="width: <?= round((int) $d['count'] / $maxDec * 100) ?>%"></span></span>
            <span class="shelfbar__n"><?= (int) $d['count'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php
    $gaps = $stats['missing'] ?? [];
    $gapTotal = (int) ($gaps['photos'] ?? 0) + (int) ($gaps['year'] ?? 0) + (int) ($gaps['developer'] ?? 0);
    ?>
    <?php if ($gapTotal > 0 || (int) ($stats['wishlist'] ?? 0) > 0): ?>
    <section class="panel">
      <h2 class="panel__title">Gaps to fill</h2>
      <dl class="spec">
        <?php if (!empty($gaps['photos'])): ?>
          <dt>No photos</dt><dd><a href="<?= e(url('/items', ['photos' => 'none'])) ?>"><?= (int) $gaps['photos'] ?> titles</a></dd>
        <?php endif; ?>
        <?php if (!empty($gaps['year'])): ?>
          <dt>No year</dt><dd><?= (int) $gaps['year'] ?> titles</dd>
        <?php endif; ?>
        <?php if (!empty($gaps['developer'])): ?>
          <dt>No developer</dt><dd><?= (int) $gaps['developer'] ?> titles</dd>
        <?php endif; ?>
        <?php if (!empty($stats['wishlist'])): ?>
          <dt>Wanted</dt><dd><a href="<?= e(url('/items', ['status' => 'wishlist'])) ?>"><?= (int) $stats['wishlist'] ?> titles</a></dd>
        <?php endif; ?>
      </dl>
    </section>
    <?php endif; ?>
  </aside>
</div>

<?php endif; ?>
