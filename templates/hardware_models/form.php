<?php
/** @var array|null $model @var array $platforms @var array $categories @var array $vendors @var string $role @var array $machineModels */
$isNew = $model === null;
$v = fn(string $key, $fallback = '') => field_value((array) $model, $key, $fallback);
$machineModels = $machineModels ?? [];
$fitsIds = array_map('intval', $model['compatible_model_ids'] ?? []);
?>

<div class="pagehead">
  <div>
    <h1><?= $isNew ? 'New model' : 'Edit ' . e($model['name']) ?></h1>
    <p class="lede">
      <?= $role === 'peripheral' ? 'A peripheral or expansion card' : 'A computer, console, or handheld' ?>.
      <?= $role === 'peripheral'
          ? 'What this fits is recorded below, and is what the catalogue checks when somebody installs one in a machine.'
          : 'Specification fields are below; a machine made from this model starts with them filled in.' ?>
    </p>
  </div>
</div>

<form method="post"
      action="<?= e($isNew ? url('/hardware-models') : url('/hardware-models/' . (int) $model['id'])) ?>"
      class="form">
  <?= csrf_field() ?>
  <input type="hidden" name="role" value="<?= e($role) ?>">

  <div class="field" style="margin-bottom:.7rem">
    <label for="name">Name</label>
    <input id="name" name="name" required maxlength="160" value="<?= $v('name') ?>">
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <label for="category_id">Kind</label>
      <select id="category_id" name="category_id" data-category-select required>
        <option value="">Choose one</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            data-platform="<?= (int) ($c['platform_id'] ?? 0) ?>"
            <?= (int) ($model['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['path'] !== '' ? $c['path'] : $c['name']) ?><?php if (!empty($c['platform']['name'])): ?> (<?= e($c['platform']['name']) ?>)<?php endif; ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field--half">
      <label for="platform_id">Platform</label>
      <select id="platform_id" name="platform_id" data-platform-select>
        <option value="">Not tied to one</option>
        <?php foreach ($platforms as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (int) ($model['platform_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
            <?= e($p['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <?php // "Manufacturer" is what the rest of the hardware side calls this -
            // the entry form's own label for the same company, and what the
            // Companies screen ticks. "Maker" was a third word for one thing. ?>
      <label for="vendor_id">Manufacturer</label>
      <select id="vendor_id" name="vendor_id">
        <option value="">Unknown</option>
        <?php foreach ($vendors as $co): ?>
          <option value="<?= (int) $co['id'] ?>" <?= (int) ($model['vendor_id'] ?? 0) === (int) $co['id'] ? 'selected' : '' ?>>
            <?= e($co['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if ($vendors === []): ?>
        <span class="hint">
          No company in this library is marked as making hardware. Open
          <a href="<?= e(url('/companies')) ?>">Companies</a> and tick <em>Hardware</em>
          on the ones that built machines.
        </span>
      <?php endif; ?>
    </div>
    <div class="field field--half">
      <label for="year_from">Year</label>
      <input id="year_from" name="year_from" type="number" min="1950" max="2100" value="<?= $v('year_from') ?>">
    </div>
  </div>

  <?php if ($role === 'peripheral'): ?>
  <div class="formgrid">
    <div class="field field--half">
      <label for="interface">Interface</label>
      <input id="interface" name="interface" maxlength="40" value="<?= $v('interface') ?>" placeholder="Zorro II">
    </div>
    <?php
    // "Fits (in words)" was here, beside the list below.
    //
    // Its own hint said the list is what the catalogue actually checks - so this
    // was a second answer to the same question that nothing read and that could
    // disagree with the first. Anything the list cannot express belongs in a
    // Specification row, which is one editable place rather than a field per
    // idea.
    ?>
  </div>

  <?php
  /*
   * The real compatibility list.
   *
   * model_compatibility has been enforced all along: api_link_refusal() reads
   * effective_compatibility() before letting a card into a machine, and this
   * model's list beats anything a single copy of it says about itself. Until
   * now there was no way to edit it outside the engine's own interface, so the
   * rule ran against a list this client could not supply - which refuses
   * people and gives them nowhere to go and fix it.
   *
   * Always posted when the section is drawn, so clearing every box clears the
   * list. A machine never draws it: a machine is what things fit into.
   */
  $fitsByPlatform = [];
  foreach ($machineModels as $m) {
      $fitsByPlatform[(string) ($m['platform']['slug'] ?? '')][] = $m;
  }
  ?>
  <div class="field">
    <input type="hidden" name="compat_shown" value="1">
    <label>Fits these machines</label>
    <span class="hint" style="display:block;margin-bottom:.4rem">
      Leave every box clear to mean "any machine on its platform", which is what
      silence has always meant here - ticking nothing is not the same as fitting nothing.
    </span>
    <div class="fitsbox">
      <?php foreach ($fitsByPlatform as $pslug => $group): ?>
        <p class="fitsbox__group"><?= e($pslug !== '' ? $pslug : 'other') ?></p>
        <?php foreach ($group as $m): ?>
          <label class="checkline">
            <input type="checkbox" name="compatible_model_ids[]" value="<?= (int) $m['id'] ?>"
                   <?= in_array((int) $m['id'], $fitsIds, true) ? 'checked' : '' ?>>
            <span><?= e((string) $m['name']) ?></span>
          </label>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <?php if ($fitsByPlatform === []): ?>
        <p class="hint" style="margin:0">
          No machine models on file yet. Add some under
          <a href="<?= e(url('/hardware-models', ['role' => 'machine'])) ?>">Machine models</a>
          and they appear here.
        </p>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="field">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="3"><?= $v('notes') ?></textarea>
  </div>

  <?php
/*
 * The specification fields this model states.
 *
 * `model_fields` has existed throughout and the engine's own screen has edited
 * it throughout; what was missing was the API reporting it, so this form had
 * nothing to show and said so. It shows it now.
 *
 * What a copy of the model starts with, not what it is stuck with: the entry
 * form seeds its own rows from these and they stay editable there, because a
 * particular Amiga 2000 really may have had its memory changed.
 */
$mFields = $model['fields'] ?? [];
?>
<fieldset data-repeat style="margin-top:1.2rem">
  <legend>Specification fields</legend>
  <p class="hint" style="margin-top:0">
    What a machine made from this model is asked, with an answer filled in already
    where the model knows one. "Processor" with "68000" is the shape of it - the model
    says what is worth recording about this kind of machine, so nobody has to remember
    to ask. Leave the answer blank for something that differs unit to unit.
  </p>
  <table class="table">
    <thead>
      <?php
      // "Attribute", not "Filled in already", and no Hint column.
      //
      // The hint was a third box for text that appears under a field on one form
      // and nowhere else - a place to explain a label that would be better
      // named. Three columns to fill in for what is a name and a value.
      //
      // The answer is the long half: "68030 @ 25MHz with 32MB Fast" needs the
      // room and "Processor" does not.
      ?>
      <tr><th style="width:12rem">Label</th><th>Attribute</th><th style="width:8rem"></th></tr>
    </thead>
    <tbody data-repeat-rows>
      <?php foreach ($mFields as $f): ?>
      <tr data-repeat-row>
        <td><input name="field_label[]" maxlength="60" value="<?= e((string) ($f['label'] ?? '')) ?>"></td>
        <td><input name="field_value[]" maxlength="200" value="<?= e((string) ($f['default_value'] ?? '')) ?>"></td>
        <td class="nowrap">
          <button type="button" class="btn btn--sm" data-repeat-up title="Move up">&uarr;</button>
          <button type="button" class="btn btn--sm" data-repeat-down title="Move down">&darr;</button>
          <button type="button" class="btn btn--sm" data-repeat-remove>&times;</button>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <template data-repeat-template>
    <tr data-repeat-row>
      <td><input name="field_label[]" maxlength="60"></td>
      <td><input name="field_value[]" maxlength="200"></td>
      <td class="nowrap">
        <button type="button" class="btn btn--sm" data-repeat-up title="Move up">&uarr;</button>
        <button type="button" class="btn btn--sm" data-repeat-down title="Move down">&darr;</button>
        <button type="button" class="btn btn--sm" data-repeat-remove>&times;</button>
      </td>
    </tr>
  </template>
  <input type="hidden" name="fields_shown" value="1">
  <button type="button" class="btn btn--sm" data-repeat-add>Add a field</button>
</fieldset>

<div class="formactions">
    <button class="btn btn--accent" type="submit"><?= $isNew ? 'Add' : 'Save' ?></button>
    <?php if (!$isNew): ?>
      <a class="btn" href="<?= e(url('/hardware-models', ['role' => $role])) ?>">Cancel</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/hardware-models/' . (int) $model['id'])) ?>" style="margin-top:1.5rem">
  <?= csrf_field() ?>
  <input type="hidden" name="role" value="<?= e($role) ?>">
  <input type="hidden" name="action" value="delete">
  <button class="btn" type="submit"
          data-confirm="Remove &quot;<?= e($model['name']) ?>&quot;? Refused while any catalogue entry still points at it.">
    Remove this model
  </button>
</form>
<?php endif; ?>
