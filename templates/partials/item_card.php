<?php
/**
 * One item, as a card - a client for the real app's own card.php, using
 * this client's nested API shape (library/platform/developer as
 * objects) rather than the flat SQL row names the real template reads
 * directly from the database.
 *
 * @var array $it one row from the items API
 */
$cover = $it['cover']['thumb'] ?? null;
?>
<article class="card" style="--spine: <?= e($it['platform']['color'] ?? '#cba6f7') ?>">
  <a class="card__link" href="<?= e(url('/items/' . (int) $it['id'])) ?>">
    <div class="card__art">
      <?php if ($cover): ?>
        <img src="<?= e($cover) ?>" alt="Packaging for <?= e($it['title']) ?>" loading="lazy">
      <?php else: ?>
        <span class="card__noart">no photo yet</span>
      <?php endif; ?>
    </div>
    <div class="card__body">
      <span class="card__title"><?= e($it['title']) ?></span>
      <span class="card__meta">
        <?= e($it['platform']['name'] ?? '') ?><?= !empty($it['release_year']) ? ' · ' . (int) $it['release_year'] : '' ?>
      </span>
      <?php
      // Laid out rather than spaced by the markup.
      //
      // These two used to sit in a plain inline row and rely on the newline
      // between them for a gap. Whitespace collapsing does not work that way:
      // the run of spaces at the end of the chip's own text and the newline
      // after `</span>` are one run, collapsed to a single space, and it stays
      // *inside* the chip where the run began. So the pill rendered with a gap
      // before its right border and none at all before the word after it -
      // "The club shelf)Video".
      //
      // A flex row with a gap puts the space where it is meant to be and stops
      // it depending on how the template happens to be indented.
      ?>
      <span class="card__meta card__badges">
        <span class="chip chip--soft" style="--spine: <?= e($it['library']['color'] ?? '#cba6f7') ?>"><?= e($it['library']['name'] ?? '') ?></span>
        <span><?= e(ucfirst((string) ($it['domain'] ?? ''))) ?></span>
      </span>
      <?php if (!empty($it['developer']['name'])): ?>
        <span class="card__meta"><?= e($it['developer']['name']) ?></span>
      <?php endif; ?>
      <div class="card__foot">
        <?php if (!empty($it['rating'])): ?>
          <?php partial('rating', ['rating' => (int) $it['rating'], 'showNumber' => false]); ?>
        <?php endif; ?>
        <?php if (($it['status'] ?? 'owned') !== 'owned'): ?>
          <span class="chip chip--on"><?= e($it['status_label'] ?? ucfirst((string) $it['status'])) ?></span>
        <?php endif; ?>
      </div>
    </div>
  </a>
</article>
