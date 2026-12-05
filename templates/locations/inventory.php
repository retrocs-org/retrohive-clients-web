<?php $path = '/locations/inventory'; ?>
<div class="pagehead">
  <div>
    <a class="eyebrow" href="<?= e(url('/locations')) ?>">Locations</a>
    <h1>Shelf inventory</h1>
  </div>
  <?php if ($canStart && !empty($quickAddLocation)): ?>
    <a class="btn" href="<?= e(url('/items/quick-add', [
        'library' => $library['slug'], 'location_id' => $quickAddLocation,
    ])) ?>">Quick add to this shelf</a>
  <?php endif; ?>
</div>

<?php if ($inventory === null): ?>
  <?php if ($saved !== []): ?>
    <section class="panel">
      <h2 class="panel__title">Saved inventories</h2>
      <table class="table">
        <thead><tr><th>Location</th><th>Started</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($saved as $entry): ?>
            <tr>
              <td><a href="<?= e(url($path, ['inventory' => $entry['id']])) ?>"><?= e($entry['location_name']) ?></a></td>
              <td><?= e(substr($entry['started_at'], 0, 10)) ?></td>
              <td><?= $entry['finished_at'] !== null ? 'Finished ' . e(substr($entry['finished_at'], 0, 10)) : 'In progress' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endif; ?>
  <section class="panel">
    <?php if ($locations === []): ?>
      <p>Add a location to start an inventory.</p>
    <?php elseif ($canStart): ?>
      <form method="get" class="form" action="<?= e(url($path)) ?>">
        <label class="field">Scan or enter a shelf label
          <input name="label" required>
        </label>
        <button class="btn">Find shelf</button>
      </form>
      <form method="post" class="form" action="<?= e(url($path)) ?>">
        <?= csrf_field() ?>
        <label class="field">Location
          <select name="location_id" required>
            <option value="">Choose a location</option>
            <?php foreach ($locations as $place): ?>
              <option value="<?= (int) $place['id'] ?>" <?= (int) $place['id'] === $selectedLocation ? 'selected' : '' ?>><?= str_repeat('&nbsp;', (int) $place['depth'] * 2) ?><?= e($place['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <p class="hint">The checklist includes this location and its sublocations.</p>
        <button class="btn btn--accent" name="action" value="start">Start inventory</button>
      </form>
    <?php endif; ?>
  </section>
<?php else: ?>
  <?php
  $seen = $inventory['seen'];
  $confirmed = array_filter($seen, fn(array $item) => !$item['unexpected']);
  $unexpected = array_filter($seen, fn(array $item) => $item['unexpected']);
  $missing = array_diff_key($inventory['expected'], $seen);
  ?>
  <section class="panel">
    <h2 class="panel__title"><?= e($inventory['location_name']) ?></h2>
    <a class="btn btn--sm" href="<?= e(url($path, ['inventory' => 0])) ?>">All inventories</a>
    <?php if ($inventory['can_edit']): ?>
    <form method="get" class="form" action="<?= e(url($path)) ?>">
      <input type="hidden" name="inventory" value="<?= (int) $inventory['id'] ?>">
      <label class="field">Look up by
        <select name="mode">
          <option value="barcode" <?= $mode === 'barcode' ? 'selected' : '' ?>>Barcode</option>
          <option value="title" <?= $mode === 'title' ? 'selected' : '' ?>>Title</option>
        </select>
      </label>
      <label class="field">Barcode, copy label, or title
        <input name="q" value="<?= e($search) ?>" required autofocus>
      </label>
      <button class="btn btn--accent">Find item</button>
    </form>
    <?php if ($search !== '' && $matches === []): ?><p>No owned items matched.</p><?php endif; ?>
    <?php foreach ($matches as $item): ?>
      <form method="post" action="<?= e(url($path)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="inventory_id" value="<?= (int) $inventory['id'] ?>">
        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
        <button class="btn btn--sm" name="action" value="confirm">Confirm <?= e($item['title']) ?></button>
        <span class="hint"><?= e(($item['location']['path'] ?? '') ?: ($item['location']['name'] ?? 'No location')) ?></span>
      </form>
    <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="panel">
    <h2 class="panel__title">Confirmed (<?= count($confirmed) ?>)</h2>
    <?php foreach ($confirmed as $id => $item): ?>
      <p><a href="<?= e(url('/items/' . $id)) ?>"><?= e($item['title']) ?></a>
        <?= !empty($item['moved']) ? ' · Moved to this location' : '' ?></p>
    <?php endforeach; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title">Expected but not seen (<?= count($missing) ?>)</h2>
    <?php foreach ($missing as $id => $title): ?>
      <p><a href="<?= e(url('/items/' . $id)) ?>"><?= e($title) ?></a></p>
    <?php endforeach; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title">Found somewhere unexpected (<?= count($unexpected) ?>)</h2>
    <?php foreach ($unexpected as $id => $item): ?>
      <p><a href="<?= e(url('/items/' . $id)) ?>"><?= e($item['title']) ?></a> · Recorded at <?= e($item['location']) ?></p>
      <?php if ($item['editable']): ?>
        <form method="post" action="<?= e(url($path)) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="inventory_id" value="<?= (int) $inventory['id'] ?>">
        <input type="hidden" name="item_id" value="<?= (int) $id ?>">
          <button class="btn btn--sm" name="action" value="move">Move to <?= e($inventory['location_name']) ?></button>
        </form>
      <?php endif; ?>
    <?php endforeach; ?>
  </section>

  <?php if ($inventory['can_edit']): ?>
    <form method="post" action="<?= e(url($path)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="inventory_id" value="<?= (int) $inventory['id'] ?>">
      <button class="btn" name="action" value="finish" data-confirm="Finish this inventory?">Finish inventory</button>
    </form>
  <?php endif; ?>
<?php endif; ?>
