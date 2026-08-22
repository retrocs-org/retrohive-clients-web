<?php /** @var array $users @var array $libraries @var array|null $subject @var array $grants */
$levels = ['viewer' => 'Library Viewer', 'contributor' => 'Library Contributor',
           'editor' => 'Library Editor', 'curator' => 'Library Curator', 'admin' => 'Library Administrator'];
// Static, and matching the engine's own access_description() word for
// word: not exposed by the API, and rarely-changing enough that
// duplicating it here beats an API round trip just for a tooltip.
$descriptions = [
    'none'        => 'No access at all.',
    'viewer'      => 'Read entries and photos.',
    'contributor' => 'Add entries, and edit or delete the ones they added.',
    'editor'      => "Add entries, and edit or delete anyone's.",
    'curator'     => 'Everything an editor can, plus the data structures - locations, companies, platforms, categories, models and environments.',
    'admin'       => "Everything a curator can, plus members and the library's maintenance jobs - but not owners.",
];
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Your account</span>
    <h1>Library access</h1>
  </div>
</div>

<p class="lede">
  Each account's access is a row per library and nothing else. "No access" means no membership
  row at all, so the list below is the whole of what an account can reach. A personal library
  always keeps its own owner, whatever is set here.
</p>

<div class="cols cols--main">
  <div>
    <?php if ($subject === null): ?>
      <section class="panel">
        <h2 class="panel__title">Pick an account</h2>
        <table class="table">
          <thead><tr><th>Account</th><th>Role</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>
                  <?= e($u['display_name'] ?: $u['username']) ?>
                  <br><span class="mono hint" style="font-size:.75rem"><?= e($u['username']) ?></span>
                </td>
                <td><span class="chip"><?= e(ucfirst($u['role'])) ?></span></td>
                <td style="text-align:right">
                  <?php if ($u['role'] === 'admin'): ?>
                    <span class="mono hint" style="font-size:.75rem">everything</span>
                  <?php else: ?>
                    <a class="btn btn--sm" href="<?= e(url('/access', ['user' => (int) $u['id']])) ?>">Edit access</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php else: ?>
    <section class="panel">
      <h2 class="panel__title"><?= e($subject['display_name'] ?: $subject['username']) ?> — <?= e(ucfirst($subject['role'])) ?></h2>

      <?php if ($subject['role'] === 'admin'): ?>
        <p class="hint" style="margin:0">
          Administrators reach every library by design, so there is nothing to set here. Change
          the role on the Instance Users screen first to restrict this account.
        </p>
      <?php else: ?>
      <form method="post" action="<?= e(url('/access')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" value="<?= (int) $subject['id'] ?>">

        <table class="table">
          <thead><tr><th>Library</th><th style="width:60%">Access</th></tr></thead>
          <tbody>
            <?php foreach ($libraries as $lib):
              $current = $grants[(string) $lib['id']] ?? $grants[(int) $lib['id']] ?? 'none';
              if ($current === 'owner'): ?>
                <tr>
                  <td>
                    <span style="display:inline-block;width:8px;height:14px;border-radius:1px;vertical-align:-2px;margin-right:.5rem;background:<?= e($lib['color'] ?? $lib['accent_color'] ?? '#89b4fa') ?>"></span>
                    <?= e($lib['name']) ?>
                  </td>
                  <td class="hint">Owner - not changed here</td>
                </tr>
                <?php continue; ?>
              <?php endif; ?>
              <tr>
                <td>
                  <span style="display:inline-block;width:8px;height:14px;border-radius:1px;vertical-align:-2px;margin-right:.5rem;background:<?= e($lib['color'] ?? $lib['accent_color'] ?? '#89b4fa') ?>"></span>
                  <?= e($lib['name']) ?>
                  <?php if (!empty($lib['is_personal'])): ?>
                    <span class="chip" style="margin-left:.4rem">personal</span>
                  <?php elseif (($lib['kind'] ?? '') === 'public'): ?>
                    <span class="chip" style="margin-left:.4rem">shared</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div style="display:flex;gap:1rem;flex-wrap:wrap;font-size:.85rem">
                    <label class="checkline" title="<?= e($descriptions['none']) ?>">
                      <input type="radio" name="access[<?= (int) $lib['id'] ?>]" value="none" <?= $current === 'none' ? 'checked' : '' ?>>
                      No access
                    </label>
                    <?php foreach ($levels as $val => $label): ?>
                      <label class="checkline" title="<?= e($descriptions[$val] ?? '') ?>">
                        <input type="radio" name="access[<?= (int) $lib['id'] ?>]" value="<?= e($val) ?>" <?= $current === $val ? 'checked' : '' ?>>
                        <?= e($label) ?>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div class="formactions">
          <button class="btn btn--accent" type="submit">Save access</button>
          <a class="btn" href="<?= e(url('/access')) ?>">Back to accounts</a>
        </div>
      </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

  <aside>
    <section class="panel">
      <h2 class="panel__title">How it resolves</h2>
      <p class="hint" style="margin-top:0">
        Each library's own setting is what applies - there's no instance-wide default any more.
        The result is capped by the account's own role, so a member never gains write access
        however a library is configured.
      </p>
      <dl class="spec">
        <dt>Admin</dt><dd>Everything, always</dd>
        <dt>Editor</dt><dd>Up to read and write</dd>
        <dt>Viewer</dt><dd>Read at most</dd>
      </dl>
    </section>

    <section class="panel">
      <h2 class="panel__title">What this affects</h2>
      <p class="hint" style="margin:0">
        Libraries an account cannot read are hidden from browsing, search, the dashboard totals,
        and the API - including a phone's own sync, so a device never learns that an entry it
        cannot see was deleted.
      </p>
    </section>
  </aside>
</div>
