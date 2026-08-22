<?php
/**
 * One item, as a compact shelf row - a client for the real app's own
 * shelf_row.php, adapted the same way item_card.php was: this client's
 * nested API objects instead of flat SQL row names.
 *
 * @var array $it one row from the items API
 */
$cover = $it['cover']['thumb'] ?? null;
?>
<a class="shelf__row" href="<?= e(url('/items/' . (int) $it['id'])) ?>" style="--spine: <?= e($it['platform']['color'] ?? '#cba6f7') ?>">
  <span class="shelf__spine" aria-hidden="true"></span>
  <?php if ($cover): ?>
    <img class="shelf__thumb" src="<?= e($cover) ?>" alt="" loading="lazy">
  <?php else: ?>
    <span class="shelf__thumb shelf__thumb--empty" aria-hidden="true"></span>
  <?php endif; ?>
  <span>
    <span class="shelf__title"><?= e($it['title']) ?></span>
    <?php if (!empty($it['subtitle'])): ?><span class="shelf__sub"><?= e($it['subtitle']) ?></span><?php endif; ?>
  </span>
  <span class="shelf__cell shelf__hide"><?= e($it['developer']['name'] ?? '—') ?></span>
  <span class="shelf__cell mono"><?= !empty($it['release_year']) ? (int) $it['release_year'] : '—' ?></span>
  <span class="shelf__cell shelf__hide"><?= e($it['platform']['name'] ?? '') ?></span>
  <span class="shelf__cell shelf__hide">
    <?php // No newline inside the chip: it renders as a space against its own right border. ?>
    <span class="chip chip--soft" style="--spine: <?= e($it['library']['color'] ?? '#cba6f7') ?>"><?= e($it['library']['name'] ?? '') ?></span>
  </span>
  <span class="shelf__cell shelf__hide">
    <span class="hint"><?= e(ucfirst((string) ($it['domain'] ?? ''))) ?></span>
  </span>
  <span class="shelf__hide"><?= !empty($it['rating']) ? '★ ' . (int) $it['rating'] : '' ?></span>
</a>
