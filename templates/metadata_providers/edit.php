<?php /** @var array $provider @var array $credentials */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Metadata source</span>
    <h1><?= e($provider['name']) ?></h1>
  </div>
</div>

<?php partial('admin_tabs', ['currentPage' => 'metadata']) ?>

<section class="panel">
  <form method="post" action="<?= e(url('/metadata-providers/' . (int) $provider['id'])) ?>" class="form">
    <?= csrf_field() ?>

    <div class="field" style="margin-bottom:.7rem">
      <label for="priority">Priority</label>
      <input id="priority" name="priority" type="number" value="<?= (int) $provider['priority'] ?>">
      <span class="hint">Lower goes first when more than one source is asked.</span>
    </div>

    <?php if ($credentials): ?>
    <div class="field" style="margin-bottom:.9rem">
      <label>Credentials</label>
      <?php foreach ($credentials as $key => $spec): ?>
        <?php
        $credLabel = (string) ($spec['label'] ?? $key);
        $isSecret  = !empty($spec['secret']);
        $hasValue  = trim((string) ($provider['params'][$key] ?? '')) !== '';
        ?>
        <div style="margin-bottom:.5rem">
          <label for="cred-<?= e($key) ?>" style="font-size:.85rem;color:var(--faint)"><?= e($credLabel) ?></label>
          <?php if ($isSecret): ?>
            <input id="cred-<?= e($key) ?>" name="cred_<?= e($key) ?>"
                   type="password" autocomplete="off"
                   placeholder="<?= $hasValue ? 'Already set - leave blank to keep it' : '' ?>">
          <?php else: ?>
            <input id="cred-<?= e($key) ?>" name="cred_<?= e($key) ?>"
                   type="text" autocomplete="off"
                   value="<?= e((string) ($provider['params'][$key] ?? '')) ?>">
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (array_filter($credentials, fn($s) => !empty($s['secret']))): ?>
        <?php // The one sentence worth keeping: a blank secret field is not the
              // stored value in disguise, and somebody who does not know that
              // will think saving has wiped their key. ?>
        <span class="hint" style="display:block">Blank leaves the stored one alone.</span>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="field">
      <label>Other parameters</label>
      <div id="param-rows">
        <?php foreach (($provider['params'] ?? []) as $key => $value): ?>
          <?php if (isset($credentials[$key])) { continue; } // shown above instead ?>
          <div class="param-row" style="display:flex;gap:.5rem;margin-bottom:.4rem">
            <input type="text" name="param_key[]" value="<?= e((string) $key) ?>" style="flex:1">
            <input type="text" name="param_value[]" value="<?= e((string) $value) ?>" style="flex:2">
            <button type="button" class="btn btn--sm" data-remove>&times;</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn btn--sm" id="param-add">+ Add a row</button>
      <span class="hint" style="display:block;margin-top:.3rem">A row with no key is dropped when you save. Params only ever add or update here - removing a row does not delete that key from what's stored, since a save is authoritative only for the keys it actually sends.</span>
    </div>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Save</button>
    </div>
  </form>
</section>

<script>
(function () {
  'use strict';
  var list = document.getElementById('param-rows');
  var add  = document.getElementById('param-add');
  if (!list || !add) { return; }

  function wireRemove(row) {
    var btn = row.querySelector('[data-remove]');
    if (btn) { btn.addEventListener('click', function () { row.remove(); }); }
  }
  Array.prototype.forEach.call(list.querySelectorAll('.param-row'), wireRemove);

  add.addEventListener('click', function () {
    var row = document.createElement('div');
    row.className = 'param-row';
    row.style.display = 'flex';
    row.style.gap = '.5rem';
    row.style.marginBottom = '.4rem';
    row.innerHTML =
      '<input type="text" name="param_key[]" style="flex:1">' +
      '<input type="text" name="param_value[]" style="flex:2">' +
      '<button type="button" class="btn btn--sm" data-remove>&times;</button>';
    list.appendChild(row);
    wireRemove(row);
    row.querySelector('input').focus();
  });
})();
</script>
