<?php /** @var array|null $item @var string $query @var string|null $domain
       @var array $results @var array $previews @var array $errors @var array $providers */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Metadata lookup</span>
    <h1><?= $item ? e($item['title']) : 'Search the sources' ?></h1>
  </div>
  <div class="pagehead__actions">
    <?php if ($item): ?><a class="btn" href="<?= e(url('/items/' . (int) $item['id'] . '/edit')) ?>">Back to the entry</a><?php endif; ?>
    <a class="btn btn--sm" href="<?= e(url('/metadata-providers')) ?>">Sources</a>
  </div>
</div>

<?php if (!$providers): ?>
  <div class="empty">
    <h2>No sources configured</h2>
    <p>Add a metadata source first. Wikidata needs no account at all.</p>
    <a class="btn btn--accent" href="<?= e(url('/metadata-providers')) ?>">Add a source</a>
  </div>
<?php else: ?>

<form class="filters" method="get" action="<?= e(url('/metadata/lookup')) ?>">
  <?php if ($item): ?><input type="hidden" name="item" value="<?= (int) $item['id'] ?>"><?php endif; ?>
  <?php
  // The kind travels with the search.
  //
  // The form carried the entry and not the question, so pressing Search on a
  // valuation page asked every details source instead - the page kept its
  // heading and quietly became a different lookup.
  ?>
  <?php if ($kind !== null): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>
  <div class="field">
    <label for="q">Title</label>
    <input id="q" name="q" type="search" value="<?= e($query) ?>" autofocus>
  </div>
  <div class="filters__foot">
    <span class="resultcount"><?= count($results) ?> suggestion<?= count($results) === 1 ? '' : 's' ?></span>
    <button class="btn btn--accent btn--sm" type="submit">Search</button>
  </div>
</form>

<?php foreach ($errors as $name => $msg): ?>
  <div class="flash flash--error"><?= e((string) $name) ?>: <?= e((string) $msg) ?></div>
<?php endforeach; ?>

<?php if ($results && !$item): ?>
  <div class="flash flash--error" style="margin-top:1rem">
    Open this from an entry's edit page to import into it.
  </div>
<?php elseif (!$results && trim($query) !== ''): ?>
  <?php if (($consulted ?? 1) === 0): ?>
    <div class="empty">
      <h2>No source was asked</h2>
      <p>
        No metadata source is switched on for the branch this entry is filed
        under, so nothing was consulted - this is not a title the sources failed
        to recognise. Switch one on for the branch under Manage › Metadata
        sources, or run "Branches no source is switched on for" from Instance
        Status to switch on the usual ones everywhere at once.
      </p>
    </div>
  <?php else: ?>
    <div class="empty">
      <h2>Nothing found</h2>
      <p>No source recognised that title. Try a shorter or more exact spelling.</p>
      <?php
      // What each source actually looked for.
      //
      // "No source recognised that title" is true and unhelpful: it does not say
      // whether a source was never asked, asked and refused, or asked three
      // addresses that do not exist - and only the last means the title is not
      // in that catalogue under that name.
      ?>
      <?php foreach ((array) $notes as $source => $why): ?>
        <p class="hint"><strong><?= e((string) $source) ?></strong>: <?= e((string) $why) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php if ($results && $item): ?>
  <?php foreach ($results as $i => $r):
    $p = $previews[$i] ?? null;
    if ($p === null) { continue; }
    $looksRight = $p['looks_right'];
    $match = $r['platform_match'] ?? 'unknown';
  ?>
  <section class="panel" style="margin-top:1rem">
    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:baseline">
      <h2 style="margin:0"><?= e($r['title']) ?><?= !empty($r['year']) ? ' <span class="mono" style="color:var(--faint);font-size:.9rem">(' . (int) $r['year'] . ')</span>' : '' ?></h2>
      <span style="display:flex;gap:.35rem;flex-wrap:wrap">
        <?php if ($match === 'exact'): ?>
          <span class="chip" style="border-color:var(--good);color:var(--good)">matches this library</span>
        <?php elseif ($match === 'close'): ?>
          <span class="chip" style="border-color:var(--warn);color:var(--warn)">similar platform</span>
        <?php elseif ($match === 'other'): ?>
          <span class="chip" style="border-color:var(--bad);color:var(--bad)">different platform</span>
        <?php endif; ?>
        <span class="chip"><?= e($r['provider_label'] ?? '') ?></span>
      </span>
    </div>
    <p class="mono" style="font-size:.78rem;color:var(--faint);margin:.3rem 0 .8rem">
      <?php if (!empty($r['platform'])): ?>
        <?= e($r['platform']) ?>
      <?php elseif (!empty($r['platform_id'])): ?>
        platform id <?= e((string) $r['platform_id']) ?>
      <?php else: ?>
        platform not stated
      <?php endif; ?>
      <?php if (!empty($r['url'])): ?> · <a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer external">source</a><?php endif; ?>
    </p>

    <?php if (!$looksRight): ?>
      <p class="flash flash--error" style="margin:.4rem 0 .8rem">
        This is called <strong><?= e((string) $r['title']) ?></strong>, which is not
        what you searched for — check it is the same release before importing
        anything. Nothing here is ticked for you.
      </p>
    <?php endif; ?>

    <?php
    // A valuation candidate has no fields at all - it carries prices, which are
    // not fields and never go on the entry. Without this it fell through to
    // "nothing here that maps onto a field", which was true and useless.
    $prices = is_array($r['prices'] ?? null) ? $r['prices'] : [];
    ?>
    <?php if (!$p['fields'] && !$p['hardware_fields'] && !$p['spec_rows'] && !$p['credits']
              && !$p['documents'] && !$p['images'] && !$prices): ?>
      <p class="lede" style="margin:0">Nothing here that maps onto a field.</p>
    <?php else: ?>
    <form method="post" action="<?= e(url('/metadata/apply')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
      <input type="hidden" name="candidate" value="<?= e(json_encode($r)) ?>">

      <?php if ($prices): ?>
        <?php
        // One decision, not six ticks.
        //
        // The six prices only mean anything together - "loose $99" is a fact
        // about a market, and half of that market is not half a fact. So this
        // asks once and records the set.
        ?>
        <h3 class="panel__title" style="margin-top:0">What it fetches</h3>
        <?php
        // As published, and said so.
        //
        // These are what the source quoted, before anything is recorded - so
        // they are not converted, and on an instance showing kronor a column
        // headed "Price" would be read as kronor. The entry converts them once
        // they are kept.
        ?>
        <table class="table">
          <thead><tr><th>Condition</th><th class="num">Price</th><th>How often</th></tr></thead>
          <tbody>
            <?php foreach ($prices as $row): ?>
              <tr>
                <td><?= e($row['band'] === 'cib' ? 'complete' : str_replace('_', ' ', (string) $row['band'])) ?></td>
                <?php
                // What the source published, and what it comes to here.
                //
                // The published figure leads because it is the one that can be
                // checked against the source; the converted one is what somebody
                // is actually asking when they look at a valuation.
                $money = function (float $amount, string $currency): string {
                    return ($currency === 'USD' ? '$' : $currency . ' ') . number_format($amount, 2);
                };
                ?>
                <td class="num">
                  <?= e($money((float) $row['amount'], (string) ($row['currency'] ?? 'USD'))) ?>
                  <?php if (!empty($row['shown'])): ?>
                    <br><span class="hint"><?= e($money((float) $row['shown']['amount'],
                                                        (string) $row['shown']['currency'])) ?></span>
                  <?php endif; ?>
                </td>
                <td class="hint">
                  <?= e((string) ($row['volume_note'] ?? '—')) ?>
                  <?php if (($row['sales_count'] ?? null) !== null): ?>
                    &middot; <?= (int) $row['sales_count'] ?> seen
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p style="margin:.4rem 0 0">
          <label>
            <input type="checkbox" name="prices" value="1" checked>
            Record these against <?= e($item['title']) ?>
          </label>
        </p>
        <p class="hint" style="margin:.2rem 0 0">
          Kept as a dated observation rather than written onto the entry, so what
          it was worth last year is still there.
        </p>
      <?php endif; ?>

      <?php if ($p['fields']): ?>
      <table class="table">
        <thead><tr><th style="width:1%"></th><th>Field</th><th>Currently</th><th>Would become</th></tr></thead>
        <tbody>
          <?php foreach ($p['fields'] as $f):
            $same = (string) $f['current'] === (string) $f['value']; ?>
          <tr>
            <td><input type="checkbox" name="apply[]" value="<?= e($f['field']) ?>" <?= $looksRight && ($f['current'] === null || $f['current'] === '') && !$same ? 'checked' : '' ?>></td>
            <td><?= e($f['label']) ?></td>
            <td style="color:var(--faint);font-size:.85rem"><?= e(truncate((string) ($f['current'] ?? ''), 60)) ?: '—' ?></td>
            <td style="font-size:.85rem"><?= e(truncate((string) $f['value'], 90)) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>

      <?php if ($p['hardware_fields']): ?>
        <p class="label" style="margin-top:.9rem">Hardware detail</p>
        <table class="table">
          <thead><tr><th style="width:1%"></th><th>Field</th><th>Currently</th><th>Would become</th></tr></thead>
          <tbody>
            <?php foreach ($p['hardware_fields'] as $f):
              $same = (string) $f['current'] === (string) $f['value']; ?>
            <tr>
              <td><input type="checkbox" name="apply_hw[]" value="<?= e($f['field']) ?>"
                         <?= $looksRight && ($f['current'] === null || $f['current'] === '') && !$same ? 'checked' : '' ?>></td>
              <td><?= e($f['label']) ?></td>
              <td style="color:var(--faint);font-size:.85rem"><?= e(truncate((string) ($f['current'] ?? ''), 50)) ?: '—' ?></td>
              <td style="font-size:.85rem"><?= e(truncate((string) $f['value'], 90)) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <?php if ($p['spec_rows']): ?>
        <p class="label" style="margin-top:.9rem">Specification rows</p>
        <table class="table">
          <thead><tr><th style="width:1%"></th><th>Row</th><th>Currently</th><th>Would become</th></tr></thead>
          <tbody>
            <?php foreach ($p['spec_rows'] as $sr): ?>
              <tr>
                <td><input type="checkbox" name="apply_spec[]" value="<?= (int) $sr['index'] ?>"
                           <?= $looksRight && ($sr['current'] === null || $sr['current'] === '') ? 'checked' : '' ?>></td>
                <td><?= e($sr['label']) ?></td>
                <td style="color:var(--faint);font-size:.85rem"><?= e(truncate((string) ($sr['current'] ?? ''), 40)) ?: '—' ?></td>
                <td style="font-size:.85rem"><?= e(truncate($sr['value'], 80)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="hint" style="margin:.3rem 0 .8rem">
          Added to <strong>What it has</strong>. A row you already have keeps its
          place and its wording unless you tick it.
        </p>
      <?php endif; ?>

      <?php if ($p['credits']): ?>
        <p class="label" style="margin-top:.9rem">Credits</p>
        <table class="table">
          <thead><tr><th style="width:1%"></th><th>Role</th><th>Person</th></tr></thead>
          <tbody>
            <?php foreach ($p['credits'] as $cr): ?>
              <tr>
                <td><input type="checkbox" name="apply_credits[]" value="<?= e($cr['index']) ?>"
                           <?= $looksRight ? 'checked' : '' ?>></td>
                <td><?= e(ucfirst($cr['role_slug'])) ?></td>
                <td><?= e($cr['name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="hint" style="margin:.3rem 0 .8rem">
          Attached to this copy's own title, not the copy itself - a real, linked credit
          rather than a line of text. A copy with no title linked yet gets one made from its
          current fields first; a copy already linked to one just adds the credit there.
          Skipped if this exact person already holds this exact role on that title.
        </p>
      <?php endif; ?>

      <?php if ($p['documents']): ?>
        <p class="label" style="margin-top:.9rem">Documents at the source</p>
        <div style="margin:0 0 .6rem">
          <?php foreach ($p['documents'] as $dx => $doc): ?>
            <label class="checkline" style="display:flex;gap:.5rem;align-items:baseline">
              <input type="checkbox" name="documents[]" value="<?= (int) $dx ?>" <?= $looksRight ? 'checked' : '' ?>>
              <span>
                <?= e($doc['name'] ?? 'Document') ?>
                <a href="<?= e($doc['url'] ?? '') ?>" target="_blank" rel="noopener noreferrer external"
                   class="hint" style="margin-left:.4rem">open</a>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="hint" style="margin:0 0 .8rem">
          Ticked documents are kept as links on the entry. The files stay where they
          are — this records that the manual exists and where it is.
        </p>
      <?php endif; ?>

      <?php if ($p['images']): ?>
        <p class="label" style="margin-top:.8rem">Stock images</p>
        <div style="display:flex;gap:.8rem;flex-wrap:wrap;margin-bottom:.6rem">
          <?php foreach ($p['images'] as $ix => $img): ?>
            <?php $have = !empty($img['already_here']); ?>
            <label style="display:flex;flex-direction:column;gap:.35rem;max-width:150px;<?=
                $have ? 'opacity:.45;cursor:default' : 'cursor:pointer' ?>">
              <img src="<?= e($img['thumb_url'] ?? $img['url'] ?? '') ?>"
                   alt="" loading="lazy"
                   style="width:150px;height:150px;object-fit:contain;border-radius:var(--r);border:1px solid var(--line);background:var(--crust)">
              <span class="checkline" style="font-size:.8rem">
                <?php if ($have): ?>
                  <span aria-hidden="true">✓</span>
                <?php else: ?>
                  <input type="checkbox" name="artwork[]" value="<?= (int) $ix ?>">
                <?php endif; ?>
                <?= e($img['caption'] ?? ucfirst((string) ($img['kind'] ?? 'other'))) ?>
                <?php if ($have): ?><em style="opacity:.8">— already here</em><?php endif; ?>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="hint" style="margin:0 0 .8rem">
          Ticked images are downloaded to this server and checked like any upload —
          the preview is not what gets kept. Shown directly from the source on this
          preview screen only; nothing is fetched here until you tick and submit.
        </p>
      <?php endif; ?>

      <p class="hint" style="margin:.4rem 0 .8rem">Empty fields are ticked by default; anything you already filled in is left alone unless you say otherwise.</p>
      <button class="btn btn--accent btn--sm" type="submit">Import ticked items</button>
    </form>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
<?php endif; ?>

<?php endif; ?>
