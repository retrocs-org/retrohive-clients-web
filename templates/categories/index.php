<?php /** @var array $library @var array $platforms @var int $platformId
        @var array $rows @var array $byParent @var array|null $selected */
$nodeUrl = fn(int $id) => url('/categories', ['platform_id' => $platformId, 'node' => $id]);

// Ancestors of the selected node must start open, or the very row the URL
// points at would be hidden behind a collapsed parent on first paint - the
// same reasoning the real screen's own openIds computation follows. The
// selected node's own id goes in too - selecting a branch with children
// and not seeing them until a second, separate click on its chevron was
// exactly the "not all categories shown" complaint this was built from.
//
// With nothing selected, everything starts open rather than collapsed.
// The real screen defaults to closed for a real reason - a library's full
// tree runs into the thousands of rows across every machine it holds, and
// showing all of it at once would be the six-megabyte page its own
// comments describe fixing. That reasoning does not carry over here: this
// screen only ever renders one platform's branch, dozens of rows at most,
// where starting closed just means clicking through empty-looking Hardware
// and Software rows to find anything at all.
$openIds = [];
if ($selected !== null) {
    $openIds[(int) $selected['id']] = true;
    $byId = [];
    foreach ($rows as $r) { $byId[(int) $r['id']] = $r; }
    $walk = (int) ($selected['parent_id'] ?? 0);
    while ($walk !== 0 && isset($byId[$walk])) {
        $openIds[$walk] = true;
        $walk = (int) ($byId[$walk]['parent_id'] ?? 0);
    }
} else {
    foreach ($rows as $r) {
        $openIds[(int) $r['id']] = true;
    }
}
$hasKids = [];
foreach ($byParent as $parentId => $children) {
    if ($parentId !== 0 && $children !== []) {
        $hasKids[$parentId] = true;
    }
}
?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>Categories</h1>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'tree']) ?>

<section class="panel">
  <form method="get" action="<?= e(url('/categories')) ?>" class="form">
    <div class="field">
      <label for="platform-select">Platform</label>
      <select id="platform-select" name="platform_id" onchange="this.form.submit()">
        <?php foreach ($platforms as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === $platformId ? 'selected' : '' ?>>
            <?= e($p['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <span class="hint">Every root here belongs to one machine. Add or remove machines under Platforms.</span>
    </div>
  </form>
</section>

<?php if (!$platforms): ?>
  <div class="empty">
    <h2>No machines yet</h2>
    <p>A filing tree grows from a platform - add one first.</p>
  </div>
<?php elseif (!$rows): ?>
  <div class="empty"><h2>Nothing filed under this machine yet</h2></div>
<?php else: ?>
<div class="cols cols--main">
  <section class="panel">
    <h2 class="panel__title">The tree</h2>
    <div style="display:flex;gap:.5rem;margin-bottom:.6rem">
      <button class="btn btn--sm" type="button" data-tree-expand title="Open every branch">Expand all</button>
      <button class="btn btn--sm" type="button" data-tree-collapse title="Shut every branch">Collapse all</button>
      <?php
      // The save, which appears once something has moved.
      //
      // Hidden until then rather than always present: a Save button on a tree
      // nobody has touched invites a press that writes what is already true.
      //
      // The script fills `order[]` with the rows in the order they now appear.
      // Without the script this never unhides, and the arrows above do nothing -
      // which is the right way round for a page that must still work when a file
      // fails to load.
      ?>
      <?php
      // The Save-the-arrangement form, which the arrows fill in. Hidden until
      // something has been moved - and not present at all for somebody who
      // cannot move anything, since the arrows that reveal it are gone too.
      ?>
      <?php if (!empty($mayEdit)): ?>
      <form method="post" action="<?= e(url('/categories')) ?>" data-order-form hidden
            style="display:inline">
        <?= csrf_field() ?>
        <input type="hidden" name="platform_id" value="<?= $platformId ?>">
        <input type="hidden" name="action" value="order">
        <span data-order-fields></span>
        <span class="hint" data-order-count role="status"></span>
        <button class="btn btn--sm btn--accent" type="submit">Save changes</button>
        <button class="btn btn--sm" type="button" data-order-cancel>Revert changes</button>
      </form>
      <?php endif; ?>
    </div>
    <ul class="treelist" data-tree>
      <?php foreach ($rows as $n): ?>
        <?php
        $id     = (int) $n['id'];
        $parent = $n['parent_id'] === null ? 0 : (int) $n['parent_id'];
        $kids   = !empty($hasKids[$id]);
        $open   = !empty($openIds[$id]);
        $indent = (int) $n['depth'] * 1.2;
        ?>
        <li class="treerow" id="node-<?= $id ?>" data-node="<?= $id ?>" data-parent="<?= $parent ?>" data-depth="<?= (int) $n['depth'] ?>"
            <?= $kids ? 'data-haskids' : '' ?> <?= $open ? 'data-open' : '' ?>
            style="padding-left:<?= $indent ?>rem">
          <?php if ($kids): ?>
            <button class="treetoggle" type="button" data-toggle-node="<?= $id ?>"
                    aria-expanded="<?= $open ? 'true' : 'false' ?>"
                    title="Show or hide what is inside">&rsaquo;</button>
          <?php else: ?>
            <span class="treetoggle treetoggle--leaf" aria-hidden="true"></span>
          <?php endif; ?>
          <a class="<?= $selected !== null && (int) $selected['id'] === $id ? 'on' : '' ?>"
             href="<?= e($nodeUrl($id)) ?>">
            <span data-category-label><?= e($n['name']) ?></span>
          </a>
          <?php if (!empty($mayEdit)): ?>
            <span class="category-unsaved" data-category-unsaved hidden>Unsaved</span>
          <?php endif; ?>
          <?php
          // Reordering and removal, on the row they act on.
          //
          // They were three forms in the panel on the right - two "Move
          // up/down" buttons and a "Remove this branch" - which meant selecting
          // a branch, looking away from the tree, and pressing a button whose
          // effect happened somewhere else. Arrows here move the row somebody is
          // looking at.
          //
          // Only on the branch being edited: an arrow on all forty rows is
          // forty chances to nudge the wrong one, and the tree is for reading
          // most of the time.
          ?>
          <?php
          // On every row, and shown on hover.
          //
          // They were only on the row being edited, which meant selecting a
          // branch before moving it - two actions for one intent. The CSS keeps
          // them out of the way until the pointer is on the row, so a tree being
          // read is still a tree.
          ?>
          <?php
          // Nothing to act with unless this account may reshape the tree. A
          // read-only member may look; the engine refuses the write either way,
          // and offering the button is the part that wastes somebody's time.
          ?>
          <?php if (!empty($mayEdit)): ?>
          <span class="treeacts">
              <?php
              // Plain buttons, not forms: the script moves the row in the page
              // and one Save writes the arrangement. Five nudges used to be five
              // page loads, each scrolling back to the top of a tree somebody was
              // part-way through arranging.
              //
              // Without the script they do nothing rather than something wrong,
              // which is why the Save bar only appears once a row has moved.
              ?>
              <?php foreach ([['up', '&uarr;', 'Move earlier among its siblings'],
                              ['down', '&darr;', 'Move later among its siblings']] as [$dir, $glyph, $why]): ?>
                <button class="treeact" type="button" data-move="<?= e($dir) ?>"
                        title="<?= e($why) ?>"><?= $glyph ?></button>
              <?php endforeach; ?>
              <?php
              // Removal stays a form. It is the one that cannot be undone by
              // pressing the other arrow, so it goes to the server when pressed
              // rather than waiting for a Save somebody might not make.
              ?>
              <?php
              // Add, and it adds - it does not go and find the form that does.
              //
              // This was an anchor to the panel at the foot, on the reasoning
              // that a second form here would be a second place for the same
              // rules to live. But the rules are the engine's; what this posts
              // is a parent and a generated name, and the panel keeps its own
              // job of adding one deliberately somewhere else.
              //
              // The three steps an anchor left - scroll, type a name, press Add
              // - are exactly what the + was introduced to save.
              ?>
              <form method="post" action="<?= e(url('/categories')) ?>" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="platform_id" value="<?= $platformId ?>">
                <button class="treeact" type="submit" name="action" value="quick_add"
                        title="Add a branch under this one">+</button>
              </form>
              <?php
              // Not on a machine's own branch. A root *is* the machine - it is
              // removed with the machine, from the platform screen - and the
              // engine refuses this outright, so the button could only ever
              // produce a refusal.
              ?>
              <?php if ($n['parent_id'] !== null): ?>
              <form method="post" action="<?= e(url('/categories')) ?>" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="platform_id" value="<?= $platformId ?>">
                <button class="treeact treeact--danger" type="submit" name="action" value="delete"
                        title="Remove this branch"
                        data-confirm="Remove &quot;<?= e($n['name']) ?>&quot;? Refused while it still holds entries, classifies hardware models, or is the library's only place to file software.">&times;</button>
              </form>
              <?php endif; ?>
          </span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

  </section>

  <aside>
    <?php if ($selected === null): ?>
      <section class="panel">
        <p class="hint" style="margin:0">Choose a branch on the left to edit it, or press + on a row to add one under it.</p>
      </section>
    <?php else: ?>
      <?php $sid = (int) $selected['id']; ?>
      <section class="panel">
        <h2 class="panel__title mono" style="font-size:.85rem;font-weight:normal">
          <?= e($selected['path']) ?>
        </h2>
        <form method="post" action="<?= e(url('/categories')) ?>" class="form" data-category-details="<?= $sid ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $sid ?>">
          <input type="hidden" name="platform_id" value="<?= $platformId ?>">
          <div class="formgrid">
            <div class="field field--half">
              <label for="sel-name">Name</label>
              <input id="sel-name" name="name" type="text" maxlength="120" value="<?= e($selected['name']) ?>" required>
            </div>
            <?php if ($selected['parent_id'] !== null): ?>
            <div class="field field--half">
              <label for="sel-role">Kind</label>
              <?php
              // Now the full set the engine's own role enum recognises,
              // not just the hardware/software half this originally
              // shipped with - video and audio cascade their section the
              // same way hardware and software already do. Grouped with
              // real <optgroup> labels rather than folding the side into
              // each option's own text ("Hardware — Machines") - the
              // native element built for exactly this, not a flat list
              // faking a hierarchy with a dash.
              $selectedRole = (string) ($selected['role'] ?? 'other');
              ?>
              <select id="sel-role" name="role" style="width:100%">
                <option value="other" <?= $selectedRole === 'other' ? 'selected' : '' ?>>—</option>
                <optgroup label="Hardware">
                  <option value="machine" <?= $selectedRole === 'machine' ? 'selected' : '' ?>>Machines</option>
                  <option value="peripheral" <?= $selectedRole === 'peripheral' ? 'selected' : '' ?>>Peripherals</option>
                </optgroup>
                <optgroup label="Software">
                  <option value="game" <?= $selectedRole === 'game' ? 'selected' : '' ?>>Games</option>
                  <option value="application" <?= $selectedRole === 'application' ? 'selected' : '' ?>>Applications</option>
                </optgroup>
                <optgroup label="Video">
                  <option value="movie" <?= $selectedRole === 'movie' ? 'selected' : '' ?>>Movies</option>
                  <option value="tv_show" <?= $selectedRole === 'tv_show' ? 'selected' : '' ?>>TV shows</option>
                </optgroup>
                <optgroup label="Audio">
                  <option value="music" <?= $selectedRole === 'music' ? 'selected' : '' ?>>Music</option>
                </optgroup>
              </select>
            </div>
            <?php endif; ?>
          </div>
          <div class="formactions">
            <button class="btn btn--accent" type="submit" name="action" value="save">Save</button>
          </div>
        </form>

        <?php
        // Where this branch sits, beside its name and kind.
        //
        // It was below the picture and the buttons, which put "what is this
        // called" and "where does it live" at opposite ends of a scroll - two
        // halves of one answer.
        //
        // Still its own form. It submits on change and the name form does not,
        // so folding one into the other would mean either a Save that moves
        // things or a select that needs a second press.
        //
        // And still only for a branch that has a parent: a root belongs to a
        // machine rather than to another branch, and offering to move one would
        // be offering something the engine refuses.
        ?>
        <?php if ($selected['parent_id'] !== null): ?>
        <form method="post" action="<?= e(url('/categories')) ?>" class="form" style="margin-top:.8rem">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $sid ?>">
          <input type="hidden" name="platform_id" value="<?= $platformId ?>">
          <input type="hidden" name="action" value="move">
          <div class="field">
            <label for="sel-parent">Part of</label>
            <select id="sel-parent" name="new_parent_id" onchange="this.form.submit()" style="width:100%">
              <?php foreach ($rows as $opt): ?>
                <?php if ((int) $opt['id'] === $sid) continue; ?>
                <option value="<?= (int) $opt['id'] ?>" <?= (int) $selected['parent_id'] === (int) $opt['id'] ? 'selected' : '' ?>>
                  <?= e($opt['path']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </form>

        <div class="formactions" style="margin-top:.8rem">
          <?php
          // The move buttons live on the tree row now, beside the branch they
          // move - a button here changed something the eye was not looking at.
          ?>

        <?php else: ?>
          <p class="hint">This machine's own branch - remove the machine under Platforms to take it with it.</p>
        <?php endif; ?>

        <?php
        // What this branch's own entries look like with no photograph
        // of their own. own_image is only ever this node's own upload;
        // effective_image is what an entry filed here would actually
        // show right now, which may be inherited from a branch above -
        // shown so "Remove" reads honestly rather than implying there
        // is a file on this row when there is not.
        $ownImg  = $selected['own_image'] ?? null;
        $effImg  = $selected['effective_image'] ?? null;
        ?>
        <fieldset style="margin-top:.9rem">
          <legend>Default picture</legend>
          <?php
          /*
           * The picture, not a paragraph about the picture.
           *
           * Four sentences explaining inheritance sat above a thumbnail that only
           * appeared when somebody had uploaded one - so the common case was a
           * lecture and no picture, on a screen whose question is "what do things
           * filed here look like". The thumbnail answers that in one glance, and
           * one line underneath says where it came from, which is the only part
           * of the explanation that changes per branch.
           *
           * `source` distinguishes the four: uploaded here, inherited from a
           * branch above, declared for this branch by the structure feed, or
           * guessed from the kind alone.
           */
          $imgSource = $effImg['source'] ?? null;
          $sourceLine = [
              'own'       => 'Uploaded for this branch.',
              'inherited' => 'Inherited from a branch above - not set on this node itself.',
              'branch'    => 'The standard picture this branch declares.',
              'kind'      => 'The standard picture for this kind of thing. An entry that says'
                           . ' what it comes on may get a closer one - a Blu-ray film gets a'
                           . ' Blu-ray case rather than this.',
          ][$imgSource] ?? null;
          ?>
          <div style="display:flex;gap:.7rem;align-items:flex-start;margin-bottom:.7rem">
            <?php if ($effImg !== null): ?>
              <img src="<?= e($effImg['thumb']) ?>" alt=""
                   style="width:5rem;height:5rem;object-fit:contain;border-radius:var(--r);border:1px solid var(--line);background:var(--crust);flex:none">
            <?php else: ?>
              <?php // No picture at all - which is what an entry here would show. ?>
              <span style="width:5rem;height:5rem;border-radius:var(--r);border:1px dashed var(--line);flex:none;display:flex;align-items:center;justify-content:center;color:var(--faint);font-size:.7rem;text-align:center">Nothing</span>
            <?php endif; ?>
            <span class="hint" style="margin:0">
              <?= $sourceLine !== null ? e($sourceLine) : 'Entries filed here show nothing until one is set.' ?>
            </span>
          </div>
          <form method="post" action="<?= e(url('/categories/' . $sid . '/image')) ?>"
                enctype="multipart/form-data" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="platform_id" value="<?= $platformId ?>">
            <input type="file" name="image" accept="image/*" data-category-picture="<?= $sid ?>" style="flex:1;min-width:12rem">
            <button class="btn btn--sm" type="submit">Upload</button>
          </form>

          <?php $stockImages = $stockImages ?? []; ?>
          <?php if ($stockImages !== []): ?>
            <details style="margin-top:.6rem">
              <summary style="cursor:pointer">Or use one of the standard pictures</summary>
              <div style="display:flex;flex-wrap:wrap;gap:.6rem">
                <?php foreach ($stockImages as $si): ?>
                  <form method="post" action="<?= e(url('/categories/' . $sid . '/image')) ?>"
                        style="text-align:center;width:6.5rem">
                    <?= csrf_field() ?>
                    <input type="hidden" name="platform_id" value="<?= $platformId ?>">
                    <input type="hidden" name="stock" value="<?= e($si['slug']) ?>">
                    <button type="submit"
                            title="<?= e($si['note'] ?? '') ?>"
                            style="all:unset;cursor:pointer;display:block">
                      <img src="<?= e($si['thumb']) ?>" alt=""
                           style="width:5rem;height:5rem;object-fit:contain;border:1px solid var(--line);border-radius:var(--r);background:#0002">
                      <span class="hint" style="display:block;font-size:.75rem;line-height:1.2;margin-top:.2rem">
                        <?= e($si['label']) ?>
                      </span>
                    </button>
                  </form>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endif; ?>
          <?php if ($ownImg !== null): ?>
            <form method="post" action="<?= e(url('/categories/' . $sid . '/image/remove')) ?>" style="margin-top:.4rem">
              <?= csrf_field() ?>
              <input type="hidden" name="platform_id" value="<?= $platformId ?>">
              <button class="btn btn--sm btn--danger" type="submit">Remove this branch's own picture</button>
            </form>
          <?php endif; ?>
        </fieldset>

        <?php
        // Which sources this branch is asked about.
        //
        // The same shape as the image below it: what applies here, and whether
        // this row decides it or a branch above does. Three states rather than a
        // checkbox, because "inherited" is the common one - a screen with only
        // on and off makes somebody set explicitly what they already have, and
        // then the setting stops following the branch it came from.
        ?>
        <?php if (!empty($sources)): ?>
          <section style="margin-top:1.2rem">
            <h3 class="panel__title">Metadata sources</h3>
            <table class="table">
              <tbody>
                <?php foreach ($sources as $src): ?>
                  <tr>
                    <td>
                      <?= e((string) $src['name']) ?>
                      <?php
                      // No "on from Peripherals" here: the pill on the right says
                      // exactly that, and one sentence twice on one row is one
                      // more than the row has to say.
                      ?>
                      <?php
                      // Exceptions for one machine, which override the line
                      // above for entries on it.
                      //
                      // Shown where they exist rather than only when editing: a
                      // source that is on for the branch and off for one console
                      // is not something to discover by wondering why a lookup
                      // came back empty.
                      ?>
                      <?php foreach ($src['machines'] ?? [] as $m): ?>
                        <br><span class="hint">
                          <?= !empty($m['enabled']) ? 'on' : 'off' ?>
                          for <?= e((string) ($m['platform_name'] ?? 'one machine')) ?><?= empty($m['set_here']) ? ' (from a branch above)' : '' ?>
                        </span>
                      <?php endforeach; ?>
                    </td>
                    <td style="width:1%;white-space:nowrap">
                      <?php
                      // Three buttons that all looked the same said nothing about
                      // which state a row was in - the highlight was there and
                      // reading it needed knowing that the lit one was the
                      // current one, which is a rule nobody was told.
                      //
                      // Two buttons and a word instead: the word says what is
                      // true, and the buttons are the two things that can be
                      // done about it.
                      $here = !empty($src['set_here']);
                      $on   = !empty($src['effective']);
                      $from = $src['inherited_from']['name'] ?? null;
                      ?>
                      <?php ob_start(); ?>
                      <span class="pill<?= $on ? ' pill--on' : '' ?>" style="margin-left:.4rem">
                        <?php if ($here): ?>
                          <?= $on ? 'On' : 'Off' ?> here
                        <?php elseif ($from !== null): ?>
                          <?= $on ? 'On' : 'Off' ?> from <?= e((string) $from) ?>
                        <?php else: ?>
                          <?php
                          // Nothing anywhere in the ancestry. Not the same as
                          // "off here" - nobody has decided, and saying "off"
                          // would claim a decision that was never made.
                          ?>
                          Not set
                        <?php endif; ?>
                      </span>
                      <?php $pill = ob_get_clean(); ?>
                      <?php if (!empty($mayScope)): ?>
                        <form method="post" action="<?= e(url('/categories/' . $sid . '/sources')) ?>"
                              style="display:inline">
                          <?= csrf_field() ?>
                          <input type="hidden" name="provider_id" value="<?= (int) $src['provider_id'] ?>">
                          <?php
                          // The platform, or the redirect lands on whichever
                          // machine the page defaults to and the branch is not in
                          // the tree it draws.
                          ?>
                          <input type="hidden" name="platform_id" value="<?= $platformId ?>">
                          <?php
                          // One button that turns it round.
                          //
                          // Three buttons meant reading which of them was the
                          // current state before pressing another - and two of
                          // the three were always the same answer as the pill
                          // beside them. This asks the only question there is:
                          // it is on, do you want it off.
                          ?>
                          <button class="btn btn--sm" type="submit" name="state"
                                  value="<?= $on ? 'off' : 'on' ?>">
                            Turn <?= $on ? 'off' : 'on' ?>
                          </button>
                          <?php if ($here): ?>
                            <?php
                            // Only where there is a decision to undo.
                            //
                            // Kept rather than hidden: without it a branch set by
                            // hand can never go back to following the one above,
                            // and somebody who set it by mistake has no way out
                            // except guessing what it used to inherit.
                            ?>
                            <button class="btn btn--sm" type="submit" name="state"
                                    value="inherit">Clear</button>
                          <?php endif; ?>
                        </form>
                      <?php endif; ?>
                      <?php
                      // The state to the right of the buttons.
                      //
                      // Built above and printed here: the pill needs `$here` and
                      // `$on`, which are worked out beside the buttons, and
                      // computing them twice is two places to disagree.
                      ?>
                      <?= $pill ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

            <?php
            // No per-machine form here.
            //
            // "This source everywhere except on the C64" is a real rule and the
            // table still holds it - a machine scope set through the API is read
            // and honoured, and shown on the row it belongs to. What is gone is
            // the picker, which put the rare case beside the common one and made
            // a two-button decision look like a form.
            ?>
          </section>
        <?php endif; ?>


      </section>
    <?php endif; ?>
  </aside>
</div>
<?php endif; ?>

<?php
// No "Add a branch" panel.
//
// It was a form at the foot of the page: a name, a "Part of" select listing
// every branch in the tree, and Add. The + on each row does the same thing in
// one press - it makes a branch under the row you are looking at and opens it
// with the rename box in view, so the next keystroke is the name.
//
// Which leaves the panel offering the same act in three steps, with a select to
// answer a question the row already answered by being the row you pressed. Two
// ways to do one thing, and the slower one carried the only place a parent could
// be chosen wrongly.
//
// The `parent_id` select went with it. That is the last reader of the whole tree
// on this page, and it was the one control that scaled with the size of a
// library rather than with what is on screen.
?>
