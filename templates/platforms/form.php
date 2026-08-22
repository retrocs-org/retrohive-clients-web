<?php /** @var array $vendors @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>New platform</h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn" href="<?= e(url('/platforms')) ?>">Back</a>
  </div>
</div>

<section class="panel">
  <form method="post" action="<?= e(url('/platforms')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
      <label for="new-name">Name</label>
      <input id="new-name" name="name" type="text" maxlength="120" required placeholder="Amiga">
      <span class="hint">Just the machine. The maker goes below.</span>
    </div>
    <div class="field">
      <label for="new-vendor">Company</label>
      <select id="new-vendor" name="vendor_id">
        <option value="">Not set</option>
        <?php foreach ($vendors as $v): ?>
          <option value="<?= (int) $v['id'] ?>"><?= e($v['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!$vendors): ?>
        <span class="hint">
          No company in this library is marked as making hardware. Open
          <a href="<?= e(url('/companies')) ?>">Companies</a> and tick <em>Hardware</em>
          on the ones that built machines.
        </span>
      <?php endif; ?>
    </div>
    <div class="formgrid">
      <div class="field field--half">
        <label for="new-year">Introduced</label>
        <input id="new-year" name="year_introduced" type="number" min="1940">
      </div>
      <div class="field field--half">
        <label for="new-color">Colour</label>
        <input id="new-color" name="accent_color" type="color" value="#a6adc8">
      </div>
      <div class="field field--full">
        <label>Sections</label>
        <input type="hidden" name="domains_shown" value="1">
        <span class="hint" style="display:block;margin-bottom:.3rem">
          Which browsers this appears in. A VHS label belongs to Video and nothing
          else; a home computer usually to Hardware and Software both.
        </span>
        <div>
          <?php foreach (['hardware' => 'Hardware', 'software' => 'Software',
                          'video' => 'Video', 'audio' => 'Audio'] as $d => $dLabel): ?>
            <label class="checkline" style="display:inline-flex;margin-right:.7rem">
              <?php // Hardware and Software ticked to start with, matching the
                    // column's own default - most platforms added by hand are
                    // machines, and this is the answer that was forced before. ?>
              <input type="checkbox" name="domains[]" value="<?= e($d) ?>"
                     <?= in_array($d, ['hardware', 'software'], true) ? 'checked' : '' ?>>
              <span><?= e($dLabel) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit" name="action" value="save">Add it</button>
    </div>
  </form>
</section>
