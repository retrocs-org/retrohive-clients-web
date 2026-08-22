<?php /** @var array $rows @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>Credit roles</h1>
  </div>
  <?php
  // A button to its own page, the same shape People has.
  //
  // The add form was under the list, so adding one to a library that already has
  // a screenful meant scrolling past all of them - and the form pushed the list
  // it belongs to out of view for everybody who came only to read.
  ?>
  <div class="pagehead__actions">
    <a class="btn btn--accent" href="<?= e(url('/credit-roles/new')) ?>">New credit role</a>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'credit_roles']) ?>

<section class="panel">
  <h2 class="panel__title">What you have</h2>

  <?php if (!$rows): ?>
    <p class="hint" style="margin-bottom:0">No credit roles yet. Add the first one below.</p>
  <?php else: ?>
  <table class="table table--plain">
    <thead>
      <tr>
        <th>Name</th>
        <th style="width:20rem">Domains</th>
        <th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <form method="post" action="<?= e(url('/credit-roles')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <td>
            <input type="text" name="name" maxlength="80" value="<?= e($r['name']) ?>" required>
          </td>
          <td>
            <?php foreach (['hardware', 'software', 'video', 'audio'] as $d): ?>
              <label class="checkline" style="display:inline-block;margin-right:.8rem">
                <input type="checkbox" name="domains[]" value="<?= $d ?>"
                       <?= in_array($d, $r['domains'] ?? [], true) ? 'checked' : '' ?>>
                <?= ucfirst($d) ?>
              </label>
            <?php endforeach; ?>
          </td>
          <td style="white-space:nowrap">
            <button class="btn btn--sm" type="submit" name="action" value="save">Save</button>
            <button class="btn btn--sm" type="submit" name="action" value="delete"
                    data-confirm="Remove &quot;<?= e($r['name']) ?>&quot;? Refused while any credit still uses it.">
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
