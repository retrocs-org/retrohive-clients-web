<?php /** @var array $tokens @var string|null $freshToken */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Your account</span>
    <h1>App access</h1>
  </div>
</div>

<?php if ($freshToken !== null): ?>
<section class="panel">
  <h2 class="panel__title">Your new token</h2>
  <p class="mono" style="word-break:break-all;background:var(--panel-2,#181825);padding:.6rem;border-radius:6px">
    <?= e($freshToken) ?>
  </p>
  <p class="hint">Copy it now - it is not shown again.</p>
</section>
<?php endif; ?>

<div class="cols cols--main" style="grid-template-columns:minmax(280px,1fr) minmax(0,2fr)">
  <section class="panel">
    <h2 class="panel__title">New token</h2>
    <form method="post" action="<?= e(url('/tokens')) ?>" class="form">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:.7rem">
        <label for="name">Name</label>
        <input id="name" name="name" maxlength="120" required placeholder="My phone">
      </div>
      <div class="field" style="margin-bottom:.7rem">
        <label for="scope">Scope</label>
        <select id="scope" name="scope">
          <option value="write">Read and write</option>
          <option value="read">Read only</option>
        </select>
      </div>
      <div class="field" style="margin-bottom:.7rem">
        <label for="platform">Platform</label>
        <input id="platform" name="platform" maxlength="40" placeholder="iOS">
      </div>
      <div class="field" style="margin-bottom:.7rem">
        <label for="expires_at">Expires on</label>
        <input id="expires_at" name="expires_at" type="date" min="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>">
        <span class="hint">Leave blank for a token that never expires.</span>
      </div>
      <div class="formactions">
        <button class="btn btn--accent" type="submit">Create token</button>
      </div>
    </form>
  </section>

  <section class="panel">
    <h2 class="panel__title">What you have</h2>
    <?php if (!$tokens): ?>
      <p class="hint" style="margin:0">No tokens yet.</p>
    <?php else: ?>
    <table class="table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Scope</th>
          <th>Last used</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tokens as $t): ?>
        <tr>
          <td><?= e($t['name']) ?><?php if (!empty($t['platform'])): ?> <span class="hint">(<?= e($t['platform']) ?>)</span><?php endif; ?></td>
          <td class="mono"><?= e($t['scope']) ?></td>
          <td class="hint"><?= e($t['last_used_at'] ?? 'Never') ?></td>
          <td>
            <?php if (!empty($t['revoked_at'])): ?>
              <span class="hint">Revoked</span>
            <?php elseif (!empty($t['expires_at'])): ?>
              <span class="hint">Expires <?= e(substr($t['expires_at'], 0, 10)) ?></span>
            <?php else: ?>
              Active
            <?php endif; ?>
          </td>
          <td style="width:1%">
            <?php if (empty($t['revoked_at'])): ?>
            <form method="post" action="<?= e(url('/tokens')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="revoke">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <button class="btn btn--sm" type="submit"
                      data-confirm="Revoke &quot;<?= e($t['name']) ?>&quot;? That device loses access on its next request.">
                Revoke
              </button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
</div>
