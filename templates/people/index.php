<?php /** @var array $rows @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>People</h1>
  </div>
  <?php if (can_manage_library()): ?>
    <div class="pagehead__actions"><a class="btn btn--accent" href="<?= e(url('/people/new')) ?>">New person</a></div>
  <?php endif; ?>
</div>

<?php partial('manage_nav', ['current' => 'people']) ?>

<?php if (!$rows): ?>
  <div class="empty">
    <h2>No people yet</h2>
    <p>Directors, artists, authors - anyone credited on a title who isn't a company.</p>
  </div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Active</th>
        <th>Website</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(url('/people/' . (int) $r['id'] . '/edit')) ?>"><?= e($r['name']) ?></a></td>
        <td class="mono"><?= $r['born_year'] ? (int) $r['born_year'] . '–' . ($r['died_year'] ? (int) $r['died_year'] : '') : '—' ?></td>
        <td><?php if ($r['website']): ?><a href="<?= e($r['website']) ?>" target="_blank" rel="noopener noreferrer external"><?= e(parse_url($r['website'], PHP_URL_HOST) ?: 'site') ?></a><?php else: ?>—<?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
