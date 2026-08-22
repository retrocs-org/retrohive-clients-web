<?php
/** @var array|null $model @var array $platforms @var array $categories @var array $mediaOptions */
$isNew = $model === null;
$v = fn(string $key, $fallback = '') => field_value((array) $model, $key, $fallback);

// The three child lists. A new model starts with none of each: the repeaters
// below add a row on demand, and a model that asks nothing extra and lists
// nothing in its box is a perfectly good model.
$mFields   = $model['fields']     ?? [];
$mContents = $model['contents']   ?? [];
$mMedia    = $model['media_list'] ?? [];
$mediaOptions = $mediaOptions ?? [];
?>

<div class="pagehead">
  <div>
    <h1><?= $isNew ? 'New model' : 'Edit ' . e($model['name']) ?></h1>
    <p class="lede">
      What a boxed release generally is, and what a title made from it starts out already
      filled in with. Everything below is a starting point, not a rule: a title takes a copy
      of it and is freely edited afterwards, and changing the model later does not reach back
      into titles already made from it.
    </p>
  </div>
</div>

<form method="post"
      action="<?= e($isNew ? url('/software-models') : url('/software-models/' . (int) $model['id'])) ?>"
      class="form">
  <?= csrf_field() ?>

  <div class="field" style="margin-bottom:.7rem">
    <label for="name">Name</label>
    <input id="name" name="name" required maxlength="160" value="<?= $v('name') ?>">
  </div>

  <div class="formgrid">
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
    <div class="field field--half">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" data-category-select>
        <option value="">Unfiled</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            data-platform="<?= (int) ($c['platform_id'] ?? 0) ?>"
            <?= (int) ($model['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['path'] !== '' ? $c['path'] : $c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="field">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="3"><?= $v('notes') ?></textarea>
  </div>


  <fieldset data-repeat style="margin-top:1.2rem">
    <legend>Fields it asks</legend>
    <p class="hint" style="margin-top:0">
      Questions a title made from this model is asked, with an optional answer filled in
      already. "Minimum memory" with a hint of "512KB, 1MB, 2MB…" is the shape of it - the
      model says what is worth recording about this kind of release, so nobody has to
      remember to ask.
    </p>
    <table class="table">
      <thead>
        <tr><th style="width:14rem">Label</th><th>Filled in already</th><th>Hint</th><th style="width:3rem"></th></tr>
      </thead>
      <tbody data-repeat-rows>
        <?php foreach ($mFields as $f): ?>
        <tr data-repeat-row>
          <td><input name="field_label[]" maxlength="60" value="<?= e((string) ($f['label'] ?? '')) ?>"></td>
          <td><input name="field_value[]" maxlength="200" value="<?= e((string) ($f['default_value'] ?? '')) ?>"></td>
          <td><input name="field_hint[]" maxlength="160" value="<?= e((string) ($f['hint'] ?? '')) ?>"></td>
          <td class="nowrap">
            <?php
            // Up and down as well as remove.
            //
            // The shared repeater has handled the order all along - the hardware
            // form beside this one offers all three - and these lists shipped
            // with only the + and the x, so the media a release came on could be
            // reordered by retyping it and no other way. Which is the exact fault
            // the one repeater was written to make impossible.
            ?>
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
        <td><input name="field_hint[]" maxlength="160"></td>
        <td class="nowrap">
            <?php
            // Up and down as well as remove.
            //
            // The shared repeater has handled the order all along - the hardware
            // form beside this one offers all three - and these lists shipped
            // with only the + and the x, so the media a release came on could be
            // reordered by retyping it and no other way. Which is the exact fault
            // the one repeater was written to make impossible.
            ?>
            <button type="button" class="btn btn--sm" data-repeat-up title="Move up">&uarr;</button>
            <button type="button" class="btn btn--sm" data-repeat-down title="Move down">&darr;</button>
            <button type="button" class="btn btn--sm" data-repeat-remove>&times;</button>
          </td>
      </tr>
    </template>
    <button type="button" class="btn btn--sm" data-repeat-add>Add a field</button>
  </fieldset>

  <fieldset data-repeat style="margin-top:1.2rem">
    <legend>What the box should hold</legend>
    <p class="hint" style="margin-top:0">
      Manual, registration card, map, poster, the disks themselves. A title made from this
      model gets the list; a copy of that title gets it as ticks, so "this one is missing its
      map" is something the catalogue can actually say.
    </p>
    <table class="table">
      <thead>
        <tr><th style="width:16rem">Item</th><th>Note</th><th style="width:3rem"></th></tr>
      </thead>
      <tbody data-repeat-rows>
        <?php foreach ($mContents as $c): ?>
        <tr data-repeat-row>
          <td><input name="content_label[]" maxlength="120" value="<?= e((string) ($c['label'] ?? '')) ?>"></td>
          <td><input name="content_note[]" maxlength="255" value="<?= e((string) ($c['note'] ?? '')) ?>"></td>
          <td class="nowrap">
            <?php
            // Up and down as well as remove.
            //
            // The shared repeater has handled the order all along - the hardware
            // form beside this one offers all three - and these lists shipped
            // with only the + and the x, so the media a release came on could be
            // reordered by retyping it and no other way. Which is the exact fault
            // the one repeater was written to make impossible.
            ?>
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
        <td><input name="content_label[]" maxlength="120"></td>
        <td><input name="content_note[]" maxlength="255"></td>
        <td class="nowrap">
            <?php
            // Up and down as well as remove.
            //
            // The shared repeater has handled the order all along - the hardware
            // form beside this one offers all three - and these lists shipped
            // with only the + and the x, so the media a release came on could be
            // reordered by retyping it and no other way. Which is the exact fault
            // the one repeater was written to make impossible.
            ?>
            <button type="button" class="btn btn--sm" data-repeat-up title="Move up">&uarr;</button>
            <button type="button" class="btn btn--sm" data-repeat-down title="Move down">&darr;</button>
            <button type="button" class="btn btn--sm" data-repeat-remove>&times;</button>
          </td>
      </tr>
    </template>
    <button type="button" class="btn btn--sm" data-repeat-add>Add an item</button>
  </fieldset>

  <fieldset data-repeat style="margin-top:1.2rem">
    <legend>What it comes on</legend>
    <p class="hint" style="margin-top:0">
      A row per medium, because a boxed release is often more than one - six floppies and a
      CD is two rows, not one sentence. Chosen from the catalogue's own vocabulary rather
      than typed, so "3.5-inch disk" is one thing everywhere and can be counted.
    </p>
    <?php if ($mediaOptions === []): ?>
      <p class="hint">The server did not send its media vocabulary, so this cannot be edited here.</p>
    <?php else: ?>
    <table class="table">
      <thead>
        <tr><th style="width:18rem">Medium</th><th style="width:8rem">How many</th><th style="width:3rem"></th></tr>
      </thead>
      <tbody data-repeat-rows>
        <?php foreach ($mMedia as $md): ?>
        <tr data-repeat-row>
          <td>
            <select name="media_type[]">
              <?php foreach ($mediaOptions as $grp): ?>
                <optgroup label="<?= e((string) ($grp['group'] ?? '')) ?>">
                  <?php foreach ((array) ($grp['values'] ?? []) as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= (string) ($md['medium'] ?? '') === (string) $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input type="number" name="media_qty[]" min="1" max="999" value="<?= (int) ($md['quantity'] ?? 1) ?>"></td>
          <td class="nowrap">
            <?php
            // Up and down as well as remove.
            //
            // The shared repeater has handled the order all along - the hardware
            // form beside this one offers all three - and these lists shipped
            // with only the + and the x, so the media a release came on could be
            // reordered by retyping it and no other way. Which is the exact fault
            // the one repeater was written to make impossible.
            ?>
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
        <td>
          <select name="media_type[]">
            <?php foreach ($mediaOptions as $grp): ?>
              <optgroup label="<?= e((string) ($grp['group'] ?? '')) ?>">
                <?php foreach ((array) ($grp['values'] ?? []) as $opt): ?>
                  <option value="<?= e($opt) ?>"><?= e($opt) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input type="number" name="media_qty[]" min="1" max="999" value="1"></td>
        <td class="nowrap">
            <?php
            // Up and down as well as remove.
            //
            // The shared repeater has handled the order all along - the hardware
            // form beside this one offers all three - and these lists shipped
            // with only the + and the x, so the media a release came on could be
            // reordered by retyping it and no other way. Which is the exact fault
            // the one repeater was written to make impossible.
            ?>
            <button type="button" class="btn btn--sm" data-repeat-up title="Move up">&uarr;</button>
            <button type="button" class="btn btn--sm" data-repeat-down title="Move down">&darr;</button>
            <button type="button" class="btn btn--sm" data-repeat-remove>&times;</button>
          </td>
      </tr>
    </template>
    <button type="button" class="btn btn--sm" data-repeat-add>Add a medium</button>
    <?php endif; ?>
  </fieldset>

  <div class="formactions">
    <button class="btn btn--accent" type="submit"><?= $isNew ? 'Add' : 'Save' ?></button>
    <?php if (!$isNew): ?>
      <a class="btn" href="<?= e(url('/software-models')) ?>">Cancel</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/software-models/' . (int) $model['id'])) ?>" style="margin-top:1.5rem">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <button class="btn" type="submit"
          data-confirm="Remove &quot;<?= e($model['name']) ?>&quot;? Titles already made from it keep everything it filled in - nothing else changes.">
    Remove this model
  </button>
</form>
<?php endif; ?>
