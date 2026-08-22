<?php /** @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>New credit role</h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn" href="<?= e(url('/credit-roles')) ?>">Back</a>
  </div>
</div>

<section class="panel">
  <form method="post" action="<?= e(url('/credit-roles')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label for="new-name">Name</label>
      <input id="new-name" name="name" type="text" maxlength="80" required placeholder="Cinematographer">
    </div>
    <div class="field">
      <label>Domains</label>
      <div>
        <?php foreach (['hardware', 'software', 'video', 'audio'] as $d): ?>
          <label class="checkline" style="display:inline-block;margin-right:.8rem">
            <input type="checkbox" name="domains[]" value="<?= $d ?>">
            <?= ucfirst($d) ?>
          </label>
        <?php endforeach; ?>
      </div>
      <span class="hint">Which title domains offer this role when adding a credit.</span>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit" name="action" value="save">Add it</button>
    </div>
  </form>
</section>
