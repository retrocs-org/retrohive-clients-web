<?php /** @var array $item @var array $images */

/*
 * The pictures on an entry, and everything done to them.
 *
 * The entry page shows a strip and links here. That is the shape the mobile
 * clients have, and the reason is the same: looking at an entry and working on
 * its photographs are different jobs, and the second one wants room.
 */

$domain     = $item['domain'] ?? '';
$isHardware = $domain === 'hardware';
$canEdit    = !empty($item['can_edit']);

// The same names the phones use. One vocabulary across three clients.
$officialLabel = [
    'hardware' => 'Stock photos',
    'software' => 'Release artwork',
    'video'    => 'Cover art',
    'audio'    => 'Sleeve art',
][$domain] ?? 'Release artwork';

$personalLabel = ['hardware' => 'User photos'][$domain] ?? 'User photos and scans';

$imageKinds = ['box_front' => 'Box front', 'box_back' => 'Box back', 'box_spine' => 'Spine',
               'media' => 'Media', 'manual' => 'Manual', 'extras' => 'Extras',
               'screenshot' => 'Screenshot', 'unit' => 'The hardware itself', 'other' => 'Other'];

$official = [];
$personal = [];
foreach ($images as $img) {
    if (($img['provenance'] ?? 'personal') === 'official') { $official[] = $img; } else { $personal[] = $img; }
}
?>

<p class="hint" style="margin-bottom:.8rem">
  <a href="<?= e(url('/items/' . (int) $item['id'])) ?>">&larr; <?= e($item['title']) ?></a>
</p>

<h1 style="margin:0 0 1.2rem">Photos</h1>

<?php
/*
 * One picture, with everything that can be done to it.
 *
 * Bigger than the strip on the entry page - this is where somebody is looking
 * at what a photograph actually is, and a 6rem square is a thumbnail of a
 * corner.
 */
$card = function (array $img, string $other) use ($item, $canEdit, $imageKinds) {
    $isPrimary = !empty($img['is_primary']);
    $waiting   = ($img['approval_state'] ?? 'approved') === 'pending';
    ?>
    <div class="panel" style="padding:.8rem;<?= $isPrimary ? 'outline:2px solid var(--accent-2)' : '' ?>">
      <a href="<?= e($img['urls']['original'] ?? '#') ?>"
         data-full="<?= e($img['urls']['original'] ?? '') ?>"
         data-caption="<?= e(trim(($img['kind_label'] ?? '') . ' ' . ($img['caption'] ?? ''))) ?>"
         target="_blank" rel="noopener noreferrer">
        <img src="<?= e($img['urls']['display'] ?? $img['urls']['thumb'] ?? '') ?>"
             alt="<?= e($img['caption'] ?? '') ?>"
             style="width:100%;max-height:14rem;object-fit:contain;border-radius:6px;display:block">
      </a>

      <p class="hint" style="margin:.5rem 0 0">
        <?= e($img['kind_label'] ?? 'Other') ?><?php
        if ($isPrimary): ?> &middot; cover<?php endif;
        if ($waiting): ?> &middot; waiting for approval<?php endif; ?>
      </p>

      <?php if ($canEdit): ?>
        <?php
        // Kind and caption in one form, because they are the same question
        // asked twice - what is this, and what would you call it. Saving one
        // and not the other is two round trips for one thought.
        ?>
        <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/images/' . (int) $img['id'])) ?>"
              class="form" style="margin-top:.5rem">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="describe">
          <select name="kind" style="width:100%">
            <?php foreach ($imageKinds as $val => $lbl): ?>
              <option value="<?= e($val) ?>" <?= ($img['kind'] ?? '') === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
          <input name="caption" type="text" maxlength="200" placeholder="Caption"
                 value="<?= e($img['caption'] ?? '') ?>" style="width:100%;margin-top:.4rem">
          <button class="btn btn--sm" type="submit" style="margin-top:.4rem">Save</button>
        </form>

        <p style="margin:.5rem 0 0;display:flex;gap:.4rem;flex-wrap:wrap">
          <?php
          // Not offered on one waiting for approval: it is not visible to
          // anybody else yet, so making it the cover would show a gap where the
          // picture is.
          ?>
          <?php if (!$isPrimary && !$waiting): ?>
            <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/images/' . (int) $img['id'])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="cover">
              <button class="btn btn--sm" type="submit">Make cover</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/images/' . (int) $img['id'])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="move">
            <input type="hidden" name="provenance" value="<?= e($other) ?>">
            <button class="btn btn--sm" type="submit">
              Move to <?= $other === 'official' ? 'the artwork' : 'user photos' ?>
            </button>
          </form>
          <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/images/' . (int) $img['id'])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <button class="btn btn--sm" type="submit"
                    data-confirm="Remove this photo? This cannot be undone.">Remove</button>
          </form>
        </p>
      <?php endif; ?>
    </div>
    <?php
};

$uploader = function (string $provenance, string $label) use ($item, $isHardware, $imageKinds) {
    ?>
    <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/images')) ?>"
          enctype="multipart/form-data" class="form" style="margin-top:.8rem">
      <?= csrf_field() ?>
      <input type="hidden" name="provenance" value="<?= e($provenance) ?>">
      <div class="formgrid">
        <div class="field field--half">
          <label><?= e($label) ?></label>
          <input name="file" type="file" accept="image/*" required>
        </div>
        <div class="field field--quarter">
          <label>What it shows</label>
          <select name="kind">
            <?php foreach ($imageKinds as $val => $lbl): ?>
              <option value="<?= e($val) ?>"
                      <?= $val === ($isHardware ? 'unit' : 'box_front') ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field field--quarter">
          <label>Caption <span class="hint">optional</span></label>
          <input name="caption" type="text" maxlength="200" placeholder="The disc, after cleaning">
        </div>
      </div>
      <div class="formactions">
        <button class="btn btn--accent" type="submit">Add</button>
      </div>
    </form>
    <?php
};

$half = function (string $heading, array $shots, string $other, string $provenance)
        use ($card, $uploader, $canEdit) {
    ?>
    <section class="panel" style="margin-bottom:1.2rem" data-gallery>
      <h2 class="panel__title"><?= e($heading) ?></h2>
      <?php if ($shots === []): ?>
        <p class="hint">Nothing here yet.</p>
      <?php else: ?>
        <div class="photogrid">
          <?php foreach ($shots as $img) { $card($img, $other); } ?>
        </div>
      <?php endif; ?>
      <?php if ($canEdit) { $uploader($provenance, 'Add'); } ?>
    </section>
    <?php
};

$half($officialLabel, $official, 'personal', 'official');
$half($personalLabel, $personal, 'official', 'personal');
