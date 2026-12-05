<form method="post" action="<?= e(url($formPath)) ?>" class="form">
  <?= csrf_field() ?>
  <div class="formgrid">
    <label class="field field--half">Type
      <select name="kind" required>
        <option value="">Select type</option>
        <?php foreach ($kinds as $kindValue => $label): ?>
          <option value="<?= e($kindValue) ?>" <?= ($record['kind'] ?? '') === $kindValue ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field field--half">Date
      <input type="date" name="happened_on" value="<?= e($record['happened_on'] ?? date('Y-m-d')) ?>" required>
    </label>
  </div>
  <label class="field">Notes
    <textarea name="note" rows="3" maxlength="4000"><?= e($record['note'] ?? '') ?></textarea>
  </label>
  <?php if ($photos !== []): ?>
    <label class="field">Attach a photo already on this item
      <select name="photo_id">
        <option value="">No photo</option>
        <?php foreach ($photos as $photoId => $photo): ?>
          <option value="<?= (int) $photoId ?>" <?= (int) ($record['photo_id'] ?? 0) === (int) $photoId ? 'selected' : '' ?>>
            <?= e(($photo['caption'] ?? '') ?: (($photo['original_name'] ?? '') ?: 'Photo ' . $photoId)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
  <?php endif; ?>
  <?php if (($record['id'] ?? null) === null && $dueOn !== null): ?>
    <label class="checkline">
      <input type="checkbox" name="completed_due_on" value="<?= e($dueOn) ?>"> <?= $repeatMonths === null ? 'Clear the reminder for' : 'Complete and reschedule the check due' ?> <?= e($dueOn) ?>
    </label>
  <?php endif; ?>
  <button type="submit" class="btn btn--accent">Save maintenance record</button>
</form>
