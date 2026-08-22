<?php /** @var array $library @var array $members @var array $structureStatus */
// Always read-only for whoever joins through Public now - there is no
// write-granting public state any more. A higher role for a specific
// person still goes through inviting them directly, unaffected by this.
// Kept for the create form, which still reads it.
$visibility = ($library['kind'] ?? 'private') === 'public' ? 'public' : 'members';
$isOwner = ($library['access'] ?? '') === 'owner';

// The levels this library may hand out, from the engine. A personal shelf caps
// at viewer; every other library goes up to admin. Falls back to viewer alone,
// which is the safe direction to be wrong in - offering too little is a screen
// somebody has to ask about, offering too much is a request that gets refused.
$grantable = $library['invitable_levels'] ?? ['viewer'];
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Library settings</span>
    <h1><?= e($library['name']) ?></h1>
  </div>
  <div>
    <a class="btn btn--sm" href="<?= e(url('/libraries/' . (int) $library['id'] . '/contents')) ?>">What this holds</a>
  </div>
</div>

<?php if ($isOwner): ?>
<section class="panel">
  <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'])) ?>" class="form">
    <?= csrf_field() ?>

    <div class="field" style="margin-bottom:.7rem">
      <label for="name">Name</label>
      <input id="name" name="name" required maxlength="120" value="<?= e($library['name']) ?>">
    </div>

    <?php
    /*
     * One question, two answers.
     *
     * This asked twice - a Kind of private-or-shared, and a Visibility of
     * members-or-public beside it - which made four combinations for two real
     * arrangements. "Shared but members-only" and "private" behaved identically,
     * and "private but public" was a contradiction the form let somebody pick.
     *
     * Now `kind` alone decides, and `visibility` goes with it.
     */
    ?>
    <?php if (!empty($library['is_personal'])): ?>
      <p class="hint">
        Your own library. It stays private, and anybody invited here can look and
        nothing more.
      </p>
      <input type="hidden" name="kind" value="private">
    <?php else: ?>
    <div class="field" style="margin-bottom:.7rem">
      <label for="kind">Who can reach it</label>
      <select id="kind" name="kind">
        <option value="private" <?= $library['kind'] === 'private' ? 'selected' : '' ?>>Private</option>
        <option value="public" <?= $library['kind'] === 'public' ? 'selected' : '' ?>>Public</option>
      </select>
      <span class="hint" style="display:block;margin-top:.4rem">
        <strong>Private</strong> - access has to be granted to each person by name.<br>
        <strong>Public</strong> - anybody signed in can find it on their own Library access page and
        join it. Joining grants read access and nothing more.<br>
        Either way, somebody invited directly can be given more - contributor, editor, curator,
        up to administrator. Turning a public library private removes whoever joined on their own;
        people invited by name are unaffected.
      </span>
    </div>
    <?php endif; ?>

    <div class="formgrid">
      <div class="field field--half">
        <label for="color">Colour</label>
        <input id="color" name="color" type="color" value="<?= e($library['color'] ?? '#cba6f7') ?>" style="height:2.4rem;padding:.2rem">
      </div>
    </div>

    <div class="field">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="2"><?= e((string) ($library['description'] ?? '')) ?></textarea>
    </div>

    <div class="field field--full">
      <label class="checkline">
        <input type="checkbox" name="photo_approval" value="1"
               <?= !empty($library['photo_approval']) ? 'checked' : '' ?>>
        <span>Photographs uploaded here wait for approval</span>
      </label>
      <span class="hint" style="display:block;margin-top:.3rem">
        Off, a photograph appears the moment somebody uploads it. On, it is held until
        somebody who curates this library says yes - it is not shown on the entry, is
        not counted, and cannot become the cover meanwhile. Anybody who curates the
        library is exempt from this: they are the ones who would be approving it.
        <?php if (($library['pending_images'] ?? null) !== null && (int) $library['pending_images'] > 0): ?>
          <strong><?= (int) $library['pending_images'] ?></strong> waiting now - see below.
        <?php endif; ?>
      </span>
    </div>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Save</button>
    </div>
  </form>

<?php $pendingImages = $pendingImages ?? []; ?>
<?php if ($pendingImages !== []): ?>
<section class="panel">
  <h2 class="panel__title">Photographs waiting</h2>
  <p class="hint" style="margin-top:0">
    Uploaded by somebody who does not curate this library, while approval is switched
    on. None of these is shown on its entry, counted, or eligible to be the cover until
    it is approved. Refusing one removes it and its files - there is no third state.
  </p>
  <div style="display:flex;gap:1rem;flex-wrap:wrap">
    <?php foreach ($pendingImages as $img): ?>
      <div style="width:11rem">
        <a href="<?= e($img['urls']['original'] ?? '#') ?>" target="_blank" rel="noopener noreferrer">
          <img src="<?= e($img['urls']['thumb'] ?? '') ?>" alt="<?= e($img['caption'] ?? '') ?>"
               style="width:11rem;height:8rem;object-fit:cover;border-radius:var(--r);border:1px solid var(--line)">
        </a>
        <div class="hint" style="margin:.3rem 0 .1rem">
          <a href="<?= e(url('/items/' . (int) ($img['item']['id'] ?? 0))) ?>"><?= e($img['item']['title'] ?? 'the entry') ?></a>
        </div>
        <div class="hint" style="margin-bottom:.35rem">
          <?= e($img['kind_label'] ?? '') ?><?php if (!empty($img['uploaded_by_name'])): ?> · <?= e($img['uploaded_by_name']) ?><?php endif; ?>
        </div>
        <div style="display:flex;gap:.35rem">
          <form method="post" action="<?= e(url('/images/' . (int) $img['id'] . '/approve')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn--accent btn--sm" type="submit">Approve</button>
          </form>
          <form method="post" action="<?= e(url('/images/' . (int) $img['id'] . '/reject')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn--sm" type="submit"
                    data-confirm="Refuse this photograph? It and its files are removed.">Refuse</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

</section>

<?php
// This library's own checks.
//
// The engine has carried them since maintenance was written, marked
// `'scope' => 'library'`, and nothing served them - so a top-level branch with
// no machine, or a machine with no branch, was findable by nobody. They are here
// rather than on the instance maintenance page for the reason the engine gives:
// they belong to a library and are reached through it, and this is the page
// somebody is already looking at one on.
//
// Every check, including the ones that found nothing.
//
// My first version showed only the ones with a count, on the reasoning that a
// panel of green lines is furniture. It is not: it makes "all clear" and "not
// implemented" look identical, which is exactly the state this whole panel
// exists because the library was in. The instance maintenance page lists all its
// jobs for the same reason.
$found = $checks ?? [];
?>
<?php if ($found !== []): ?>
<section class="panel">
  <h2 class="panel__title">Checks on this library</h2>
  <table class="table" style="margin-top:.4rem">
    <tbody>
      <?php foreach ($found as $c): ?>
        <tr>
          <td>
            <strong><?= e((string) $c['label']) ?></strong>
            <div class="hint"><?= e((string) $c['blurb']) ?></div>
            <?php if (($c['message'] ?? '') !== ''): ?>
              <div class="hint"><?= e((string) $c['message']) ?></div>
            <?php endif; ?>
          </td>
          <?php $n = (int) ($c['count'] ?? 0); ?>
          <td style="text-align:right<?= $n > 0 ? ';color:var(--bad);font-weight:600' : ';color:var(--faint)' ?>">
            <?= $n > 0 ? $n : '&check;' ?>
          </td>
          <td style="text-align:right;white-space:nowrap">
            <?php if ($n === 0): ?>
              <span class="hint">Nothing to do</span>
            <?php elseif (!empty($c['repairable'])): ?>
              <form method="post" style="display:inline"
                    action="<?= e(url('/libraries/' . (int) $library['id'] . '/maintenance/' . (string) $c['job'])) ?>">
                <?= csrf_field() ?>
                <button class="btn btn--sm" type="submit">
                  <?= e((string) ($c['repair_label'] ?? 'Repair')) ?>
                </button>
              </form>
            <?php else: ?>
              <span class="hint">Reports only</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Synchronise template data from the internet</h2>
  <p class="hint" style="margin-top:0">
    Fetches the latest structure from the repository and copies anything this library does not
    have yet.
  </p>

  <?php if ($structureStatus): ?>
  <table class="table" style="margin:.4rem 0 1rem">
    <thead><tr><th>Holds</th><th style="text-align:right">In this library</th><th style="text-align:right">Available</th></tr></thead>
    <tbody>
      <?php foreach ($structureStatus as $s): ?>
        <tr>
          <td><?= e($s['holds']) ?></td>
          <td style="text-align:right<?= $s['behind'] ? ';color:var(--bad);font-weight:600' : '' ?>"><?= (int) $s['mine'] ?></td>
          <td style="text-align:right"><?= (int) $s['available'] ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/populate')) ?>" class="form">
    <?= csrf_field() ?>

    <label class="checkline" style="margin-bottom:.7rem">
      <input type="checkbox" name="refresh" value="1">
      Refresh the templates from the repository first
    </label>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.4rem;margin-bottom:.6rem">
      <?php
      $parts = [
          'makers'          => 'Makers and publishers',
          'platforms'       => 'Platforms',
          'categories'      => 'Category trees',
          'hardware_models' => 'Hardware models',
          'software_models' => 'Packaging models',
          'credit_roles'    => 'Credit roles',
          'environments'    => 'Environments',
          // Unticked by default - a shelf layout is a guess about somebody's
          // house, not reference data, so it stays an offer rather than an
          // assumption.
          'locations'       => 'Locations',
          // What each metadata source calls this library's machines.
          //
          // A library's mappings are its own, the way the rest of its structure
          // is - so taking the shipped ones is an offer rather than something
          // that happens to a shelf without being asked.
          'metadata_platforms' => 'Metadata platform mappings',
      ];
      ?>
      <?php foreach ($parts as $key => $label): ?>
        <label class="checkline">
          <input type="checkbox" name="parts[]" value="<?= e($key) ?>" <?= $key === 'locations' ? '' : 'checked' ?>>
          <?= e($label) ?>
        </label>
      <?php endforeach; ?>
    </div>

    <label class="checkline" style="margin-bottom:.2rem">
      <input type="checkbox" name="with_examples" value="1">
      Also add a few example entries
    </label>
    <span class="hint" style="display:block;margin-bottom:.6rem">
      Across hardware, software, video, and audio. Leave clear on a shelf you're curating.
    </span>

    <label class="checkline" style="margin-bottom:.2rem">
      <input type="checkbox" name="overwrite" value="1">
      Overwrite rows this library already has
    </label>
    <span class="hint" style="display:block;margin-bottom:.7rem">
      Leave clear to add only what's missing. Ticked, anything with a matching slug is replaced
      from the repository - including edits made here.
    </span>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Synchronise</button>
    </div>
  </form>
</section>
<?php else: ?>
<section class="panel">
  <p class="hint" style="margin:0">Only the owner can change this library's own settings. As a curator, you can manage who has access below.</p>
</section>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Members</h2>
  <table class="table">
    <thead><tr><th>Person</th><th style="width:12rem">Access</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td>
            <?= e($m['display_name'] ?: $m['username']) ?>
            <?php if ($m['status'] === 'pending'): ?><span class="hint">(invited, not yet accepted)</span><?php endif; ?>
          </td>
          <td>
            <?php if ($m['access'] === 'owner'): ?>
              <span class="hint">Owner</span>
            <?php elseif ($m['status'] !== 'accepted'): ?>
              <span class="hint"><?= e(access_level_label($m['access'])) ?></span>
            <?php else: ?>
              <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/members/' . (int) $m['user_id'])) ?>" style="display:flex;gap:.4rem">
                <?= csrf_field() ?>
                <select name="access" onchange="this.form.requestSubmit()">
                  <?php // What this library may actually grant - a personal shelf
                        // caps at viewer. Offering a level the server refuses is
                        // a dropdown that lies. ?>
                  <?php foreach ($grantable as $lvl): ?>
                    <option value="<?= e($lvl) ?>" <?= $m['access'] === $lvl ? 'selected' : '' ?>><?= e(access_level_label($lvl)) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            <?php endif; ?>
          </td>
          <td style="width:1%">
            <?php if ($m['access'] !== 'owner'): ?>
            <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/members/' . (int) $m['user_id'])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <button class="btn btn--sm" type="submit" data-confirm="Remove <?= e($m['display_name'] ?: $m['username']) ?>'s access?">Remove</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/members')) ?>" class="form" style="margin-top:1rem">
    <?= csrf_field() ?>
    <div class="formgrid">
      <div class="field field--half" style="position:relative">
        <?php
        // Search by name, not by account id.
        //
        // This asked for a numeric id, which nobody knows and which has to be
        // read off a screen most people who run a library cannot open. The
        // engine answers a search instead - a query is required and the list is
        // capped, so running one library does not hand somebody a directory of
        // every account on the instance.
        //
        // The hidden field is what actually posts. The visible box is a search,
        // and typing in it after choosing somebody clears the choice, so what is
        // on screen and what would be sent can never disagree.
        ?>
        <label for="invite-search">Who to invite</label>
        <input id="invite-search" type="text" autocomplete="off"
               placeholder="Start typing a name or username"
               data-invite-search
               data-invite-url="<?= e(url('/libraries/' . (int) $library['id'] . '/invitable')) ?>">
        <input type="hidden" id="user_id" name="user_id" value="" data-invite-id>
        <span class="hint" data-invite-chosen hidden></span>
        <?php // Same treatment as the title search on the entry form. ?>
        <div data-invite-results
             style="display:none;position:absolute;z-index:5;left:0;right:0;top:100%;max-height:14rem;overflow:auto;background:var(--mantle);border:1px solid var(--line);border-radius:var(--r);margin-top:.2rem"></div>
      </div>
      <div class="field field--half">
        <label for="access">As</label>
        <select id="access" name="access">
          <?php foreach ($grantable as $lvl): ?>
            <option value="<?= e($lvl) ?>"><?= e(access_level_label($lvl)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Invite</button>
    </div>
  </form>
</section>

<?php
/*
 * Handing the library over.
 *
 * Owner only, and never for a personal shelf - that one belongs to the account
 * it was made with. Only members who have accepted are offered: somebody who has
 * not joined has not agreed to be in the library at all, and offering them the
 * whole thing skips a step.
 *
 * Nothing changes hands here. The library stays yours until they accept, and
 * until then the offer can be taken back.
 */
$isOwner  = ($library['access'] ?? '') === 'owner';
$personal = !empty($library['is_personal']);
$pendingOwnerId = (int) ($library['pending_owner_id'] ?? 0);
$candidates = array_values(array_filter(
    $members ?? [],
    fn(array $m) => ($m['status'] ?? '') === 'accepted' && ($m['access'] ?? '') !== 'owner'
));
$pendingName = null;
foreach ($members ?? [] as $m) {
    if ((int) ($m['user_id'] ?? 0) === $pendingOwnerId) {
        $pendingName = $m['display_name'] ?: $m['username'];
    }
}
?>
<?php if ($isOwner && !$personal): ?>
<section class="panel">
  <h2 class="panel__title">Hand this library over</h2>

  <?php if ($pendingOwnerId > 0): ?>
    <p>
      Offered to <strong><?= e($pendingName ?? 'somebody who has since left') ?></strong>.
      It stays yours until they accept.
    </p>
    <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/ownership/offer')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="withdraw">
      <button class="btn btn--sm" type="submit">Withdraw the offer</button>
    </form>
  <?php elseif ($candidates === []): ?>
    <p class="hint" style="margin:0">
      Nobody has joined this library yet. Invite somebody first - a library can only be
      handed to a member who has accepted.
    </p>
  <?php else: ?>
    <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/ownership/offer')) ?>"
          class="form">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:.7rem">
        <label for="new-owner">Offer it to</label>
        <select id="new-owner" name="user_id" required>
          <option value="">Choose a member</option>
          <?php foreach ($candidates as $m): ?>
            <option value="<?= (int) $m['user_id'] ?>">
              <?= e($m['display_name'] ?: $m['username']) ?> (<?= e($m['username']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="formactions">
        <button class="btn" type="submit"
                data-confirm="Offer this library to them? It stays yours until they accept, and you can withdraw until then.">
          Offer ownership
        </button>
      </div>
    </form>
  <?php endif; ?>
</section>
<?php endif; ?>
