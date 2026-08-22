<?php
/** @var array|null $person */
$v = fn(string $key, $fallback = '') => field_value((array) $person, $key, $fallback);
$isNew = $person === null;
?>

<div class="pagehead">
  <div>
    <h1><?= $isNew ? 'New person' : 'Edit ' . e($person['name']) ?></h1>
  </div>
</div>

<form method="post"
      action="<?= e($isNew ? url('/people') : url('/people/' . (int) $person['id'])) ?>"
      class="form">
  <?= csrf_field() ?>

  <div class="field" style="margin-bottom:.7rem">
    <label for="name">Name</label>
    <input id="name" name="name" required maxlength="160" value="<?= $v('name') ?>">
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <label for="born_year">Born</label>
      <input id="born_year" name="born_year" type="number" value="<?= $v('born_year') ?>">
    </div>
    <div class="field field--half">
      <label for="died_year">Died</label>
      <input id="died_year" name="died_year" type="number" value="<?= $v('died_year') ?>">
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <label for="website">Website</label>
      <input id="website" name="website" type="url" maxlength="500" value="<?= $v('website') ?>">
    </div>
    <div class="field field--half">
      <label for="wikipedia_url">Wikipedia</label>
      <input id="wikipedia_url" name="wikipedia_url" type="url" maxlength="500" value="<?= $v('wikipedia_url') ?>">
    </div>
  </div>

  <div class="field">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="3"><?= $v('notes') ?></textarea>
  </div>

  <div class="formactions">
    <button class="btn btn--accent" type="submit"><?= $isNew ? 'Add' : 'Save' ?></button>
    <?php if (!$isNew): ?>
      <a class="btn" href="<?= e(url('/people')) ?>">Cancel</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/people/' . (int) $person['id'])) ?>" style="margin-top:1.5rem">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <button class="btn" type="submit"
          data-confirm="Remove &quot;<?= e($person['name']) ?>&quot;? Refused while any credit still names them.">
    Remove this person
  </button>
</form>
<?php endif; ?>
