<?php /** @var array $rows @var string $q @var ?int $platformId */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Shared reference data</span>
    <h1>Titles</h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn btn--accent" href="<?= e(url('/titles/new')) ?>">New title</a>
  </div>
</div>

<section class="panel">
  <form method="get" action="<?= e(url('/titles')) ?>" class="quicksearch" role="search">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search titles">
    <button class="btn" type="submit">Search</button>
  </form>
</section>

<?php if (!$rows): ?>
  <div class="empty">
    <h2>No titles found</h2>
    <p><?= $q !== '' ? 'Nothing matched that search.' : 'Titles appear here once one is on file.' ?></p>
  </div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Platform</th>
        <th>Developer</th>
        <th>Publisher</th>
        <th class="num">Year</th>
        <th class="num">Copies</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $t): ?>
      <tr>
        <td>
          <a href="<?= e(url('/titles/' . $t['id'])) ?>"><?= e($t['name']) ?></a>
          <?php if (!empty($t['subtitle'])): ?>
            <span class="sub mono"><?= e($t['subtitle']) ?></span>
          <?php endif; ?>
        </td>
        <td><?= e($t['platform']['name'] ?? '—') ?></td>
        <td><?= e($t['developer'] ?: '—') ?></td>
        <td><?= e($t['publisher'] ?: '—') ?></td>
        <td class="num mono"><?= $t['release_year'] ? (int) $t['release_year'] : '—' ?></td>
        <td class="num"><?= (int) ($t['copy_count'] ?? 0) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
