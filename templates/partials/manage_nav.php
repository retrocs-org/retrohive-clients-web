<?php
/**
 * One navigation bar for every screen under Manage - the real app's own
 * manage_nav.php, not a copy kept in sync by hand: this client's own hub
 * and each editor all include this one file, the same way the original's
 * screens all include theirs.
 *
 * @var string $current  key of the page being shown, '' for the hub itself
 */
$groups = [
    'Global' => [
        'locations' => ['Locations', '/locations'],
        'maintenance_reminders' => ['Maintenance reminders', '/maintenance-reminders'],
        'companies' => ['Companies', '/companies'],
        'people'      => ['People', '/people'],
        'platforms' => ['Platforms', '/platforms'],
        'tree'      => ['Categories', '/categories'],
        'tags'      => ['Tags', '/tags'],
        'credit_roles' => ['Credit roles', '/credit-roles'],
        // Packaging models sat under Software and never only meant software. The
        // shipped set has always carried VHS clamshells, vinyl sleeves and CD
        // jewel cases beside boxed Amiga disks, and the category picker on the
        // form deliberately offers all four sections - so filing it under
        // Software said something untrue about it, in the same way listing
        // Platforms under Hardware did before it was moved here for the same
        // reason. The table is still called software_models; renaming it is a
        // migration for no gain, and the screen has said "Packaging models"
        // throughout.
        'software_models' => ['Packaging models', '/software-models'],
    ],
    'Hardware' => [
        'hardware_machines'   => ['Machine models', '/hardware-models?role=machine'],
        'hardware_peripherals' => ['Peripheral models', '/hardware-models?role=peripheral'],
    ],
    'Software' => [
        // Environments alone here, and correctly so: what a machine can run is a
        // fact about software and about nothing else in the catalogue.
        'environments'     => ['Environments', '/environments'],
    ],
];
$current = $current ?? '';
?>
<nav class="managenav" aria-label="Manage sections">
  <?php foreach ($groups as $label => $links): ?>
    <div class="managenav__group">
      <span class="managenav__label"><?= e($label) ?></span>
      <div class="managenav__links">
        <?php foreach ($links as $key => [$text, $path]): ?>
          <a href="<?= e(url($path)) ?>"
             class="<?= $current === $key ? 'is-current' : '' ?>"
             <?= $current === $key ? 'aria-current="page"' : '' ?>><?= e($text) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</nav>
