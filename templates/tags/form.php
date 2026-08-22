<?php /** @var array $rows */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Global</span>
    <h1>New tag</h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn" href="<?= e(url('/tags')) ?>">Back</a>
  </div>
</div>

<section class="panel">
  <form method="post" action="<?= e(url('/tags')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label for="new-name">Name</label>
      <input id="new-name" name="name" type="text" maxlength="80" required>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit" name="action" value="save">Add it</button>
    </div>
  </form>
</section>
