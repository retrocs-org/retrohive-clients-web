<?php
$query = array_filter(['q' => $q, 'domain' => $domain], static fn(string $value): bool => $value !== '');
?>
<div class="pagehead">
  <h1>Search</h1>
</div>

<form class="panel" role="search" method="get" action="<?= e(url('/search')) ?>">
  <label for="collection-search">Title, studio, barcode or catalogue number</label>
  <input id="collection-search" name="q" type="search" value="<?= e($q) ?>" required>
  <label for="collection-search-domain">Section</label>
  <select id="collection-search-domain" name="domain">
    <?php foreach (['' => 'All sections', 'software' => 'Software', 'hardware' => 'Hardware', 'video' => 'Video', 'audio' => 'Audio'] as $value => $label): ?>
      <option value="<?= e($value) ?>" <?= $domain === $value ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn--accent" type="submit">Search</button>
</form>

<?php foreach ($groups as $key => $group): ?>
  <section class="panel" id="search-<?= e($key) ?>" aria-labelledby="heading-<?= e($key) ?>">
    <h2 id="heading-<?= e($key) ?>"><?= e($group['heading']) ?></h2>
    <?php if ($group['error']): ?>
      <p>These results could not be loaded.</p>
    <?php elseif ($group['rows'] === []): ?>
      <p>No matches.</p>
    <?php else: ?>
      <ul>
        <?php foreach ($group['rows'] as $row): ?>
          <?php
          $isTitle = $key === 'titles';
          $details = array_filter([
              $row['platform']['name'] ?? null,
              $key === 'other' ? ($row['library']['name'] ?? null) : null,
              $row['location']['path'] ?? $row['location']['name'] ?? null,
              $row['location_position'] ?? null,
              $row['status_label'] ?? null,
          ]);
          ?>
          <li>
            <a href="<?= e(url(($isTitle ? '/titles/' : '/items/') . (int) $row['id'])) ?>"><?= e($isTitle ? $row['name'] : $row['title']) ?></a>
            <?php if ($details !== []): ?>
              <span class="muted"> · <?= e(implode(' · ', $details)) ?></span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php foreach (['previous' => 'Previous results', 'next' => 'More results'] as $direction => $label): ?>
      <?php if (isset($group[$direction])): ?>
        <a class="btn btn--sm" href="<?= e(url('/search', $query + [$key . '_page' => $group[$direction]]) . '#search-' . $key) ?>"><?= e($label) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!empty($group['more'])): ?>
      <a class="btn btn--sm" href="<?= e(url('/titles', ['q' => $q])) ?>">Browse matching catalogue titles</a>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
