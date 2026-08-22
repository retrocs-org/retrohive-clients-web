<?php /** @var array $rows */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Global</span>
    <h1>Tags</h1>
  </div>
  <?php
  // A button to its own page, the same shape People has.
  //
  // The add form was under the list, so adding one to a library that already has
  // a screenful meant scrolling past all of them - and the form pushed the list
  // it belongs to out of view for everybody who came only to read.
  ?>
  <div class="pagehead__actions">
    <a class="btn btn--accent" href="<?= e(url('/tags/new')) ?>">New tag</a>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'tags']) ?>

<section class="panel">
  <h2 class="panel__title">What you have</h2>

  <?php if (!$rows): ?>
    <p class="hint" style="margin-bottom:0">No tags yet. Add the first one below.</p>
  <?php else: ?>
  <table class="table table--plain">
    <thead>
      <tr>
        <th>Name</th>
        <th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <form method="post" action="<?= e(url('/tags')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <td>
            <input type="text" name="name" maxlength="80" value="<?= e($r['name']) ?>" required>
          </td>
          <td style="white-space:nowrap">
            <button class="btn btn--sm" type="submit" name="action" value="save">Save</button>
            <button class="btn btn--sm" type="submit" name="action" value="delete"
                    data-confirm="Remove &quot;<?= e($r['name']) ?>&quot;? Refused while a catalogue entry still carries it.">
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
