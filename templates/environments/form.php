<?php /** @var array $platforms @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>New environment</h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn" href="<?= e(url('/environments')) ?>">Back</a>
  </div>
</div>

<section class="panel">
  <form method="post" action="<?= e(url('/environments')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="formgrid">
      <div class="field field--half">
        <label for="new-name">Name</label>
        <input id="new-name" name="name" type="text" maxlength="120" required placeholder="Workbench 3.1">
      </div>
      <div class="field field--half">
        <label for="new-platform">Machine</label>
        <select id="new-platform" name="platform_id" required>
          <?php foreach ($platforms as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit" name="action" value="save">Add it</button>
    </div>
  </form>
</section>
