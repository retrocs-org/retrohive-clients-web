<?php
/** @var array|null $title @var array $platforms @var array $categories */
$v = fn(string $key, $fallback = '') => field_value((array) $title, $key, $fallback);
$isNew = $title === null;
?>

<div class="pagehead">
  <div>
    <h1><?= $isNew ? 'New title' : 'Edit ' . e($title['name']) ?></h1>
    <p class="lede">
      What the thing is, as against the copy you own.
      <?php if (!$isNew): ?>Copies of this title, box contents, and other
      releases of the same work are managed on the engine's own site for
      now - see this title's page there for those.<?php endif; ?>
    </p>
  </div>
</div>

<form method="post"
      action="<?= e($isNew ? url('/titles') : url('/titles/' . (int) $title['id'])) ?>"
      class="form">
  <?= csrf_field() ?>

  <div class="formgrid">
    <div class="field field--half">
      <label for="name">Name</label>
      <input id="name" name="name" required maxlength="220" value="<?= $v('name') ?>">
    </div>
    <div class="field field--half">
      <label for="subtitle">Subtitle</label>
      <input id="subtitle" name="subtitle" maxlength="220" value="<?= $v('subtitle') ?>">
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <label for="sort_name">Sort as</label>
      <input id="sort_name" name="sort_name" maxlength="220" value="<?= $v('sort_name') ?>">
      <span class="hint">&ldquo;Bard's Tale, The&rdquo;, so the list sorts where you expect.</span>
    </div>
    <div class="field field--half">
      <label for="platform_id">Platform</label>
      <select id="platform_id" name="platform_id" data-platform-select required>
        <option value="">Choose one</option>
        <?php foreach ($platforms as $p): ?>
          <option value="<?= (int) $p['id'] ?>"
            <?= (int) ($title['platform']['id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
            <?= e($p['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <span class="hint">A title is per machine. The other versions link to each other automatically.</span>
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--third">
      <label for="category_id">Type</label>
      <select id="category_id" name="category_id" data-category-select>
        <option value="">Unfiled</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            data-platform="<?= (int) ($c['platform_id'] ?? 0) ?>"
            <?= (int) ($title['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['path'] !== '' ? $c['path'] : $c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field--third">
      <label for="developer">Developer</label>
      <input id="developer" name="developer" maxlength="255" value="<?= $v('developer') ?>">
      <span class="hint">A plain name - a matching company is found or made.</span>
    </div>
    <div class="field field--third">
      <label for="publisher">Publisher</label>
      <input id="publisher" name="publisher" maxlength="255" value="<?= $v('publisher') ?>">
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--third">
      <label for="release_year">Year</label>
      <input id="release_year" name="release_year" type="number" min="1950" max="2100"
             value="<?= $v('release_year') ?>">
    </div>
    <div class="field field--third">
      <label for="release_date">Release date</label>
      <input id="release_date" name="release_date" type="date" value="<?= $v('release_date') ?>">
    </div>
    <div class="field field--third">
      <label for="language">Language</label>
      <input id="language" name="language" maxlength="80" value="<?= $v('language') ?>">
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <label for="region">Region</label>
      <input id="region" name="region" maxlength="80" value="<?= $v('region') ?>">
    </div>
    <div class="field field--half">
      <label for="external_url">External link</label>
      <input id="external_url" name="external_url" type="url" maxlength="500" value="<?= $v('external_url') ?>">
    </div>
  </div>

  <div class="field">
    <label for="synopsis">Synopsis</label>
    <textarea id="synopsis" name="synopsis" rows="4"><?= $v('synopsis') ?></textarea>
  </div>

  <div class="formactions">
    <button class="btn btn--accent" type="submit"><?= $isNew ? 'Add title' : 'Save' ?></button>
    <?php if (!$isNew): ?>
      <a class="btn" href="<?= e(url('/titles/' . (int) $title['id'])) ?>">Cancel</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$isNew): ?>
<section class="panel" style="margin-top:1.5rem">
  <h2 class="panel__title">Credits</h2>
  <?php if (!$creditRoles): ?>
    <p class="hint" style="margin:0">
      No credit roles apply to this title's category yet - file it under a category first,
      or add roles for its domain under <a href="<?= e(url('/credit-roles')) ?>">Credit roles</a>.
    </p>
  <?php endif; ?>

  <?php if ($credits): ?>
    <table class="table table--plain" style="margin-bottom:1rem">
      <thead><tr><th>Role</th><th>Who</th><th style="width:1%"></th></tr></thead>
      <tbody>
        <?php foreach ($credits as $c): ?>
          <tr>
            <td><?= e($c['role']['name'] ?? '') ?></td>
            <td><?= e($c['holder']['name'] ?? '') ?>
              <span class="hint">(<?= e($c['holder']['type'] ?? '') ?>)</span></td>
            <td>
              <form method="post" action="<?= e(url('/titles/' . (int) $title['id'] . '/credits')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="credit_id" value="<?= (int) $c['id'] ?>">
                <button class="btn btn--sm" type="submit"
                        data-confirm="Remove this credit?">&times;</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <?php if ($creditRoles): ?>
  <form method="post" action="<?= e(url('/titles/' . (int) $title['id'] . '/credits')) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="formgrid">
      <div class="field field--third">
        <label for="credit-role">Role</label>
        <select id="credit-role" name="role_id" required>
          <?php foreach ($creditRoles as $r): ?>
            <option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--third">
        <label for="credit-person">Person</label>
        <select id="credit-person" name="person_id">
          <option value="">—</option>
          <?php foreach ($people as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--third">
        <label for="credit-company">Or company</label>
        <select id="credit-company" name="company_id">
          <option value="">—</option>
          <?php foreach ($companies as $co): ?>
            <option value="<?= (int) $co['id'] ?>"><?= e($co['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <span class="hint">Choose a person or a company, not both - not in this list yet? Add one under <a href="<?= e(url('/people')) ?>">People</a> or <a href="<?= e(url('/companies')) ?>">Companies</a> first.</span>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Add credit</button>
    </div>
  </form>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/titles/' . (int) $title['id'])) ?>" style="margin-top:1.5rem">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <button class="btn" type="submit"
          data-confirm="Remove &quot;<?= e($title['name']) ?>&quot;? Any copies keep their own details rather than being removed too.">
    Remove this title
  </button>
</form>
<?php endif; ?>

<script>
/* Disables Type until a platform is chosen, deliberately different from the
 * proven original this form is otherwise built from - that one shows every
 * platform's categories at once rather than an empty-feeling list, and
 * calls that the correct fallback. Asked for here specifically, so it lives
 * as its own small script rather than edited into the copied narrowing
 * function above it, which stays exactly what it was copied as.
 *
 * Safe regardless of what Type already held: Platform is required, so the
 * form cannot actually submit without one, and by the time it does, Type is
 * enabled again and its value goes with the rest of the fields as normal. */
(function () {
  'use strict';
  var plat = document.getElementById('platform_id');
  var cat  = document.getElementById('category_id');
  if (!plat || !cat) { return; }

  function sync() {
    cat.disabled = !plat.value;
  }

  plat.addEventListener('change', sync);
  sync();
})();
</script>
