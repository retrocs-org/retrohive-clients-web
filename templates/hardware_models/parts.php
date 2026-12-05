<?php $path = '/hardware-models/' . (int) $meta['model']['id'] . '/parts'; ?>
<div class="pagehead">
  <div>
    <a class="eyebrow" href="<?= e(url('/hardware-models')) ?>">Machine models</a>
    <h1>Spare-parts finder</h1>
    <p><?= e($meta['model']['name']) ?></p>
  </div>
</div>

<section class="panel">
  <?php if ($parts === []): ?>
    <p>No owned parts have recorded compatibility with this model.</p>
  <?php else: ?>
    <table class="table">
      <thead><tr><th>Part</th><th>Library</th><th>Location</th><th>Installed in</th><th>Spare for</th><th>Compatibility evidence</th></tr></thead>
      <tbody>
      <?php foreach ($parts as $part): ?>
        <tr>
          <td><a href="<?= e(url('/items/' . (int) $part['id'])) ?>"><?= e($part['title']) ?></a></td>
          <td><?= e($part['library']) ?></td>
          <td><?= e($part['location'] ?? 'Unrecorded') ?></td>
          <td>
            <?php if ($part['installed_in'] !== null): $host = $part['installed_in']; ?>
              <a href="<?= e(url('/items/' . (int) $host['id'])) ?>"><?= e($host['title']) ?></a>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td>
            <?php foreach ($part['spare_for'] as $host): ?>
              <div><a href="<?= e(url('/items/' . (int) $host['id'])) ?>"><?= e($host['title']) ?></a></div>
            <?php endforeach; ?>
            <?php if ($part['spare_for'] === []): ?>—<?php endif; ?>
          </td>
          <td>
            <?php
            $evidence = $part['evidence'] ?? null;
            $evidenceKinds = ['tested' => 'Tested', 'requirements' => 'Requirements', 'reference' => 'Reference'];
            ?>
            <?php if ($evidence !== null): ?>
              <strong><?= e($evidenceKinds[$evidence['kind']] ?? '') ?></strong>
              <p><?= nl2br(e($evidence['note'])) ?></p>
              <?php if (!empty($evidence['reference_url'])): ?>
                <p><a href="<?= e($evidence['reference_url']) ?>">Reference link</a></p>
              <?php endif; ?>
            <?php endif; ?>
            <?php if (!empty($part['can_edit_evidence'])): ?>
              <details>
                <summary><?= $evidence === null ? 'Add evidence' : 'Edit evidence' ?></summary>
                <form method="post" class="form" action="<?= e(url($path . '/' . (int) $part['id'] . '/evidence')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="page" value="<?= (int) $meta['page'] ?>">
                  <label class="field">Evidence type
                    <select name="kind">
                      <?php foreach ($evidenceKinds as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($evidence['kind'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                  <label class="field">Notes
                    <textarea name="note" rows="3" maxlength="4000" required><?= e($evidence['note'] ?? '') ?></textarea>
                  </label>
                  <label class="field">Reference URL
                    <input type="url" name="reference_url" maxlength="1000" value="<?= e($evidence['reference_url'] ?? '') ?>">
                  </label>
                  <button class="btn btn--sm" name="action" value="save">Save evidence</button>
                  <?php if ($evidence !== null): ?>
                    <button class="btn btn--sm" name="action" value="clear" formnovalidate
                            data-confirm="Clear this compatibility evidence?">Clear evidence</button>
                  <?php endif; ?>
                </form>
              </details>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <nav aria-label="Results pages">
    <?php if ($meta['page'] > 1): ?>
      <a class="btn" href="<?= e(url($path, ['page' => $meta['page'] - 1])) ?>">Previous</a>
    <?php endif; ?>
    <?php if ($meta['has_more']): ?>
      <a class="btn" href="<?= e(url($path, ['page' => $meta['page'] + 1])) ?>">Next</a>
    <?php endif; ?>
  </nav>
</section>
