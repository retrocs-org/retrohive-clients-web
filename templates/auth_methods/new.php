<?php
/**
 * Add a directory - the same form the engine's own screen has offered all
 * along, rather than the flatter one this client grew separately.
 *
 * Three fieldsets, because the questions really are three: what to connect to,
 * where to look and as whom, and who gets in and as what. A flat run of twelve
 * fields makes somebody read all twelve to find the two they came for.
 *
 * @var array|null $draft  what was typed, when a test bounced the form back
 */
$draft = $draft ?? [];
$d = fn(string $k, $fallback = '') => e((string) ($draft[$k] ?? $fallback));
// Encrypted unless a bounced draft says otherwise - LDAPS is the answer for
// almost every directory, and starting unticked would teach the wrong default.
$encOn = $draft === [] ? true : (($draft['encryption'] ?? 'ldaps') !== 'none');
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Authentication</span>
    <h1>Add a directory</h1>
  </div>
</div>

<?php partial('admin_tabs', ['currentPage' => 'auth']) ?>

<?php if (!empty($inspection)): ?>
  <?php partial('ldap_inspection', ['i' => $inspection]); ?>
<?php endif; ?>

<section class="panel">
  <form method="post" action="<?= e(url('/auth-methods')) ?>" class="form" data-ldap-form>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="0">

    <fieldset>
      <legend>Directory</legend>
      <div class="formgrid">
        <div class="field field--quarter">
          <label for="name">Name</label>
          <input id="name" name="name" type="text" required maxlength="120"
                 value="<?= $d('name') ?>" placeholder="example.com">
        </div>
        <div class="field field--half">
          <label for="host">Server</label>
          <input id="host" name="host" type="text" value="<?= $d('host') ?>"
                 placeholder="dc01.example.com dc02.example.com">
          <span class="hint">More than one, separated by spaces, is tried in order.</span>
        </div>
        <div class="field field--quarter">
          <label for="type">Type</label>
          <select id="type" name="type" data-ldap-type>
            <option value="ldap" <?= ($draft['type'] ?? 'ldap') === 'ldap' ? 'selected' : '' ?>>LDAP</option>
            <option value="ad"   <?= ($draft['type'] ?? '') === 'ad' ? 'selected' : '' ?>>Active Directory</option>
          </select>
        </div>

        <div class="field field--quarter">
          <span class="label">Encryption</span>
          <label class="checkline">
            <input type="checkbox" name="encrypted" value="1" data-ldap-encrypted
                   <?= $encOn ? 'checked' : '' ?>>
            <span>Encrypted (LDAPS)</span>
          </label>
        </div>
        <div class="field field--tiny">
          <label for="port">Port</label>
          <input id="port" name="port" type="number" value="<?= $d('port', $encOn ? 636 : 389) ?>" data-ldap-port>
        </div>
        <div class="field field--quarter <?= $encOn ? '' : 'field--disabled' ?>" data-cert-field>
          <span class="label">Certificate</span>
          <label class="checkline">
            <input type="checkbox" name="verify_cert" value="1" data-verify-cert
                   <?= $encOn && ($draft === [] || !empty($draft['verify_cert'])) ? 'checked' : '' ?>
                   <?= $encOn ? '' : 'disabled' ?>>
            <span>Validate the server certificate</span>
          </label>
          <span class="hint"><?= $encOn ? '' : 'Nothing to validate on an unencrypted connection.' ?></span>
        </div>
        <div class="field field--tiny">
          <label for="timeout">Timeout</label>
          <input id="timeout" name="timeout" type="number" min="1" max="60" value="<?= $d('timeout', 5) ?>">
        </div>
      </div>
    </fieldset>

    <fieldset>
      <legend>Where to look, and as whom</legend>
      <div class="formgrid">
        <div class="field field--half">
          <label for="base_dn">Base DN</label>
          <input id="base_dn" name="base_dn" type="text" value="<?= $d('base_dn') ?>"
                 placeholder="dc=example,dc=com">
        </div>
        <div class="field field--half">
          <label for="bind_dn">Service account</label>
          <input id="bind_dn" name="bind_dn" type="text" value="<?= $d('bind_dn') ?>"
                 placeholder="cn=retrohive,ou=service,dc=example,dc=com">
          <span class="hint">Blank for an anonymous search.</span>
        </div>
        <div class="field field--half">
          <label for="bind_password">Service account password</label>
          <div class="reveal">
            <input id="bind_password" name="bind_password" type="password" autocomplete="new-password"
                   value="<?= $d('bind_password') ?>" data-reveal-input>
            <button type="button" class="reveal__toggle" data-reveal-toggle
                    aria-label="Show or hide the password">show</button>
          </div>
        </div>
      </div>
    </fieldset>

    <fieldset>
      <legend>Who gets in, and as what</legend>
      <div class="formgrid">
        <div class="field field--half">
          <label for="user_group">User group</label>
          <input id="user_group" name="user_group" type="text" value="<?= $d('user_group') ?>"
                 placeholder="access-retrohive">
          <span class="hint">A member of this group can sign in. Blank means anyone the directory authenticates.</span>
        </div>
        <div class="field field--half">
          <label for="admin_group">Administrator group</label>
          <input id="admin_group" name="admin_group" type="text" value="<?= $d('admin_group') ?>"
                 placeholder="admin-retrohive">
          <span class="hint">A member of this group signs in as an administrator.</span>
        </div>
        <div class="field field--half">
          <span class="label">Behaviour</span>
          <label class="checkline">
            <input type="checkbox" name="autocreate" value="1"
                   <?= $draft === [] || !empty($draft['autocreate']) ? 'checked' : '' ?>>
            <span>Create an account on first sign-in</span>
          </label>
          <label class="checkline">
            <input type="checkbox" name="sync_on_login" value="1"
                   <?= $draft === [] || !empty($draft['sync_on_login']) ? 'checked' : '' ?>>
            <span>Re-apply group membership every sign-in</span>
          </label>
          <label class="checkline">
            <input type="checkbox" name="is_enabled" value="1"
                   <?= !empty($draft['is_enabled']) ? 'checked' : '' ?>>
            <span>Enabled</span>
          </label>
        </div>
        <div class="field field--half">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="2"><?= $d('description') ?></textarea>
        </div>
      </div>
    </fieldset>


    <?php
    // The lookup, in the same form as the test.
    //
    // Deliberately in this form rather than a panel of its own: it uses whatever
    // is on screen, so a directory can be interrogated before it is saved. A
    // separate form would have tested what is stored, and needed a sentence
    // telling somebody to press Save first.
    ?>
    <?php
    // The label sits above the row, not inside it.
    //
    // The button was a sibling of the field, so "align-items: flex-end" lined it
    // up with the bottom of a box that also contained a label and a hint - which
    // is not the bottom of the input. Label out, input and button in one row, and
    // the two line up because they are the only two things in it.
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
      <button class="btn btn--accent" type="submit">Add</button>
      <button class="btn" type="submit" formaction="<?= e(url('/auth-methods/test')) ?>" formnovalidate>Test connection</button>
      <a class="btn" href="<?= e(url('/auth-methods')) ?>">Cancel</a>
    </div>
  </form>
</section>
