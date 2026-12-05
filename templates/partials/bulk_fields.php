<div class="field"><label for="bulk-location">Location</label>
  <select id="bulk-location" name="location">
    <option value="">Keep current location</option>
    <option value="none">Clear location</option>
    <?php foreach ($locations as $id => $name): ?>
      <option value="<?= (int) $id ?>"><?= e($name) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="field"><label for="bulk-condition">Condition</label>
  <select id="bulk-condition" name="condition">
    <option value="">Keep current condition</option>
    <?php foreach (BULK_CONDITIONS as $value => $label): ?>
      <option value="<?= e($value) ?>"><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="field"><label for="bulk-tags">Add tags</label>
  <input id="bulk-tags" name="tags" maxlength="240" placeholder="Separate tags with commas">
</div>
