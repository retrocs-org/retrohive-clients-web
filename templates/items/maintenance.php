<?php
$records = $maintenance['data'] ?? [];
$kinds = $maintenance['meta']['kinds'] ?? [];
$dueOn = $maintenance['meta']['due_on'] ?? null;
$repeatMonths = $maintenance['meta']['repeat_months'] ?? null;
$photos = array_column(array_filter($images, fn(array $image) =>
    ($image['approval_state'] ?? 'approved') === 'approved'), null, 'id');
$maintenancePath = '/items/' . (int) $item['id'] . '/maintenance';
?>
<section class="panel" id="maintenance">
  <h2 class="panel__title">Maintenance history</h2>

  <?php if (($item['status'] ?? '') === 'owned'): ?>
    <?php if ($dueOn !== null): ?><p>Next check <time datetime="<?= e($dueOn) ?>"><?= e($dueOn) ?></time></p><?php endif; ?>
    <?php if ($canEdit): ?>
      <form method="post" class="form" action="<?= e(url($maintenancePath . '-reminder')) ?>">
        <?= csrf_field() ?>
        <label class="field">Next maintenance date
          <input type="date" name="due_on" value="<?= e($dueOn ?? '') ?>">
        </label>
        <label class="field">Repeat every (months)
          <input type="number" name="repeat_months" min="1" max="120" value="<?= e((string) ($repeatMonths ?? '')) ?>">
        </label>
        <p class="hint">Leave the interval blank for a one-time reminder. Leave the date blank to clear the schedule.</p>
        <button class="btn btn--sm">Save reminder</button>
      </form>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($records === []): ?>
    <p class="hint">No maintenance work has been logged yet.</p>
  <?php endif; ?>

  <?php foreach ($records as $record): ?>
    <article>
      <h3><?= e($kinds[$record['kind']] ?? $record['kind']) ?> ·
        <time datetime="<?= e($record['happened_on']) ?>"><?= e($record['happened_on']) ?></time></h3>
      <?php if (!empty($record['note'])): ?>
        <p><?= nl2br(e($record['note'])) ?></p>
      <?php endif; ?>
      <?php if (isset($photos[$record['photo_id'] ?? 0]['urls']['display'])): ?>
        <?php $photo = $photos[$record['photo_id']]; ?>
        <p>
          <a href="<?= e($photo['urls']['display']) ?>">
            <img src="<?= e($photo['urls']['thumb'] ?? $photo['urls']['display']) ?>"
                 alt="<?= e(($photo['caption'] ?? '') ?: 'Maintenance photo') ?>" width="120" loading="lazy">
          </a>
        </p>
      <?php endif; ?>
      <?php if ($canEdit): ?>
        <details>
          <summary>Edit record</summary>
          <?php $formPath = $maintenancePath . '/' . (int) $record['id']; ?>
          <?php require __DIR__ . '/maintenance-form.php'; ?>
          <form method="post" action="<?= e(url($formPath . '/delete')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--sm" data-confirm="Remove this maintenance record?">Remove record</button>
          </form>
        </details>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>

  <?php if ($canEdit && $kinds !== []): ?>
    <details>
      <summary>Log maintenance</summary>
      <?php $record = []; $formPath = $maintenancePath; ?>
      <?php require __DIR__ . '/maintenance-form.php'; ?>
    </details>
  <?php endif; ?>
</section>
