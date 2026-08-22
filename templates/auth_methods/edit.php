<?php /** @var array $method @var array $groups @var array $libraries @var array|null $inspection */
$p = $method['params'] ?? [];
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Authentication</span>
    <h1><?= e($method['name']) ?></h1>
  </div>
</div>

<?php partial('admin_tabs', ['currentPage' => 'auth']) ?>

<?php if (!empty($inspection)): ?>
  <?php partial('ldap_inspection', ['i' => $inspection]); ?>
<?php endif; ?>

<section class="panel">
  <form method="post" action="<?= e(url('/auth-methods/' . (int) $method['id'])) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $method['id'] ?>">

    <div class="formgrid">
      <div class="field field--half">
        <label for="name">Name</label>
        <input id="name" name="name" required maxlength="120" value="<?= e($method['name']) ?>">
      </div>
      <div class="field field--half">
        <label for="sort_order">Order</label>
        <input id="sort_order" name="sort_order" type="number" value="<?= (int) $method['sort_order'] ?>">
      </div>
    </div>

    <div class="formgrid">
      <div class="field field--half">
        <label for="host">Host</label>
        <input id="host" name="host" value="<?= e((string) ($p['host'] ?? '')) ?>">
      </div>
      <div class="field field--third">
        <label for="port">Port</label>
        <input id="port" name="port" type="number" value="<?= (int) ($p['port'] ?? 636) ?>">
      </div>
      <div class="field field--third">
        <span class="label">Certificate</span>
        <label class="checkline" style="margin-top:.4rem">
          <input type="checkbox" name="verify_cert" value="1" <?= !empty($p['verify_cert']) ? 'checked' : '' ?>>
          Validate the server certificate
        </label>
      </div>
    </div>

    <div class="formgrid">
      <div class="field field--half">
        <label for="encryption">Encryption</label>
        <select id="encryption" name="encryption">
          <?php foreach (['ldaps' => 'LDAPS', 'starttls' => 'STARTTLS', 'none' => 'None'] as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= ($p['encryption'] ?? 'ldaps') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--half">
        <label for="base_dn">Base DN</label>
        <input id="base_dn" name="base_dn" value="<?= e((string) ($p['base_dn'] ?? '')) ?>">
      </div>
    </div>

    <div class="formgrid">
      <div class="field field--half">
        <label for="bind_dn">Bind DN</label>
        <input id="bind_dn" name="bind_dn" value="<?= e((string) ($p['bind_dn'] ?? '')) ?>">
      </div>
      <div class="field field--half">
        <label for="bind_password">Bind password</label>
        <input id="bind_password" name="bind_password" type="password" placeholder="Unchanged - leave blank to keep it">
      </div>
    </div>

    <div class="formgrid">
      <div class="field field--half">
        <label for="user_group">User group</label>
        <input id="user_group" name="user_group" value="<?= e((string) ($p['user_group'] ?? '')) ?>" placeholder="access-retrohive">
        <span class="hint">A member of this group can sign in.</span>
      </div>
      <div class="field field--half">
        <label for="admin_group">Administrator group</label>
        <input id="admin_group" name="admin_group" value="<?= e((string) ($p['admin_group'] ?? '')) ?>" placeholder="admin-retrohive">
        <span class="hint">A member of this group signs in as an administrator.</span>
      </div>
    </div>

    <label class="checkline" style="margin-bottom:.4rem">
      <input type="checkbox" name="autocreate" value="1" <?= !empty($p['autocreate']) ? 'checked' : '' ?>>
      Create an account on first sign-in
    </label>
    <label class="checkline" style="margin-bottom:.4rem">
      <input type="checkbox" name="sync_on_login" value="1" <?= !empty($p['sync_on_login']) ? 'checked' : '' ?>>
      Re-apply group membership every sign-in
    </label>

    <div class="field" style="margin-bottom:.7rem">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="2"><?= e((string) ($method['description'] ?? '')) ?></textarea>
    </div>

    <?php
    // The lookup, in this form rather than a panel of its own, so it uses what
    // is on screen - a change can be tried against a real account before it is
    // saved. See the same reasoning on the add form.
    ?>
    <div class="field" style="margin-bottom:.7rem">
      <label for="identifier">Look up a user</label>
      <div style="display:flex;gap:.5rem">
        <input id="identifier" name="identifier" type="text" style="flex:1"
               placeholder="username or email address">
        <button class="btn" type="submit" formaction="<?= e(url('/auth-methods/inspect')) ?>" formnovalidate>Look up</button>
      </div>
    </div>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Save</button>
      <button class="btn" type="submit" formaction="<?= e(url('/auth-methods/test')) ?>" formnovalidate>Test connection</button>
    </div>
  </form>
</section>

<section class="panel">
  <h2 class="panel__title">Group mapping</h2>
  <?php if (!$groups): ?>
    <p class="hint" style="margin:0">No group mappings yet.</p>
  <?php else: ?>
  <table class="table">
    <thead><tr><th>Directory group</th><th>Role</th><th>Default access</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($groups as $g): ?>
        <tr>
          <td class="mono"><?= e($g['group_name']) ?></td>
          <td><?= e(ucfirst($g['role'])) ?></td>
          <td><?= e(ucfirst($g['default_access'])) ?><?php if ($g['library_grants']): ?> <span class="hint">+ <?= count($g['library_grants']) ?> library grant(s)</span><?php endif; ?></td>
          <td style="width:1%">
            <form method="post" action="<?= e(url('/auth-methods/' . (int) $method['id'] . '/groups/' . (int) $g['id'])) ?>">
              <?= csrf_field() ?>
              <button class="btn btn--sm" type="submit" data-confirm="Remove this mapping?">Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/auth-methods/' . (int) $method['id'] . '/groups')) ?>" class="form" style="margin-top:1rem">
    <?= csrf_field() ?>
    <div class="field" style="margin-bottom:.7rem">
      <label for="group_name">Directory group name or DN</label>
      <input id="group_name" name="group_name" required placeholder="cn=retro-team,dc=example,dc=com">
    </div>
    <div class="formgrid">
      <div class="field field--half">
        <label for="role">Role</label>
        <select id="role" name="role">
          <option value="user">Member</option>
          <option value="admin">Administrator</option>
        </select>
      </div>
      <div class="field field--half">
        <label for="default_access">Default library access</label>
        <select id="default_access" name="default_access">
          <?php foreach (['none' => 'None', 'viewer' => 'Viewer', 'contributor' => 'Contributor', 'editor' => 'Editor', 'curator' => 'Curator', 'admin' => 'Admin'] as $val => $label): ?>
            <option value="<?= e($val) ?>"><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="field">
      <label>Per-library access</label>
      <?php foreach ($libraries as $lib): ?>
        <div class="formgrid" style="margin-bottom:.3rem">
          <span style="flex:1"><?= e($lib['name']) ?></span>
          <select name="library[<?= (int) $lib['id'] ?>]" style="flex:1">
            <option value="">Use default above</option>
            <?php foreach (['viewer', 'contributor', 'editor', 'curator', 'admin'] as $lvl): ?>
              <option value="<?= e($lvl) ?>"><?= e(ucfirst($lvl)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Add mapping</button>
    </div>
  </form>
</section>
