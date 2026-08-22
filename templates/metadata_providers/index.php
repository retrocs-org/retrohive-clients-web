<?php /** @var array $providers @var array $types */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Metadata sources</h1>
  </div>
</div>

<?php partial('admin_tabs', ['currentPage' => 'metadata']) ?>

<section class="panel">
  <h2 class="panel__title">Configured</h2>
  <?php if (!$providers): ?>
    <p class="hint" style="margin:0">Nothing configured yet.</p>
  <?php else: ?>
  <?php
  // What each kind is called on screen. The engine reports the kinds a source
  // answers about; these are the words the rest of the application uses for
  // them, so the tags read as the sections somebody browses rather than as
  // internal names.
  $kindWords = [
      'game' => 'Games', 'application' => 'Applications',
      'movie' => 'Movies', 'tv_show' => 'TV shows', 'music' => 'Music',
      'machine' => 'Machines', 'peripheral' => 'Peripherals',
  ];
  ?>
  <table class="table">
    <thead>
      <tr>
        <th>Source</th><th>Covers</th><th class="num">Priority</th>
        <th>Status</th><th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($providers as $p): ?>
        <?php
        // A disabled source stays listed and reads as switched off.
        //
        // It was told apart only by the word on its own button, which is the
        // control rather than the state - and a row that looks identical to the
        // ones above it is a row nobody notices is doing nothing.
        $off = empty($p['is_enabled']);
        ?>
        <tr<?= $off ? ' class="is-off"' : '' ?>>
          <td>
            <a href="<?= e(url('/metadata-providers/' . (int) $p['id'] . '/edit')) ?>"><?= e($p['name']) ?></a>
            <?php if (!empty($p['last_error'])): ?>
              <div class="hint" style="color:var(--bad)">Last error: <?= e($p['last_error']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <?php $kinds = (array) ($p['kinds'] ?? []); ?>
            <?php if ($kinds === []): ?>
              <span class="hint">—</span>
            <?php else: ?>
              <?php foreach ($kinds as $k): ?>
                <span class="chip chip--soft"><?= e($kindWords[$k] ?? $k) ?></span>
              <?php endforeach; ?>
            <?php endif; ?>
          </td>
          <td class="num mono"><?= (int) $p['priority'] ?></td>
          <td class="<?= $off ? 'hint' : '' ?>">
            <?= $off ? 'Disabled' : 'Enabled' ?>
            <?php
            // A source that files by console and has no mapping is silent: the
            // lookup runs, finds nothing, and logs "0 results". One added before
            // its mapping shipped stays that way until the structure is synced,
            // and nothing said so.
            // The shared template's mappings. A library takes its own copy of
            // them by ticking "Metadata platform mappings" on its own page, so a
            // healthy number here does not mean a given shelf can be looked up -
            // and the advice used to say "sync the structure", which is a
            // library's action rather than this page's.
            $canMap = (int) ($p['platforms_available'] ?? 0);
            $mapped = (int) ($p['platforms_mapped'] ?? 0);
            ?>
            <?php if (!$off && $canMap > 0 && $mapped === 0): ?>
              <br><span class="hint" style="color:var(--warn)">
                no platforms mapped
              </span>
            <?php endif; ?>
          </td>
          <td style="width:1%;white-space:nowrap">
            <?php
            // The three actions together, on the right. Status is a word in its
            // own column now, so this reads as "what you can do" rather than
            // one button that is also a label.
            ?>
            <form method="post" action="<?= e(url('/metadata-providers/' . (int) $p['id'])) ?>" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="is_enabled" value="<?= $off ? '1' : '0' ?>">
              <button class="btn btn--sm" type="submit"><?= $off ? 'Enable' : 'Disable' ?></button>
            </form>
            <a class="btn btn--sm" href="<?= e(url('/metadata-providers/' . (int) $p['id'] . '/edit')) ?>">Edit</a>
            <?php
            // For when a source is being debugged.
            //
            // Answers are cached, including empty ones - so somebody who has
            // just fixed a mapping gets "answered from cache, 0 results" and
            // reads it as the fix not working. Empty answers expire in an hour
            // now; this is for when an hour is too long to wait.
            ?>
            <form method="post" action="<?= e(url('/metadata-providers/' . (int) $p['id'])) ?>" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="forget">
              <button class="btn btn--sm" type="submit"
                      title="Forget what this source has already answered">Clear cache</button>
            </form>
            <form method="post" action="<?= e(url('/metadata-providers/' . (int) $p['id'])) ?>" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <button class="btn btn--sm" type="submit" data-confirm="Remove <?= e($p['name']) ?>?">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>

<?php
// Only while there is something left to add.
//
// The panel was drawn whatever the state, and only the options inside it were
// filtered on `configured` - so an instance with every source set up got an
// empty select under a heading offering to add one, which reads as something
// broken rather than as nothing left to do.
$unconfigured = array_filter($types, fn($t) => empty($t['configured']));
?>
<?php if ($unconfigured !== []): ?>
<section class="panel">
  <h2 class="panel__title">Add a source</h2>
  <form method="post" action="<?= e(url('/metadata-providers')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field" style="margin-bottom:.7rem">
      <label for="type">Source</label>
      <select id="type" name="type">
        <?php foreach ($types as $key => $t): ?>
          <?php if (!$t['configured']): ?>
            <option value="<?= e($key) ?>"><?= e($t['label']) ?></option>
          <?php endif; ?>
        <?php endforeach; ?>
      </select>
    </div>
    <?php // Tested before it is added. A source that does not answer is not
          // added at all, so there is nothing to acknowledge. ?>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Add</button>
    </div>
  </form>
</section>
<?php endif; ?>
