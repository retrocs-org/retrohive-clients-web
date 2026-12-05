<?php /** @var array $item @var array $contains @var array $inside @var array $relations @var string $q @var array $results */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><a href="<?= e(url('/items/' . (int) $item['id'])) ?>">&larr; <?= e($item['title']) ?></a></span>
    <h1>Where is it used?</h1>
  </div>
</div>

<?php
$canEditLinks = !empty($item['can_edit']);
$groups = [
    [$inside, ['installed_in' => 'Installed in', 'spare_for' => 'Spare for',
               'bundled_with' => 'Supplied with', 'connects_to' => 'Connects to']],
    [$contains, ['installed_in' => 'Installed peripherals', 'spare_for' => 'Stored spares',
                 'bundled_with' => 'Bundled items', 'connects_to' => 'Connected items']],
];
$compatibility = in_array($item['kind'] ?? '', ['peripheral', 'game', 'application'], true)
    ? ($item['compatibility']['names'] ?? []) : [];
?>
<div class="<?= $canEditLinks ? 'cols cols--main' : '' ?>">
  <div>
    <?php if (!empty($item['location']['name'])): ?>
      <section class="panel">
        <h2 class="panel__title">Stored at</h2>
        <p><?= e(($item['location']['path'] ?? '') ?: $item['location']['name']) ?></p>
      </section>
    <?php endif; ?>
    <?php if ($compatibility !== []): ?>
      <section class="panel">
        <h2 class="panel__title">Recorded compatibility</h2>
        <ul>
          <?php foreach ($compatibility as $model): ?><li><?= e($model) ?></li><?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
    <?php if (!$contains && !$inside): ?>
      <section class="panel"><p class="hint">No related items have been recorded.</p></section>
    <?php endif; ?>
    <?php foreach ($groups as [$links, $headings]): ?>
      <?php foreach ($headings as $relation => $heading): ?>
        <?php $related = array_filter($links, fn(array $link) => $link['relation'] === $relation); ?>
        <?php if ($related === []) { continue; } ?>
        <section class="panel">
          <h2 class="panel__title"><?= e($heading) ?></h2>
          <table class="table table--plain">
            <?php foreach ($related as $l): ?>
              <tr>
                <td>
                  <a href="<?= e(url('/items/' . (int) $l['id'])) ?>"><?= e($l['title']) ?></a>
                  <?php if (!empty($l['note'])): ?><div class="hint"><?= e($l['note']) ?></div><?php endif; ?>
                </td>
                <td class="hint"><?= e(($l['location']['path'] ?? '') ?: ($l['location']['name'] ?? '')) ?></td>
                <?php if ($canEditLinks): ?>
                  <td style="width:1%">
                    <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/links/' . (int) $l['link_id'])) ?>">
                      <?= csrf_field() ?>
                      <button class="btn btn--sm" type="submit" data-confirm="Remove this relation?"
                              aria-label="Remove relation to <?= e($l['title']) ?>">&times;</button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </table>
        </section>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>

  <?php if ($canEditLinks): ?>
  <div>
    <section class="panel">
      <h2 class="panel__title">Find an entry to relate</h2>
      <form method="get" action="<?= e(url('/items/' . (int) $item['id'] . '/links')) ?>" class="form">
        <div class="field" style="margin-bottom:.7rem">
          <label for="q">Search</label>
          <input id="q" name="q" value="<?= e($q) ?>" placeholder="Title, developer, catalog number...">
        </div>
        <div class="formactions">
          <button class="btn btn--accent" type="submit">Search</button>
        </div>
      </form>
    </section>

    <?php if ($q !== ''): ?>
    <section class="panel">
      <h2 class="panel__title">Results for &ldquo;<?= e($q) ?>&rdquo;</h2>
      <?php if (!$results): ?>
        <p class="hint" style="margin:0">Nothing matched.</p>
      <?php else: ?>
        <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/links')) ?>" class="form">
          <?= csrf_field() ?>
          <?php foreach ($results as $r): ?>
            <label class="checkline" style="margin-bottom:.4rem">
              <input type="radio" name="other_id" value="<?= (int) $r['id'] ?>" required>
              <?= e($r['title']) ?>
              <span class="hint">— <?= e($r['platform']['name'] ?? '') ?></span>
            </label>
          <?php endforeach; ?>

          <div class="formgrid" style="margin-top:.8rem">
            <div class="field field--half">
              <label for="direction">Direction</label>
              <select id="direction" name="direction">
                <option value="contains">This contains the one picked above</option>
                <option value="inside">This is inside the one picked above</option>
              </select>
            </div>
            <div class="field field--half">
              <label for="relation">Relation</label>
              <select id="relation" name="relation">
                <?php foreach ($relations as $val => $label): ?>
                  <option value="<?= e($val) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="field">
            <label for="note">Note</label>
            <input id="note" name="note" maxlength="255">
          </div>
          <div class="formactions">
            <button class="btn btn--accent" type="submit">Relate it</button>
          </div>
        </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
