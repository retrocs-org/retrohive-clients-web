<div class="pagehead">
  <div><span class="eyebrow"><?= e($library['name']) ?></span><h1>Quick add</h1></div>
</div>
<?php $formValue = static fn(string $key): string => is_string($_POST[$key] ?? null)
    ? $_POST[$key] : (string) ($draft[$key] ?? ($key === 'location_id' ? $presetLocation : '')); ?>
<?php if ($drafts !== null): ?>
  <p><a class="btn" href="<?= e(url('/items/quick-add', ['library' => $library['slug'], 'capture' => '1'])) ?>">Open capture queue</a></p>
  <?php partial('quick_drafts', ['drafts' => $drafts, 'library' => $library]); ?>
<?php endif; ?>
<section class="panel">
  <form method="post" action="<?= e(url('/items/quick-add', ['library' => $library['slug']])) ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <?php if (isset($draft['id'])): ?>
      <input type="hidden" name="draft_id" value="<?= (int) $draft['id'] ?>">
      <input type="hidden" name="revision" value="<?= e($draft['revision']) ?>">
    <?php endif; ?>
    <div class="field">
      <label for="quick-photo">Photo (optional)</label>
      <input id="quick-photo" type="file" name="photo" accept="image/*" capture="environment">
      <?php if (isset($draft['photo'])): ?>
        <label class="checkline"><input type="checkbox" name="remove_photo" value="1">
          Remove saved photo (<?= e($draft['photo']['name']) ?>)
        </label>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="quick-title">Title</label>
      <input id="quick-title" name="title" maxlength="220" required value="<?= e($formValue('title')) ?>">
    </div>
    <?php foreach (['platform' => $platforms, 'category' => $categories, 'location' => $locations] as $type => $options):
        $key = $type . '_id'; ?>
      <div class="field">
        <label for="quick-<?= e($type) ?>"><?= e(ucfirst($type)) ?><?= $type === 'location' ? ' (optional)' : '' ?></label>
        <select id="quick-<?= e($type) ?>" name="<?= e($key) ?>" <?= $type === 'location' ? '' : 'required' ?>>
          <option value=""><?= $type === 'location' ? 'No location' : 'Choose ' . e($type) ?></option>
          <?php foreach ($options as $option): ?>
            <option value="<?= (int) $option['id'] ?>" <?= (string) $option['id'] === $formValue($key) ? 'selected' : '' ?>>
              <?= e($option['path'] ?? $option['breadcrumb'] ?? $option['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endforeach; ?>
    <p class="hint"><?= $drafts === null ? 'This version of Core Engine keeps one draft in the current session.' : 'Drafts are private to your account and available on other devices.' ?> Draft photos can be up to 2 MB.</p>
    <div class="formactions">
      <button class="btn btn--accent" name="action" value="publish" type="submit">Add to collection</button>
      <button class="btn" name="action" value="draft" type="submit" formnovalidate>Save draft</button>
      <?php if ($draft !== []): ?>
        <button class="btn" name="action" value="discard" type="submit" formnovalidate>Discard draft</button>
      <?php endif; ?>
    </div>
  </form>
</section>
