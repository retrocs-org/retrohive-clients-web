<?php /** @var array $rows @var array $platforms @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>Environments</h1>
  </div>
  <?php
  // A button to its own page, the same shape People has.
  //
  // The add form was under the list, so adding one to a library that already has
  // a screenful meant scrolling past all of them - and the form pushed the list
  // it belongs to out of view for everybody who came only to read.
  ?>
  <div class="pagehead__actions">
    <a class="btn btn--accent" href="<?= e(url('/environments/new')) ?>">New environment</a>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'environments']) ?>

<section class="panel">
  <h2 class="panel__title">What you have</h2>

  <?php if (!$rows): ?>
    <p class="hint" style="margin-bottom:0">No environments yet. Add the first one below.</p>
  <?php else: ?>
  <table class="table table--plain">
    <thead>
      <tr>
        <th>Name</th>
        <th style="width:14rem">Machine</th>
        <th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <form method="post" action="<?= e(url('/environments')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <td>
            <input type="text" name="name" maxlength="120" value="<?= e($r['name']) ?>" required>
          </td>
          <td>
            <select name="platform_id" style="width:100%">
              <?php foreach ($platforms as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= (int) $r['platform_id'] === (int) $p['id'] ? 'selected' : '' ?>>
                  <?= e($p['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </td>
          <td style="white-space:nowrap">
            <button class="btn btn--sm" type="submit" name="action" value="save">Save</button>
            <button class="btn btn--sm" type="submit" name="action" value="delete"
                    data-confirm="Remove &quot;<?= e($r['name']) ?>&quot;? Refused while any entry still names it.">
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
