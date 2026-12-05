<?php /** @var array $rows @var array $library @var array $subtrees */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>Locations</h1>
  </div>
  <div class="pagehead__actions">
    <a class="btn" href="<?= e(url('/locations/inventory')) ?>">Shelf inventory</a>
    <a class="btn" href="<?= e(url('/labels')) ?>">Print QR labels</a>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'locations']) ?>

<section class="panel">
  <?php
  // Above the list, and called what it makes.
  //
  // It was at the foot, under however many places somebody already has - so on a
  // shelf with forty of them, adding the forty-first meant scrolling past all
  // forty. The list is the thing you read; the form is the thing you came to
  // use, and reading has a scrollbar while using did not.
  //
  // "Add a location", because the screen, the nav entry and the table heading
  // all say location and only this one said place.
  ?>
  <h2 class="panel__title">Add a location</h2>
  <form method="post" action="<?= e(url('/locations')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="formgrid">
      <div class="field field--third">
        <label for="new-name">Name</label>
        <input id="new-name" name="name" type="text" maxlength="120" required
               placeholder="Computer room, Cabinet, Shelf 2, Box A">
      </div>
      <div class="field field--third">
        <label for="new-parent">Part of</label>
        <select id="new-parent" name="parent_id">
          <option value="">Top level</option>
          <?php foreach ($rows as $opt): ?>
            <option value="<?= (int) $opt['id'] ?>">
              <?= str_repeat('&nbsp;&nbsp;', (int) $opt['depth']) ?><?= e($opt['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--third">
        <label for="new-floor">Floor</label>
        <input id="new-floor" name="floor_level" type="number" min="-9" max="99" step="1" placeholder="—">
        <span class="hint">Blank inherits.</span>
      </div>
      <div class="field formgrid--wide">
        <label for="new-notes">Notes</label>
        <input id="new-notes" name="notes" type="text" maxlength="255"
               placeholder="Behind the door, needs a stepladder">
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit" name="action" value="save">Add it</button>
    </div>
  </form>
</section>


<section class="panel">
  <h2 class="panel__title">What you have</h2>

  <?php if (!$rows): ?>
    <p class="hint" style="margin-bottom:0">
      Nothing yet. Add a room below, then add what is in it by choosing that
      room as its parent.
    </p>
  <?php else: ?>
  <table class="table table--plain">
    <thead>
      <tr>
        <th>Place</th>
        <th style="width:16rem">Part of</th>
        <th style="width:8rem">Floor</th>
        <th style="width:1%"></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): $rid = (int) $r['id']; ?>
      <tr>
        <form method="post" action="<?= e(url('/locations')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $rid ?>">
          <td>
            <div style="display:flex;align-items:center;gap:.5rem">
              <span style="width:<?= (int) $r['depth'] * 1.2 ?>rem"></span>
              <input type="text" name="name" maxlength="120" value="<?= e($r['name']) ?>" required>
            </div>
          </td>
          <td>
            <select name="parent_id">
              <option value="">Top level</option>
              <?php foreach ($rows as $opt):
                  // Nothing may be moved inside itself or inside something it
                  // already contains; offering it and refusing afterwards is
                  // a worse conversation than not offering it.
                  if (in_array((int) $opt['id'], $subtrees[$rid] ?? [$rid], true)) continue; ?>
                <option value="<?= (int) $opt['id'] ?>"
                        <?= (int) ($r['parent_id'] ?? 0) === (int) $opt['id'] ? 'selected' : '' ?>>
                  <?= str_repeat('&nbsp;&nbsp;', (int) $opt['depth']) ?><?= e($opt['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </td>
          <td>
            <?php
            // Blank shows what it inherits, as the placeholder.
            //
            // An empty box with a tooltip about inheritance explains the rule
            // and answers nothing: the question is "what floor is this place
            // on", and the engine already knows - it walks the ancestry for the
            // item screens. The em dash means nothing above says either.
            $inheritedFloor = $r['floor_inherited'] ?? false;
            $shownFloor     = $r['floor_effective'] ?? null;
            ?>
            <input type="number" name="floor_level" min="-9" max="99" step="1"
                   value="<?= $r['floor_level'] === null ? '' : (int) $r['floor_level'] ?>"
                   placeholder="<?= $inheritedFloor && $shownFloor !== null ? (int) $shownFloor : '—' ?>"
                   title="Blank inherits from whatever it is part of. 0 is the entrance level; below it is negative.">
          </td>
          <td style="white-space:nowrap">
            <a class="btn btn--sm" href="<?= e(url('/labels', ['location' => $rid])) ?>">QR label</a>
            <button class="btn btn--sm" type="submit" name="action" value="save">Save</button>
            <button class="btn btn--sm" type="submit" name="action" value="delete"
                    data-confirm="Remove &quot;<?= e($r['name']) ?>&quot;? This only works while nothing is filed in it or in anything beneath it.">
              &times;
            </button>
          </td>
        </form>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
