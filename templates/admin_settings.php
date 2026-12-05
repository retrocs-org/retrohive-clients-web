<?php /** @var array $sections @var string $activeKey @var array $meta @var array|null $update
       @var array|null $registration @var array|null $mail */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Instance settings</h1>
  </div>
  <?php if (!empty($meta['app_version'])): ?>
    <span class="hint">RetroHive <?= e($meta['app_version']) ?> · PHP <?= e($meta['php_version'] ?? '') ?></span>
  <?php endif; ?>
</div>

<?php partial('admin_tabs', ['current' => $activeKey, 'currentPage' => 'settings']) ?>

<?php if ($activeKey === 'updates'): ?>
  <section class="panel">
    <h2 class="panel__title">Software updates</h2>
    <?php if ($update === null): ?>
      <p class="hint">Could not check.</p>
    <?php else: ?>
      <p>Running <?= e($update['current_version']) ?>.</p>
      <?php if (!empty($update['error'])): ?>
        <p>⚠ <?= e($update['error']) ?></p>
      <?php elseif (!empty($update['no_published_release'])): ?>
        <p>No stable release has been published yet.</p>
      <?php elseif (!empty($update['update_available'])): ?>
        <p>
          ⚠ <?= e($update['latest_version']) ?> is available.
          <?php if (!empty($update['release_url'])): ?>
            <a href="<?= e($update['release_url']) ?>" target="_blank" rel="noopener noreferrer">See the release</a>
          <?php endif; ?>
        </p>
        <?php if (!empty($update['release_notes'])): ?>
          <pre class="release-notes"><?= e((string) $update['release_notes']) ?></pre>
        <?php endif; ?>
        <p class="hint">
          On the server:
          <code>sudo deploy/refresh-retrohive-core.sh <?= e((string) $update['latest_version']) ?></code>
          - it backs up first when the release has migrations.
        </p>
      <?php else: ?>
        <p>✓ Up to date.</p>
      <?php endif; ?>
      <p class="hint">
        <?= !empty($update['checked_at']) ? 'Last checked ' . e($update['checked_at']) . '.' : 'Never checked.' ?>
      </p>
      <form method="post" action="<?= e(url('/admin/update/check')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn--accent" type="submit">Check now</button>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php
// Registration sits on the Security tab.
//
// Who may create an account and who may reach the instance are the same
// subject, and the engine's own screen has always had them together. Rendered
// before the generic section below rather than instead of it, so the Security
// tab reads: who may sign up, then what the instance allows once they have.
//
// `registration` is still accepted as a tab name so an existing bookmark lands
// somewhere sensible rather than on Software updates.
?>
<?php if (in_array($activeKey, ['security', 'registration'], true)): ?>
  <section class="panel">
    <h2 class="panel__title">Who may create an account</h2>
    <?php if ($registration === null): ?>
      <p class="hint">Could not load.</p>
    <?php else: ?>
      <?php $mode = $registration['mode']; ?>
      <form method="post" action="<?= e(url('/admin/registration')) ?>" class="form">
        <?= csrf_field() ?>
        <div class="field">
          <label for="reg-mode">Registration</label>
          <select id="reg-mode" name="mode">
            <option value="closed" <?= $mode === 'closed' ? 'selected' : '' ?>>
              Closed — only administrators create accounts
            </option>
            <option value="public" <?= $mode === 'public' ? 'selected' : '' ?>>
              Open — anybody may sign up, and the sign-in page links to it
            </option>
            <option value="secret" <?= $mode === 'secret' ? 'selected' : '' ?>>
              By address — no link anywhere; you hand out the address below
            </option>
            <?php // Only offered when it can actually work - the same
                  // reasoning the real app's own page gives: a mode
                  // refused on save is a choice that exists only to be
                  // taken away again. ?>
            <?php if (!empty($registration['mail_enabled']) || $mode === 'invite'): ?>
              <option value="invite" <?= $mode === 'invite' ? 'selected' : '' ?>>
                By invitation — you send an email to one person at a time
              </option>
            <?php endif; ?>
          </select>
        </div>

        <div class="field" style="margin-top:1.5rem">
          <label for="reg-approval">Once they have signed up</label>
          <?php $appr = $registration['approval']; ?>
          <select id="reg-approval" name="approval">
            <option value="auto" <?= $appr === 'auto' ? 'selected' : '' ?>>They can sign in straight away</option>
            <?php if (!empty($registration['mail_verified']) || $appr === 'email'): ?>
              <option value="email" <?= $appr === 'email' ? 'selected' : '' ?>>They must confirm their email address first</option>
            <?php endif; ?>
            <option value="admin" <?= $appr === 'admin' ? 'selected' : '' ?>>An administrator must let them in</option>
          </select>
        </div>

        <?php if ($mode === 'secret' && !empty($registration['secret_url'])): ?>
          <div class="field">
            <label for="secret-url">The address</label>
            <input id="secret-url" type="text" readonly value="<?= e($registration['secret_url']) ?>" onclick="this.select()">
            <span class="hint">
              Anybody who has this can create an account. It is not linked from anywhere.
            </span>
          </div>
        <?php endif; ?>

        <div class="formactions">
          <button class="btn btn--accent" type="submit">Save</button>
        </div>
      </form>

      <?php if ($mode === 'secret'): ?>
        <form method="post" action="<?= e(url('/admin/registration')) ?>" style="margin-top:1rem">
          <?= csrf_field() ?>
          <input type="hidden" name="rotate_secret" value="1">
          <button class="btn btn--sm" type="submit"
                  data-confirm="The current address stops working the moment a new one is issued. Anyone who still has the old link will be refused. Continue?">
            Give me a new address
          </button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if (!$sections && $activeKey !== 'updates'): ?>
  <div class="empty"><h2>Could not load settings</h2></div>
<?php else: ?>

<?php
// Logging is drawn on the Security tab, under it.
//
// Where the log goes and how long it is kept is a question about the record of
// who did what, which is the subject of this tab - the engine's own screen has
// always had them together, and a tab apiece made two places to look for one
// thing. The section is still its own panel with its own heading and its own
// form, so nothing about saving it changes.
$showKeys = $activeKey === 'security' ? ['security', 'logging'] : [$activeKey];
?>
<?php foreach ($showKeys as $wantKey): ?>
<?php foreach ($sections as $s): ?>
  <?php if ($s['key'] !== $wantKey) { continue; } ?>

  <?php
  /*
   * Mail is drawn by hand rather than by the loop below.
   *
   * The generic renderer draws a section as a flat column of every field it has,
   * which is right for a set of unrelated switches and wrong here: half these
   * fields only matter depending on another one. Encryption mode is meaningless
   * without encryption, a username and password are meaningless without a
   * sign-in, and shown unconditionally they read as things you have failed to
   * fill in.
   *
   * The engine's own screen has grouped and revealed them for a long time. This
   * is that layout, posting the same field names to the same endpoint - the form
   * contract is unchanged, only the arrangement.
   */
  ?>
  <?php
  /*
   * The instance's own logos, on the General tab.
   *
   * Not a setting in the schema: a setting is a value somebody types, and this
   * is a file somebody drops. It sits under the General panel rather than in it
   * for the same reason - the panel below is one form saving one set of fields,
   * and two upload forms inside it would post to somewhere else entirely.
   */
  ?>
  <?php if ($s['key'] === 'general'): ?>
    <?php
    $logos = instance_logos();
    $logoPanel = function (string $which, string $title, string $blurb, ?string $current): void {
        ?>
        <div class="field field--half">
          <h3 class="subhead" style="margin-top:0"><?= e($title) ?></h3>
          <p class="hint" style="margin-top:0"><?= e($blurb) ?></p>
          <div style="display:flex;gap:.8rem;align-items:flex-start;flex-wrap:wrap">
            <?php if ($current !== null): ?>
              <img src="<?= e($current) ?>" alt=""
                   style="width:5rem;height:5rem;object-fit:contain;background:var(--crust);border:1px solid var(--line);border-radius:var(--r);flex:none">
            <?php else: ?>
              <?php
              // The built-in mark itself, not the word "Built-in".
              //
              // The panel is asking somebody to decide whether to replace a
              // picture, and it was showing them a label instead of the picture
              // they would be replacing.
              $builtIn = $which === 'small' ? '/assets/img/logo-header.png' : '/assets/img/logo-signin.png';
              ?>
              <div style="width:5rem;flex:none;text-align:center">
                <img src="<?= e(asset_url($builtIn)) ?>" alt=""
                     style="width:5rem;height:5rem;object-fit:contain;background:var(--crust);border:1px dashed var(--line);border-radius:var(--r)">
                <div class="hint">Built-in</div>
              </div>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/admin/logo/' . $which)) ?>"
                  enctype="multipart/form-data" style="flex:1;min-width:14rem">
              <?= csrf_field() ?>
              <div class="dropzone" data-dropzone data-dropzone-plain data-max="1">
                <div class="dropzone__prompt">
                  <strong>Drop a picture here</strong>
                  <span>or click to browse</span>
                </div>
                <input name="logo" type="file" accept="image/*">
                <div class="dropzone__list" data-dropzone-list></div>
              </div>
              <div class="formactions">
                <button class="btn btn--accent btn--sm" type="submit">Upload</button>
              </div>
            </form>
          </div>
          <?php if ($current !== null): ?>
            <form method="post" action="<?= e(url('/admin/logo/' . $which)) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="remove">
              <?php // "Reset" rather than "Remove": what happens is the built-in
                    // mark coming back, not the header going blank. ?>
              <button class="btn btn--sm" type="submit"
                      data-confirm="Go back to the built-in mark?">Reset to the built-in</button>
            </form>
          <?php endif; ?>
        </div>
        <?php
    };
    ?>
    <section class="panel">
      <h2 class="panel__title">Logos</h2>
      <div class="formgrid">
        <?php
        $logoPanel('small', 'In the header',
            'Replaces the mark and the name together, since a logo usually contains both. '
          . 'Trimmed and scaled on upload, so any size will do - the empty margin around a '
          . 'mark is removed before it is fitted.',
            $logos['small'] ?? null);
        $logoPanel('large', 'On the sign-in page',
            'Above the sign-in form. Trimmed and scaled the same way, so any size will do.',
            $logos['large'] ?? null);
        ?>
      </div>
    </section>

    <?php
    // The rates the display currency converts by.
    //
    // Choosing a currency used to fetch these as a side effect of saving, which
    // meant a save could sit waiting on the European Central Bank - and it only
    // fetched when there was no rate at all, so the one thing somebody actually
    // wants, "these look stale, get today's", was the case it skipped.
    //
    // A button, on the page where the currency is chosen, so pressing it is
    // somebody asking.
    ?>
    <section class="panel">
      <h2 class="panel__title">Exchange rates</h2>
      <p class="hint" style="margin-top:0">
        Prices quoted in another currency are converted by these. From the
        European Central Bank, published once a day on weekdays.
      </p>
      <?php if (!empty($rates)): ?>
        <p class="hint" style="margin:0 0 .6rem">
          <?= (int) count($rates) ?> held<?php if (!empty($latestRateDate)): ?>, most recently for
            <time datetime="<?= e($latestRateDate) ?>"><?= e($latestRateDate) ?></time><?php endif; ?>.
        </p>
      <?php else: ?>
        <p class="hint" style="margin:0 0 .6rem;color:var(--bad)">
          None held, so nothing can be converted and prices show in whatever
          currency the source quoted.
        </p>
      <?php endif; ?>
      <form method="post" action="<?= e(url('/admin/exchange-rates/refresh')) ?>">
        <?= csrf_field() ?>
        <button class="btn" type="submit">Refresh exchange rates</button>
      </form>
    </section>
  <?php endif; ?>

  <?php if ($s['key'] === 'mail'): ?>
    <?php
    $mailFields = [];
    foreach ($s['fields'] as $f) { $mailFields[$f['name']] = $f; }
    $mv = fn(string $k, $d = '') => (string) ($mailFields[$k]['value'] ?? $d);
    $on = fn(string $k) => !empty($mailFields[$k]['value']);
    $encrypted = $mv('smtp_security') !== '';
    ?>
    <section class="panel">
      <h2 class="panel__title">Mail relay</h2>
      <?php if (!empty($s['help'])): ?><p class="hint"><?= e($s['help']) ?></p><?php endif; ?>

      <form method="post" action="<?= e(url('/admin/settings')) ?>" class="form" data-smtp-form>
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="<?= e($activeKey) ?>">
        <?php
        // The same two hidden lists the generic form sends. A tick box posts
        // nothing when cleared, so the server is told which fields were on the
        // page in order to tell "unticked" from "not shown".
        $boolFields = array_column(array_filter($s['fields'], fn($f) => $f['kind'] === 'bool'), 'name');
        $secretFields = array_column(array_filter($s['fields'], fn($f) => $f['kind'] === 'secret'), 'name');
        ?>
        <input type="hidden" name="_bool_fields" value="<?= e(implode(',', $boolFields)) ?>">
        <input type="hidden" name="_secret_fields" value="<?= e(implode(',', $secretFields)) ?>">

        <div class="field" style="margin-bottom:1.1rem">
          <label class="checkline">
            <input type="checkbox" name="smtp_enabled" value="1" <?= $on('smtp_enabled') ? 'checked' : '' ?>>
            <span><?= e((string) ($mailFields['smtp_enabled']['label'] ?? 'Enable mail support')) ?></span>
          </label>
        </div>

        <?php
        // Everything below hangs off that switch.
        //
        // This section is laid out by hand rather than by the generic field
        // loop, so `shown_when` in the schema does not reach it - the fields are
        // written out here one at a time. One wrapper does the same job: an
        // instance that sends no mail has no use for a relay host, a password
        // and a from-address, and asking for them anyway is how a form teaches
        // people to skip past it.
        //
        // Hidden rather than dropped, for the same reason as the generic loop:
        // the values stay in the form and stay posted, so turning it off and on
        // again does not lose what was typed.
        ?>
        <div data-shown-when="smtp_enabled"<?= $on('smtp_enabled') ? '' : ' style="display:none"' ?>>

        <div class="formgrid">
          <div class="field field--half">
            <label for="smtp_host">Host</label>
            <input id="smtp_host" name="smtp_host" type="text" maxlength="190"
                   value="<?= e($mv('smtp_host')) ?>" placeholder="smtp.example.com">
          </div>
          <div class="field field--quarter">
            <label for="smtp_port">Port</label>
            <input id="smtp_port" name="smtp_port" type="number" min="1" max="65535"
                   value="<?= e($mv('smtp_port', '587')) ?>" data-smtp-port>
          </div>
        </div>

        <?php
        // Room above and below.
        //
        // A tick box is a line of text; the fields around it are boxes with
        // labels. Left in the ordinary flow it sat hard against the field above,
        // reading as a caption for it rather than as its own question.
        ?>
        <div class="field" style="margin:1.1rem 0 .4rem">
          <label class="checkline">
            <?php
            // The engine's schema stores encryption as a mode with '' for none,
            // and its own screen asks the question as a tick plus a mode. Kept
            // that way here: "encrypted, and how" is two answers, and a single
            // three-way select buries the common case in a list.
            ?>
            <input type="checkbox" data-smtp-encrypted <?= $encrypted ? 'checked' : '' ?>>
            <span>Use encryption</span>
          </label>
        </div>
        <?php
        // "None" as a hidden field ahead of the select.
        //
        // Hiding a panel does not stop its inputs submitting, so with the tick
        // cleared the select would still have posted starttls and the setting
        // would never turn off. PHP takes the last value for a repeated name, so
        // this loses to the select whenever the select is enabled - and the
        // script disables the select when encryption is off, which is what makes
        // this one win.
        ?>
        <input type="hidden" name="smtp_security" value="">
        <div class="formgrid" data-smtp-encryption<?= $encrypted ? '' : ' hidden' ?>>
          <div class="field field--half">
            <label for="smtp_security">Encryption mode</label>
            <select id="smtp_security" name="smtp_security" data-smtp-security
                    <?= $encrypted ? '' : 'disabled' ?>>
              <option value="starttls" data-port="587" <?= $mv('smtp_security') === 'starttls' ? 'selected' : '' ?>>
                STARTTLS — plain first, upgraded
              </option>
              <option value="tls" data-port="465" <?= $mv('smtp_security') === 'tls' ? 'selected' : '' ?>>
                TLS — encrypted from the start
              </option>
            </select>
          </div>
        </div>

        <div class="field" style="margin:1.1rem 0 .4rem">
          <label class="checkline">
            <input type="checkbox" name="smtp_auth" value="1" data-smtp-auth <?= $on('smtp_auth') ? 'checked' : '' ?>>
            <span>The relay requires a sign-in</span>
          </label>
        </div>
        <div class="formgrid" data-smtp-credentials<?= $on('smtp_auth') ? '' : ' hidden' ?>>
          <div class="field field--half">
            <label for="smtp_username">Username</label>
            <input id="smtp_username" name="smtp_username" type="text" maxlength="190"
                   value="<?= e($mv('smtp_username')) ?>" autocomplete="off">
          </div>
          <div class="field field--half">
            <label for="smtp_password">Password</label>
            <input id="smtp_password" name="smtp_password" type="password" autocomplete="new-password"
                   placeholder="<?= !empty($mailFields['smtp_password']['is_set']) ? 'unchanged' : '' ?>">
            <span class="hint">Blank leaves the stored one alone.</span>
          </div>
        </div>

        <div class="formgrid">
          <div class="field field--half">
            <label for="smtp_from">From address</label>
            <input id="smtp_from" name="smtp_from" type="email" maxlength="190" value="<?= e($mv('smtp_from')) ?>">
            <span class="hint">Many servers refuse mail whose sender is not an address they host.</span>
          </div>
          <div class="field field--half">
            <label for="smtp_from_name">From name</label>
            <input id="smtp_from_name" name="smtp_from_name" type="text" maxlength="120"
                   value="<?= e($mv('smtp_from_name')) ?>">
          </div>
        </div>

        </div><?php /* the smtp_enabled wrapper */ ?>

        <?php
        // Anything the schema has that this layout does not name explicitly, so
        // a field added to the section later is not silently dropped from the
        // form - which would post it as absent and, for a tick box, clear it.
        $named = ['smtp_enabled','smtp_host','smtp_port','smtp_security','smtp_auth',
                  'smtp_username','smtp_password','smtp_from','smtp_from_name'];
        $rest  = array_values(array_filter($s['fields'], fn($f) => !in_array($f['name'], $named, true)));
        ?>
        <?php foreach ($rest as $f): ?>
          <div class="field" style="margin-bottom:.7rem">
            <?php if ($f['kind'] === 'bool'): ?>
              <label class="checkline">
                <input type="checkbox" name="<?= e($f['name']) ?>" value="1" <?= $f['value'] ? 'checked' : '' ?>>
                <span><?= e($f['label']) ?></span>
              </label>
            <?php else: ?>
              <label for="<?= e($f['name']) ?>"><?= e($f['label']) ?></label>
              <input id="<?= e($f['name']) ?>" name="<?= e($f['name']) ?>" type="text"
                     value="<?= e((string) $f['value']) ?>">
            <?php endif; ?>
            <?php if (!empty($f['help'])): ?><span class="hint"><?= e($f['help']) ?></span><?php endif; ?>
          </div>
        <?php endforeach; ?>

        <div class="formactions">
          <button class="btn btn--accent" type="submit">Save</button>
        </div>
      </form>

      <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">

      <h3 class="subhead">Confirm that mail arrives</h3>
      <?php $m = $mail ?? null; ?>
      <?php if ($m === null): ?>
        <p class="hint">Could not read the mail status.</p>
      <?php else: ?>
        <p class="hint" style="margin-top:0">
          <?php if (!empty($m['verified'])): ?>
            <span style="color:var(--good)">&#10003;</span>
            Confirmed<?= !empty($m['verified_at']) ? ' on ' . e((string) $m['verified_at']) : '' ?>.
            Changing the host, port, encryption, sign-in or from address asks for this
            again - nothing else does.
          <?php else: ?>
            Not confirmed.
          <?php endif; ?>
        </p>

        <div class="formgrid">
          <div class="field field--half">
            <form method="post" action="<?= e(url('/admin/mail/verify')) ?>"
                  style="display:flex;gap:.6rem;align-items:flex-end;flex-wrap:wrap">
              <?= csrf_field() ?>
              <div class="field" style="margin:0;flex:1;min-width:14rem">
                <label for="code_to">Send a code to</label>
                <input id="code_to" name="to" type="email" required
                       value="<?= e((string) ($m['code_to'] ?? '')) ?>" placeholder="you@example.com">
              </div>
              <button class="btn" type="submit"><?= !empty($m['code_pending']) ? 'Send another' : 'Send the code' ?></button>
            </form>
          </div>

          <?php if (!empty($m['code_pending'])): ?>
          <div class="field field--half">
            <form method="post" action="<?= e(url('/admin/mail/verify')) ?>"
                  style="display:flex;gap:.6rem;align-items:flex-end;flex-wrap:wrap">
              <?= csrf_field() ?>
              <div class="field" style="margin:0;flex:1;min-width:10rem">
                <label for="code">The code from that email</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                       maxlength="6" placeholder="123456" required>
                <?php
                // What is actually left, not a flat "half an hour" - a code sent
                // twenty-nine minutes ago has one minute, and saying otherwise
                // sends somebody looking for a code that cannot work.
                $left = (int) ($m['code_expires_in'] ?? 0);
                ?>
                <span class="hint">
                  <?= $left > 60
                      ? 'Good for another ' . (int) round($left / 60) . ' minutes.'
                      : ($left > 0 ? 'Expires in under a minute.' : 'Expired - send another.') ?>
                </span>
              </div>
              <button class="btn btn--accent" type="submit">Confirm</button>
            </form>
          </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php continue; ?>
  <?php endif; ?>

  <section class="panel">
    <h2 class="panel__title"><?= e($s['label']) ?></h2>
    <?php if (!empty($s['help'])): ?><p class="hint"><?= e($s['help']) ?></p><?php endif; ?>

    <?php
    $boolFields = array_column(array_filter($s['fields'], fn($f) => $f['kind'] === 'bool'), 'name');
    $secretFields = array_column(array_filter($s['fields'], fn($f) => $f['kind'] === 'secret'), 'name');
    ?>
    <form method="post" action="<?= e(url('/admin/settings')) ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="tab" value="<?= e($activeKey) ?>">
      <input type="hidden" name="_bool_fields" value="<?= e(implode(',', $boolFields)) ?>">
      <input type="hidden" name="_secret_fields" value="<?= e(implode(',', $secretFields)) ?>">

      <?php
      // Which switches are on, so the fields hanging off them can be hidden.
      //
      // A syslog host to fill in whether or not syslog is on, and SMTP
      // credentials on an instance that sends no mail, are questions nobody will
      // read the answer to - and a form that asks them teaches people to ignore
      // it. `shown_when` on a field names the switch it belongs to.
      $switchOn = [];
      foreach ($s['fields'] as $f) {
          if ($f['kind'] === 'bool') { $switchOn[$f['name']] = (bool) $f['value']; }
      }
      ?>
      <?php foreach ($s['fields'] as $f): ?>
        <?php
        $gate = $f['shown_when'] ?? null;
        // Hidden rather than dropped: the field keeps its place in the form and
        // its value, so turning the switch back on does not lose what was typed.
        // Dropping it would also stop it being posted, and a text field absent
        // from a post is read as "leave it alone" - which is right, but only by
        // accident.
        $hidden = $gate !== null && empty($switchOn[$gate]);
        ?>
        <div class="field" data-shown-when="<?= e((string) $gate) ?>"
             style="margin-bottom:.7rem<?= $hidden ? ';display:none' : '' ?>">
          <?php if ($f['kind'] === 'bool'): ?>
            <label class="checkline">
              <input type="checkbox" name="<?= e($f['name']) ?>" value="1" <?= $f['value'] ? 'checked' : '' ?>>
              <?= e($f['label']) ?>
            </label>
          <?php else: ?>
            <label for="<?= e($f['name']) ?>"><?= e($f['label']) ?></label>
            <?php if ($f['kind'] === 'select'): ?>
              <select id="<?= e($f['name']) ?>" name="<?= e($f['name']) ?>">
                <?php foreach (($f['options'] ?? []) as $opt): ?>
                  <option value="<?= e($opt['value']) ?>" <?= (string) $f['value'] === $opt['value'] ? 'selected' : '' ?>><?= e($opt['label']) ?></option>
                <?php endforeach; ?>
              </select>
            <?php elseif ($f['kind'] === 'secret'): ?>
              <input id="<?= e($f['name']) ?>" name="<?= e($f['name']) ?>" type="password"
                     placeholder="<?= !empty($f['is_set']) ? 'Set - leave blank to keep it' : 'Not set' ?>">
            <?php elseif ($f['kind'] === 'int'): ?>
              <input id="<?= e($f['name']) ?>" name="<?= e($f['name']) ?>" type="number"
                     value="<?= e((string) $f['value']) ?>"
                     <?= isset($f['min']) ? 'min="' . (int) $f['min'] . '"' : '' ?>
                     <?= isset($f['max']) ? 'max="' . (int) $f['max'] . '"' : '' ?>>
            <?php elseif ($f['kind'] === 'url'): ?>
              <input id="<?= e($f['name']) ?>" name="<?= e($f['name']) ?>" type="url"
                     value="<?= e((string) $f['value']) ?>" <?= isset($f['max']) ? 'maxlength="' . (int) $f['max'] . '"' : '' ?>>
            <?php else: ?>
              <input id="<?= e($f['name']) ?>" name="<?= e($f['name']) ?>"
                     value="<?= e((string) $f['value']) ?>" <?= isset($f['max']) ? 'maxlength="' . (int) $f['max'] . '"' : '' ?>>
            <?php endif; ?>
            <?php if (!empty($f['help'])): ?><span class="hint"><?= e($f['help']) ?></span><?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <div class="formactions">
        <button class="btn btn--accent" type="submit">Save</button>
      </div>
    </form>
  </section>
<?php endforeach; ?>
<?php endforeach; ?>

<script>
// Switches hide the fields that hang off them, without a save in between.
//
// The template hides them on the way out, which is enough for a page somebody
// loads - but turning "Enable sending logs to syslog host" off and watching the
// host, port and protocol sit there unchanged says the switch did nothing.
//
// Every gated field carries `data-shown-when` naming its switch, so this needs
// no list of its own: adding a field to the schema with `shown_when` makes it
// behave without touching this.
(function () {
    'use strict';
    var gated = document.querySelectorAll('[data-shown-when]');
    if (!gated.length) { return; }

    function apply(name) {
        var box = document.querySelector('input[type=checkbox][name="' + name + '"]');
        if (!box) { return; }
        for (var i = 0; i < gated.length; i++) {
            if (gated[i].getAttribute('data-shown-when') === name) {
                gated[i].style.display = box.checked ? '' : 'none';
            }
        }
    }

    var seen = {};
    for (var i = 0; i < gated.length; i++) {
        var name = gated[i].getAttribute('data-shown-when');
        if (!name || seen[name]) { continue; }
        seen[name] = true;
        var box = document.querySelector('input[type=checkbox][name="' + name + '"]');
        if (!box) { continue; }
        box.addEventListener('change', (function (n) {
            return function () { apply(n); };
        }(name)));
    }
}());
</script>

<?php endif; ?>
