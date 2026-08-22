<?php
/**
 * What a directory says about one person.
 *
 * `found` and `allowed` are reported separately and shown separately, because
 * the difference is the whole point: an entry the search cannot see is a base DN
 * or a filter problem, and one it finds but refuses is a group membership
 * problem. Those are different afternoons, and a single "cannot sign in" would
 * send somebody down the wrong one.
 *
 * @var array $i
 */
$found   = !empty($i['found']);
$allowed = !empty($i['allowed']);
$tone    = !$found ? 'warn' : ($allowed ? 'good' : 'bad');
?>
<section class="panel" style="border-left:4px solid var(--<?= e($tone) ?>)">
  <h2 class="panel__title">Directory lookup — <?= e((string) ($i['identifier'] ?? '')) ?></h2>

  <?php if (!$found): ?>
    <p style="margin-top:0"><?= e((string) ($i['reason'] ?? 'Not found.')) ?></p>
    <p class="hint" style="margin-bottom:0">
      The username, the email address, <span class="mono">DOMAIN\user</span> and
      <span class="mono">user@domain</span> are all accepted, so a miss here means the entry
      really is not under the search base — or the required group is on a different branch.
    </p>
  <?php else: ?>
    <p style="margin-top:0">
      <?= $allowed
          ? '<span style="color:var(--good)">&#10003;</span> Can sign in'
          : '<span style="color:var(--bad)">&times;</span> Found, but cannot sign in' ?>
      <?php if ($allowed && !empty($i['role'])): ?>
        as <strong><?= e((string) $i['role']) ?></strong>
      <?php endif; ?>
      <?php if (!empty($i['reason'])): ?>
        — <?= e((string) $i['reason']) ?>
      <?php endif; ?>
    </p>

    <table class="table table--plain">
      <?php foreach (['dn' => 'Entry', 'username' => 'Username', 'name' => 'Name',
                      'email' => 'Email', 'matched_group' => 'Matched group',
                      'access' => 'Library access'] as $k => $label): ?>
        <?php if (!empty($i[$k])): ?>
          <tr><td><?= e($label) ?></td><td class="mono" style="font-size:.82rem"><?= e((string) $i[$k]) ?></td></tr>
        <?php endif; ?>
      <?php endforeach; ?>
    </table>

    <?php if (!empty($i['groups'])): ?>
      <h3 class="subhead">Groups</h3>
      <p class="mono" style="font-size:.82rem"><?= e(implode(', ', (array) $i['groups'])) ?></p>
    <?php endif; ?>

    <?php if (!empty($i['local'])): ?>
      <?php // Whether this directory entry already has an account here. ?>
      <p class="hint" style="margin-bottom:0">
        Already has an account on this instance: <?= e((string) $i['local']) ?>.
      </p>
    <?php endif; ?>
  <?php endif; ?>
</section>
