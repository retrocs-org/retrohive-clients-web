<?php /** @var array $rows @var array $library @var string $role */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1><?= $role === 'peripheral' ? 'Peripheral models' : 'Machine models' ?></h1>
  </div>
  <?php if (can_own_working_library()): ?>
    <div class="pagehead__actions">
      <a class="btn btn--accent" href="<?= e(url('/hardware-models/new', ['role' => $role])) ?>">New model</a>
    </div>
  <?php endif; ?>
</div>

<?php partial('manage_nav', ['current' => $role === 'peripheral' ? 'hardware_peripherals' : 'hardware_machines']) ?>

<nav class="managenav" aria-label="Kind" style="margin-top:.6rem">
  <div class="managenav__group">
    <div class="managenav__links">
      <a href="<?= e(url('/hardware-models', ['role' => 'machine'])) ?>" class="<?= $role === 'machine' ? 'is-current' : '' ?>">Machines</a>
      <a href="<?= e(url('/hardware-models', ['role' => 'peripheral'])) ?>" class="<?= $role === 'peripheral' ? 'is-current' : '' ?>">Peripherals</a>
    </div>
  </div>
</nav>

<?php if (!$rows): ?>
  <div class="empty">
    <h2>No <?= $role === 'peripheral' ? 'peripheral' : 'machine' ?> models yet</h2>
    <?php if (!can_own_working_library()): ?>
      <p>Defining hardware needs owner access on this library.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Platform</th>
        <th>Maker</th>
        <th>Year</th>
        <?php if ($role === 'machine'): ?><th>Parts</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(url('/hardware-models/' . (int) $r['id'] . '/edit')) ?>"><?= e($r['name']) ?></a></td>
        <td><?= e($r['platform']['name'] ?? '—') ?></td>
        <td><?= e($r['vendor']['name'] ?? '—') ?></td>
        <td class="mono"><?= $r['year_from'] ? (int) $r['year_from'] : '—' ?></td>
        <?php if ($role === 'machine'): ?>
          <td><a href="<?= e(url('/hardware-models/' . (int) $r['id'] . '/parts')) ?>">Find compatible parts</a></td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
