<?php /** @var array $rows @var array $vendors @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>Platforms</h1>
  </div>
  <?php
  // A button to its own page, not a form at the foot of this one.
  //
  // The add form sat under the list, so adding a platform to a library with
  // sixty of them meant scrolling past sixty - and the form is long enough
  // (name, company, year, colour, four section boxes) that it pushed the list
  // it belongs to off the screen for everybody who was only reading. People
  // has worked this way for a while; this is the same shape.
  ?>
  <div class="pagehead__actions">
    <a class="btn btn--accent" href="<?= e(url('/platforms/new')) ?>">New platform</a>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'platforms']) ?>

<section class="panel">
  <h2 class="panel__title">What you have</h2>

  <?php if (!$rows): ?>
    <p class="hint" style="margin-bottom:0">No machines yet. Add the first one below.</p>
  <?php else: ?>
  <table class="table table--plain">
    <thead>
      <tr>
        <th>Name</th>
        <th style="width:14rem">Company</th>
        <th style="width:7rem">Introduced</th>
        <?php // Which browsers a platform appears in. Without this the only
              // answer a hand-added platform could have was the column default,
              // hardware and software - so a video format added here was never
              // offered under Video. ?>
        <th style="width:15rem">Sections</th>
        <th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <form method="post" action="<?= e(url('/platforms')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <td>
            <input type="text" name="name" maxlength="120" value="<?= e($r['name']) ?>" required>
          </td>
          <td>
            <select name="vendor_id">
              <option value="">Not set</option>
              <?php foreach ($vendors as $v): ?>
                <option value="<?= (int) $v['id'] ?>" <?= (int) ($r['vendor_id'] ?? 0) === (int) $v['id'] ? 'selected' : '' ?>>
                  <?= e($v['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input type="number" name="year_introduced" min="1940" value="<?= $r['year_introduced'] !== null ? (int) $r['year_introduced'] : '' ?>" style="width:5.5em"></td>
          <td style="white-space:nowrap">
            <input type="hidden" name="domains_shown" value="1">
            <?php foreach (['hardware' => 'Hardware', 'software' => 'Software',
                            'video' => 'Video', 'audio' => 'Audio'] as $d => $dLabel): ?>
              <label class="checkline" style="display:inline-flex;margin-right:.5rem">
                <input type="checkbox" name="domains[]" value="<?= e($d) ?>"
                       <?= in_array($d, (array) ($r['domains'] ?? []), true) ? 'checked' : '' ?>>
                <span><?= e($dLabel) ?></span>
              </label>
            <?php endforeach; ?>
          </td>
          <td style="white-space:nowrap">
            <input type="color" name="accent_color" value="<?= e($r['color'] ?: '#a6adc8') ?>" style="width:2.2em;vertical-align:middle">
            <button class="btn btn--sm" type="submit" name="action" value="save">Save</button>
            <button class="btn btn--sm" type="submit" name="action" value="delete"
                    data-confirm="Remove &quot;<?= e($r['name']) ?>&quot;? Refused while any entry is filed under this machine.">
              &times;
            </button>
          </td>
        </form>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
