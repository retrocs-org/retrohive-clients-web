<?php /** @var array $rows @var array|null $editing @var bool $adding */
$editing = $editing ?? null;
$adding  = $adding ?? false;
$open    = $editing !== null || $adding;
?>

<div class="pagehead">
  <div>
    <?php // "Companies" is what the manage menu has always called this. The
          // page disagreed with the link that reached it, and the two names it
          // used - "Studios and labels" over "Developers & publishers" - were
          // both narrower than the thing: a manufacturer is neither. ?>
    <span class="eyebrow">Manage</span>
    <h1>Companies</h1>
  </div>
  <?php if (can_manage_library()): ?>
    <div class="pagehead__actions"><a class="btn btn--accent" href="<?= e(url('/companies', ['edit' => 'new'])) ?>">New company</a></div>
  <?php endif; ?>
</div>

<?php partial('manage_nav', ['current' => 'companies']) ?>

<?php
// The editor above the list, not below it.
//
// Below, opening a company scrolled the form off the bottom of a page whose
// length is however many companies there are - so on a real shelf the click
// appeared to do nothing. The thing being worked on goes where the eye already
// is, and the list underneath is then a way of choosing the next one.
?>
<?php if ($open): ?>
  <?php partial('companies_form', ['company' => $editing]); ?>
<?php endif; ?>

<?php if (!$rows): ?>
  <div class="empty"><h2>No companies yet</h2><p>They appear here as soon as you name a developer or publisher on a catalogue entry.</p></div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Country</th>
        <th>Active</th>
        <th>Website</th>
        <th class="num">Developed</th>
        <th class="num">Published</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr<?= $editing !== null && (int) $editing['id'] === (int) $r['id'] ? ' class="is-current"' : '' ?>>
        <td>
          <?php if (!empty($r['logo']['thumb'])): ?>
            <img class="logo--sm" src="<?= e($r['logo']['thumb']) ?>" alt="">
          <?php endif; ?>
          <a href="<?= e(url('/companies', ['edit' => $r['slug']])) ?>"><?= e($r['name']) ?></a>
          <?php // The read-only page is still there for anybody who wants it. ?>
          <a class="hint" href="<?= e(url('/companies/' . $r['slug'])) ?>" style="margin-left:.4rem">view</a>
        </td>
        <td><?= e($r['country'] ?: '—') ?></td>
        <td class="mono"><?= $r['founded_year'] ? (int) $r['founded_year'] . '–' . ($r['defunct_year'] ? (int) $r['defunct_year'] : '') : '—' ?></td>
        <td><?php if ($r['website']): ?><a href="<?= e($r['website']) ?>" target="_blank" rel="noopener noreferrer external"><?= e(parse_url($r['website'], PHP_URL_HOST) ?: 'site') ?></a><?php else: ?>—<?php endif; ?></td>
        <?php
        // (int) null is 0, not "not known" - and 0 is a real, different answer
        // that this page is not in a position to give right now. See the
        // comment on $rows in companies_index() for why these are null here.
        ?>
        <td class="num"><?= $r['developed'] === null ? '—' : (int) $r['developed'] ?></td>
        <td class="num"><?= $r['published'] === null ? '—' : (int) $r['published'] ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
