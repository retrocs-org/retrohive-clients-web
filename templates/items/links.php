<?php /** @var array $item @var array $contains @var array $inside @var array $relations @var string $q @var array $results */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><a href="<?= e(url('/items/' . (int) $item['id'])) ?>">&larr; <?= e($item['title']) ?></a></span>
    <h1>Related items</h1>
  </div>
</div>

<div class="cols cols--main">
  <div>
    <section class="panel">
      <h2 class="panel__title">This contains</h2>
      <?php if (!$contains): ?>
        <p class="hint" style="margin:0">Nothing yet.</p>
      <?php else: ?>
        <table class="table table--plain">
          <?php foreach ($contains as $l): ?>
            <tr>
              <td><a href="<?= e(url('/items/' . (int) $l['id'])) ?>"><?= e($l['title']) ?></a></td>
              <td class="hint"><?= e($relations[$l['relation']] ?? $l['relation']) ?></td>
              <td style="width:1%">
                <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/links/' . (int) $l['link_id'])) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn--sm" type="submit" data-confirm="Remove this relation?">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </section>

    <section class="panel">
      <h2 class="panel__title">This is inside</h2>
      <?php if (!$inside): ?>
        <p class="hint" style="margin:0">Nothing yet.</p>
      <?php else: ?>
        <table class="table table--plain">
          <?php foreach ($inside as $l): ?>
            <tr>
              <td><a href="<?= e(url('/items/' . (int) $l['id'])) ?>"><?= e($l['title']) ?></a></td>
              <td class="hint"><?= e($relations[$l['relation']] ?? $l['relation']) ?></td>
              <td style="width:1%">
                <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/links/' . (int) $l['link_id'])) ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn--sm" type="submit" data-confirm="Remove this relation?">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </section>
  </div>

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
</div>
