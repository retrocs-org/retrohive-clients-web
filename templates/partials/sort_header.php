<?php
/**
 * A table heading you can sort by - a client for the real app's own
 * sort_header.php, using this client's own $active/$sort URL-building
 * pattern rather than a with_query() helper this client doesn't have.
 *
 * Clicking cycles the column: ascending, then descending, then back.
 * The arrow shows which way it's going now, not what clicking would do.
 * An ordinary link, so it works with no JavaScript and a sorted view is
 * an address that can be kept.
 *
 * @var string $label   what the column is called
 * @var string $key     the sort name, without the _desc
 * @var string $sort    the sort in force
 * @var array  $active  the current filters, carried through the link
 * @var string|null $domain
 */
$asc    = (string) $key;
$desc   = $key . '_desc';
$isAsc  = ($sort ?? '') === $asc;
$isDesc = ($sort ?? '') === $desc;
$next   = $isAsc ? $desc : $asc;
$href   = url('/items', array_filter(array_merge($active ?? [], ['sort' => $next, 'domain' => $domain ?? null, 'view' => $view ?? null])));
?>
<th class="<?= $isAsc || $isDesc ? 'is-sorted' : '' ?>">
  <a href="<?= e($href) ?>" title="Sort by <?= e(strtolower($label)) ?>">
    <?= e($label) ?><?php if ($isAsc): ?> <span aria-hidden="true">↑</span><?php
      elseif ($isDesc): ?> <span aria-hidden="true">↓</span><?php endif; ?>
  </a>
</th>
