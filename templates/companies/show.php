<?php /** @var array $company @var array $developed @var array $published */ ?>

<div class="titleblock" style="--spine: var(--accent-2)">
  <?php
  // What this company is here for, from what it says it makes rather than from
  // a fixed pair of words - a manufacturer is neither a developer nor a
  // publisher, and this page is reached from Companies now.
  $makes = (array) ($company['makes'] ?? []);
  $words = array_values(array_filter([
      in_array('hardware', $makes, true) ? 'Hardware' : null,
      in_array('software', $makes, true) ? 'Software' : null,
      in_array('video', $makes, true)    ? 'Video'    : null,
      in_array('audio', $makes, true)    ? 'Audio'    : null,
  ]));
  ?>
  <span class="eyebrow"><?= $words === [] ? 'Company' : e(implode(' · ', $words)) ?></span>
  <?php if (!empty($company['logo']['full'])): ?>
    <img class="logo" style="margin:.4rem 0 .8rem" src="<?= e($company['logo']['full']) ?>" alt="<?= e($company['name']) ?> logo">
  <?php endif; ?>
  <h1><?= e($company['name']) ?></h1>
  <p class="sub mono" style="font-size:.85rem">
    <?= e($company['country'] ?: 'Country unknown') ?>
    <?php if ($company['founded_year']): ?> · founded <?= (int) $company['founded_year'] ?><?php endif; ?>
    <?php if ($company['defunct_year']): ?> · closed <?= (int) $company['defunct_year'] ?><?php endif; ?>
  </p>
  <p>
    <?php if ($company['website']): ?>
      <a class="chip" href="<?= e($company['website']) ?>" target="_blank" rel="noopener noreferrer external">Website</a>
    <?php endif; ?>
    <?php if ($company['wikipedia_url']): ?>
      <a class="chip" href="<?= e($company['wikipedia_url']) ?>" target="_blank" rel="noopener noreferrer external">Wikipedia</a>
    <?php endif; ?>
    <?php if (can_manage_library()): ?>
      <a class="chip" href="<?= e(url('/companies/' . $company['slug'] . '/edit')) ?>">Edit details</a>
    <?php endif; ?>
  </p>
</div>

<?php if ($company['notes']): ?>
  <section class="panel"><div class="notes"><?= e($company['notes']) ?></div></section>
<?php endif; ?>

<?php
/*
 * What this company made.
 *
 * The note here said listing it needed a filter "which the API does not have".
 * `GET /companies/{id}` has returned `developed` and `published` outright the
 * whole time - the page was reading the *list* endpoint, which genuinely does
 * not carry them, and nobody went back to the one that does.
 *
 * Two panels rather than one: developed and published are different
 * relationships, and a firm that did both for different titles has two answers.
 * The engine already keeps them apart - `published` excludes anything this
 * company also developed, so nothing appears twice.
 */
$developed = $developed ?? null;
$published = $published ?? null;

$catalogue = function (array $rows, string $heading) use ($company): void {
    if ($rows === []) {
        return;
    }
    ?>
    <section class="panel">
      <h2 class="panel__title"><?= e($heading) ?> <span class="hint">· <?= count($rows) ?></span></h2>
      <table class="table">
        <thead><tr><th>Title</th><th>Platform</th><th class="num">Year</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $it): ?>
            <tr>
              <td><a href="<?= e(url('/items/' . (int) $it['id'])) ?>"><?= e($it['title']) ?></a></td>
              <td><?= e($it['platform']['name'] ?? '—') ?></td>
              <td class="num mono"><?= $it['release_year'] !== null ? (int) $it['release_year'] : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
    <?php
};
?>

<?php if ($developed === null): ?>
  <div class="empty"><h2>Could not read what <?= e($company['name']) ?> made</h2></div>
<?php elseif ($developed === [] && $published === []): ?>
  <?php // Ordinary, not broken: a company arrives with the structure data long
        // before anybody catalogues something it made. ?>
  <div class="empty">
    <h2>Nothing on file yet</h2>
    <p>No entry in this library names <?= e($company['name']) ?> as its developer or publisher.</p>
  </div>
<?php else: ?>
  <?php
  $catalogue($developed, 'Developed');
  $catalogue($published, 'Published');
  ?>
<?php endif; ?>
