<?php
/**
 * The company editor, as a panel on the manage page rather than a page of its
 * own - so the manage menu stays above it and a curator moving between
 * companies, categories and platforms never loses their place.
 *
 * The same fields and the same layout the separate page had; what changed is
 * where it sits, and that the logo can be dropped on it.
 *
 * @var array|null $company
 */
$v = fn(string $key, $fallback = '') => field_value((array) $company, $key, $fallback);
$isNew = $company === null;
$makesNow = $company['makes'] ?? [];
?>

<section class="panel" id="company-editor">
  <h2 class="panel__title"><?= $isNew ? 'New company' : 'Edit ' . e($company['name']) ?></h2>

<form method="post"
      action="<?= e($isNew ? url('/companies') : url('/companies/' . $company['slug'])) ?>"
      class="form">
  <?= csrf_field() ?>

  <div class="field" style="margin-bottom:.7rem">
    <label for="name">Name</label>
    <input id="name" name="name" required maxlength="255" value="<?= $v('name') ?>">
  </div>

  <div class="field" style="margin-bottom:.7rem">
    <label class="checkline">
      <input type="checkbox" name="makes[]" value="hardware" <?= in_array('hardware', $makesNow, true) ? 'checked' : '' ?>>
      Hardware — machines, cards, peripherals
    </label>
    <label class="checkline">
      <input type="checkbox" name="makes[]" value="software" <?= in_array('software', $makesNow, true) ? 'checked' : '' ?>>
      Software — games, applications
    </label>
    <label class="checkline">
      <input type="checkbox" name="makes[]" value="video" <?= in_array('video', $makesNow, true) ? 'checked' : '' ?>>
      Video — movies, TV shows
    </label>
    <label class="checkline">
      <input type="checkbox" name="makes[]" value="audio" <?= in_array('audio', $makesNow, true) ? 'checked' : '' ?>>
      Audio — albums, artists
    </label>
    <span class="hint">Decides which pickers offer this company. A firm that did more than one, like Sony across hardware and audio, wants each ticked.</span>
  </div>

  <div class="formgrid">
    <div class="field field--third">
      <label for="country">Country</label>
      <input id="country" name="country" maxlength="80" value="<?= $v('country') ?>">
    </div>
    <div class="field field--third">
      <label for="founded_year">Founded</label>
      <input id="founded_year" name="founded_year" type="number" value="<?= $v('founded_year') ?>">
    </div>
    <div class="field field--third">
      <label for="defunct_year">Closed</label>
      <input id="defunct_year" name="defunct_year" type="number" value="<?= $v('defunct_year') ?>">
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
    <a class="btn" href="<?= e(url('/companies')) ?>">Cancel</a>
  </div>
</form>


<?php if (!$isNew): ?>
  <?php
  /*
   * The logo, dropped on rather than browsed to.
   *
   * The same drop zone the entry photos use, so there is one way to give this
   * application a picture rather than one per screen. Only when editing: an
   * upload needs a company to attach to, and a new one has none until it is
   * saved.
   */
  $logo = $company['logo'] ?? null;
  ?>
  <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">
  <h3 class="subhead">Logo</h3>
  <div style="display:flex;gap:1rem;align-items:flex-start;flex-wrap:wrap">
    <?php if (!empty($logo['thumb'])): ?>
      <img src="<?= e($logo['thumb']) ?>" alt=""
           style="width:6rem;height:6rem;object-fit:contain;background:var(--crust);border:1px solid var(--line);border-radius:var(--r);flex:none">
    <?php else: ?>
      <span style="width:6rem;height:6rem;border:1px dashed var(--line);border-radius:var(--r);flex:none;display:flex;align-items:center;justify-content:center;color:var(--faint);font-size:.7rem">None</span>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/companies/' . $company['slug'] . '/logo')) ?>"
          enctype="multipart/form-data" style="flex:1;min-width:18rem">
      <?= csrf_field() ?>
      <div class="dropzone" data-dropzone data-dropzone-plain data-max="1">
        <div class="dropzone__prompt">
          <strong>Drop a logo here</strong>
          <span>or click to browse</span>
        </div>
        <span class="dropzone__hint">Shown small, so anything legible at thumbnail size will do.</span>
        <input name="logo" type="file" accept="image/*">
        <div class="dropzone__list" data-dropzone-list></div>
      </div>
      <div class="formactions">
        <button class="btn btn--accent btn--sm" type="submit">Upload</button>
      </div>
    </form>
  </div>
  <?php if (!empty($logo['thumb'])): ?>
    <form method="post" action="<?= e(url('/companies/' . $company['slug'] . '/logo')) ?>" style="margin-top:.4rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="remove_logo">
      <button class="btn btn--sm" type="submit" data-confirm="Remove this logo?">Remove the logo</button>
    </form>
  <?php endif; ?>
<?php endif; ?>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/companies/' . $company['slug'])) ?>" style="margin-top:1.5rem">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <button class="btn" type="submit"
          data-confirm="Remove &quot;<?= e($company['name']) ?>&quot;? Refused while a catalogue entry still names this as developer or publisher.">
    Remove this company
  </button>
</form>
<?php endif; ?>
</section>
