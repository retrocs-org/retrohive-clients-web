<?php
/** @var array|null $item @var array $platforms @var array $categories @var string|null $pageTitle */
$isNew = $item === null;
$v = fn(string $key, $fallback = '') => field_value((array) $item, $key, $fallback);
// Passed explicitly when adding through one of the "Add a game"/"Add a
// machine" style links; falls back to the item's own domain when
// editing one that already exists, since the engine already returns it
// on every item and there's no reason to ask the caller to repeat it.
$domain = $domain ?? ($item['domain'] ?? null);

// Machine or peripheral, known before the entry exists.
//
// `kind` is only on a saved item, and the three fields below - Interface,
// Provides and Fits - have to be decided for a brand new one too. `role` is what
// the "Add a machine" link carries, so it answers for both.
$hwRole = $role ?? ($item['kind'] ?? null);
$isMachineRole    = $hwRole === 'machine';
$isPeripheralRole = $hwRole === 'peripheral';
?>

<div class="pagehead">
  <div>
    <h1><?= $isNew ? e($pageTitle ?? 'New entry') : 'Edit ' . e($item['title']) ?></h1>
    <p class="lede">What identifies this copy and its overall condition.</p>
  </div>
  <?php if (!$isNew): ?>
    <div class="pagehead__actions">
      <?php
      // Moved to the entry's own page, where the pictures went too. This form is
      // about what a release *is*; looking one up is something done to it.
      ?>
    </div>
  <?php endif; ?>
</div>

<form method="post"
      action="<?= e($isNew ? url('/items') : url('/items/' . (int) $item['id'])) ?>"
      class="form">
  <?= csrf_field() ?>

  <div class="field" style="margin-bottom:.7rem">
    <label for="title">Title</label>
    <input id="title" name="title" required maxlength="220" value="<?= $v('title') ?>">
  </div>

  <div class="field field--half" style="margin-bottom:.7rem">
    <label for="barcode">Barcode</label>
    <input id="barcode" name="barcode" maxlength="40" value="<?= $v('barcode') ?>"
           placeholder="UPC, EAN, or whatever's printed on it">
  </div>

  <div class="formgrid">
    <div class="field field--half">
      <label for="platform_id">Platform</label>
      <select id="platform_id" name="platform_id" data-platform-select required>
        <option value="">Choose one</option>
        <?php foreach ($platforms as $p): ?>
          <option value="<?= (int) $p['id'] ?>"
            <?= (int) ($item['platform']['id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
            <?= e($p['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field--half">
      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" data-category-select required>
        <option value="">Choose one</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            data-platform="<?= (int) ($c['platform_id'] ?? 0) ?>"
            <?= (int) ($item['category']['id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['path'] !== '' ? $c['path'] : $c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <?php
  // The same relabelling items/index.php's own table already applies -
  // a studio, an artist, or a hardware manufacturer, under the name
  // each domain actually calls it, not "Developer" regardless of what
  // sits in the field.
  $developerLabel = ['video' => 'Studio', 'audio' => 'Artist', 'hardware' => 'Manufacturer'][$domain ?? ''] ?? 'Developer';
  $publisherLabel = ['video' => 'Distributor', 'audio' => 'Label'][$domain ?? ''] ?? 'Publisher';
  ?>
  <div class="formgrid">
    <div class="field field--half">
      <label for="developer"><?= e($developerLabel) ?></label>
      <input id="developer" name="developer" maxlength="255" value="<?= $v('developer', $item['developer']['name'] ?? '') ?>">
    </div>
    <?php if ($domain !== 'hardware'): ?>
    <div class="field field--half">
      <label for="publisher"><?= e($publisherLabel) ?></label>
      <input id="publisher" name="publisher" maxlength="255" value="<?= $v('publisher', $item['publisher']['name'] ?? '') ?>">
    </div>
    <?php endif; ?>
  </div>

  <?php if ($domain !== 'hardware'): ?>
  <?php $titleRef = $item['title_ref'] ?? null; ?>
  <div class="field" style="margin-bottom:.7rem;position:relative">
    <label for="title-search">Linked title</label>
    <input type="hidden" id="title_id" name="title_id" value="<?= (int) ($titleRef['id'] ?? 0) ?>">
    <input type="text" id="title-search" autocomplete="off"
           value="<?= e((string) ($titleRef['name'] ?? '')) ?>"
           placeholder="Search for the canonical title this copy is a release of">
    <div id="title-results" class="dropdown-menu" style="display:none;position:absolute;z-index:5;width:100%;max-height:16rem;overflow:auto;background:var(--mantle);border:1px solid var(--line);border-radius:var(--r);margin-top:.2rem"></div>
    <?php
    // The paragraph that used to explain what a title is for has gone: it was
    // six lines of rationale on a form, and the field is optional and named.
    // The one part that was not explanation is the way to make one, so that
    // stays as a link.
    ?>
    <?php
    // No sentence. The field is named, the placeholder says what to search for,
    // and the one thing that is not explanation - a way to make a title - is the
    // link itself.
    ?>
    <span class="hint" style="display:block;margin-top:.3rem">
      <a href="<?= e(url('/titles/new')) ?>" target="_blank" rel="noopener">Create a new title</a>
    </span>
  </div>
  <?php endif; ?>

  <?php
  /*
   * Which release this is.
   *
   * Catalogue number, region and language have been columns, validated on the
   * way in and reported on the way out, since the beginning - and there has been
   * nowhere to type them. For anybody cataloguing seriously they are the fields
   * that tell two copies apart: a PAL Turrican and a NTSC one are the same title
   * and different objects, and the catalogue number is what a seller quotes.
   *
   * Free text rather than a picker. Region means PAL, NTSC-J, Europe, Scandinavia
   * or "silver box" depending on what somebody collects, and a list that
   * disagrees with them is a list they cannot use.
   */
  ?>
  <div class="formgrid">
    <div class="field field--third">
      <label for="catalog_number">Catalogue number</label>
      <input id="catalog_number" name="catalog_number" maxlength="80" value="<?= $v('catalog_number') ?>">
      <span class="hint">What the publisher printed on it.</span>
    </div>
    <div class="field field--third">
      <label for="region">Region</label>
      <input id="region" name="region" maxlength="80" value="<?= $v('region') ?>"
             list="region-suggestions">
      <?php // Suggestions, not a closed list: the box still takes anything. ?>
      <datalist id="region-suggestions">
        <option value="PAL"><option value="NTSC"><option value="NTSC-J">
        <option value="Europe"><option value="UK"><option value="Scandinavia">
        <option value="North America"><option value="Japan">
      </datalist>
    </div>
    <div class="field field--third">
      <label for="language">Language</label>
      <input id="language" name="language" maxlength="80" value="<?= $v('language') ?>">
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--quarter">
      <label for="release_year">Year</label>
      <input id="release_year" name="release_year" type="number" min="1950" max="2100" value="<?= $v('release_year') ?>">
    </div>
    <div class="field field--quarter">
      <label for="condition_grade">Condition</label>
      <select id="condition_grade" name="condition_grade">
        <?php foreach (['unknown' => 'Not graded', 'mint' => 'Mint', 'near_mint' => 'Near mint',
                         'very_good' => 'Very good', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'] as $val => $label): ?>
          <option value="<?= e($val) ?>" <?= ($item['condition'] ?? 'unknown') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field--quarter">
      <label for="completeness">Completeness</label>
      <?php
      // The same relabelling developer/publisher already get - "manual"
      // means something real on a boxed game or a machine, and reads
      // oddly next to a record's own sleeve or a film's own case. The
      // underlying values are unchanged; only what each one is called
      // moves with the domain, the same as every other label on this
      // form already does.
      $completenessLabels = [
          'audio' => ['unknown' => 'Unrecorded', 'cib' => 'Complete, sleeve and inserts',
                       'boxed_no_manual' => 'Disc/tape only, no sleeve inserts', 'loose' => 'Disc/tape only',
                       'manual_only' => 'Sleeve/booklet only', 'digital' => 'Digital'],
          'video' => ['unknown' => 'Unrecorded', 'cib' => 'Complete, case and inserts',
                       'boxed_no_manual' => 'Cased, no inserts', 'loose' => 'Disc/tape only',
                       'manual_only' => 'Case/sleeve only', 'digital' => 'Digital'],
      ][$domain ?? ''] ?? ['unknown' => 'Unrecorded', 'cib' => 'Complete in box', 'boxed_no_manual' => 'Boxed, no manual',
                            'loose' => 'Loose', 'manual_only' => 'Manual only', 'digital' => 'Digital'];
      ?>
      <select id="completeness" name="completeness">
        <?php foreach ($completenessLabels as $val => $label): ?>
          <option value="<?= e($val) ?>" <?= ($item['completeness'] ?? 'unknown') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field field--quarter">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['owned' => 'Owned', 'wishlist' => 'Wishlist', 'ordered' => 'Ordered', 'sold' => 'Sold'] as $val => $label): ?>
          <?php // An existing entry's own status; a new one takes what the link
                // that opened this form asked for, which is Wanted when it came
                // from the wishlist and Owned everywhere else. ?>
          <option value="<?= e($val) ?>" <?= ($item['status'] ?? $defaultStatus ?? 'owned') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div class="formgrid">
    <div class="field field--third">
      <label for="acquired_on">Acquired on</label>
      <input id="acquired_on" name="acquired_on" type="date" value="<?= $v('acquired_on') ?>">
    </div>
    <div class="field field--third">
      <label for="acquired_from">From</label>
      <input id="acquired_from" name="acquired_from" maxlength="140" value="<?= $v('acquired_from') ?>" placeholder="Retro Games AB">
    </div>
    <div class="field field--third">
      <label for="acquired_price">Price paid</label>
      <div style="display:flex;gap:.4rem">
        <input id="acquired_price" name="acquired_price" type="number" step="0.01" min="0"
               value="<?= ($item['acquired_price'] ?? null) !== null ? e((string) $item['acquired_price']) : '' ?>"
               style="flex:1">
        <?php
        // A list, not three letters typed by hand.
        //
        // A typo saves and then quietly does nothing: an amount in a currency
        // nothing quotes cannot be converted, and the entry shows the number
        // with a code beside it that means nothing to anybody.
        //
        // The entry's own value is always in the list, even where the instance
        // no longer offers it: a price recorded in something is a fact about
        // what was paid, and a select that silently changed it on the next save
        // would rewrite history to suit its options.
        $cur     = strtoupper((string) $v('currency', 'SEK'));
        $options = $currencies ?? [];
        if ($cur !== '' && !isset($options[$cur])) {
            $options = [$cur => $cur] + $options;
        }
        ?>
        <select name="currency" style="width:11rem">
          <?php foreach ($options as $code => $label): ?>
            <option value="<?= e((string) $code) ?>" <?= $cur === $code ? 'selected' : '' ?>>
              <?= e((string) $label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <?php
  // No "Note on how it was acquired".
  //
  // A free-text line about a purchase, beside the date, the price and where it
  // came from - which is where anything worth saying about a purchase already
  // goes. The column stays and the API still takes it, so nothing recorded is
  // lost; this form simply stops asking.
  ?>

  <div class="formgrid">
    <div class="field field--third">
      <label for="rating">Rating</label>
      <input id="rating" name="rating" type="number" min="1" max="10" value="<?= $v('rating') ?>">
    </div>
    <?php
    // No "Estimated value" and no "As of".
    //
    // They were a second place to say what a copy is worth, beside the Valuation
    // panel below - which holds dated observations, knows which currency each
    // was quoted in, and draws them. Two answers to one question, and the entry
    // page had to choose between them.
    //
    // The columns stay and the API still takes them: an observation somebody
    // recorded before this is not lost, and the panel below is where a figure
    // goes now.
    ?>
  </div>

  <div class="field" style="margin-bottom:.7rem">
    <label for="location_path">Location</label>
    <input id="location_path" name="location_path" list="location-suggestions"
           value="<?= e((string) ($item['location']['path'] ?? '')) ?>" placeholder="Retroway 22 › Basement › Book Shelf 1">
    <datalist id="location-suggestions">
      <?php foreach ($locations as $l): ?>
        <option value="<?= e($l['breadcrumb']) ?>">
      <?php endforeach; ?>
    </datalist>
    <span class="hint">Blank clears it. Typed by hand or picked from the list - either way it has to match a real place exactly.</span>
  </div>

  <?php if (!$isNew): ?>
  <div class="formgrid">
    <div class="field field--third">
      <label for="sold_on">Sold on</label>
      <input id="sold_on" name="sold_on" type="date" value="<?= $v('sold_on') ?>">
    </div>
    <div class="field field--third">
      <label for="sold_to">Sold to</label>
      <input id="sold_to" name="sold_to" maxlength="140" value="<?= $v('sold_to') ?>">
    </div>
    <div class="field field--third">
      <label for="sold_price">Sold for</label>
      <div style="display:flex;gap:.4rem">
        <input id="sold_price" name="sold_price" type="number" step="0.01" min="0"
               value="<?= ($item['sold_price'] ?? null) !== null ? e((string) $item['sold_price']) : '' ?>" style="flex:1">
        <?php
        // The same list as what was paid, for the same reason: a typed code
        // saves and then quietly does nothing.
        //
        // Blank is a real answer here - an entry that has not been sold has no
        // currency to name - so the list begins with nothing chosen rather than
        // guessing at one.
        $soldCur = strtoupper((string) $v('sold_currency'));
        $soldOptions = $currencies ?? [];
        if ($soldCur !== '' && !isset($soldOptions[$soldCur])) {
            $soldOptions = [$soldCur => $soldCur] + $soldOptions;
        }
        ?>
        <select name="sold_currency" style="width:11rem">
          <option value="">Not sold</option>
          <?php foreach ($soldOptions as $code => $label): ?>
            <option value="<?= e((string) $code) ?>" <?= $soldCur === $code ? 'selected' : '' ?>>
              <?= e((string) $label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>
  <div class="field" style="margin-bottom:.7rem">
    <label for="sold_note">Note on the sale</label>
    <input id="sold_note" name="sold_note" maxlength="255" value="<?= $v('sold_note') ?>">
  </div>
  <?php endif; ?>

  <?php // Fallback already applied above, near the top of the form. ?>
  <?php if ($domain === 'hardware'): ?>
  <?php $hw = $item['hardware'] ?? null; ?>
  <?php
  // A plain fieldset, like the three below it.
  //
  // This one carried `class="field"` and its own inline border, so it drew a
  // rounded box nothing else on the form has - and `.field` is
  // `display:flex; flex-direction:column`, which is the rule for one labelled
  // input and not for a section holding a dozen. The legend was a `.hint`
  // rather than a legend, so the section header did not match Compatibility or
  // Installed peripherals either.
  ?>
  <fieldset>
    <legend>Hardware</legend>
    <input type="hidden" name="hw_shown" value="1">

    <div class="formgrid">
      <div class="field field--half">
        <label for="working_state">Working state</label>
        <select id="working_state" name="working_state">
          <?php foreach (['untested' => 'Untested', 'working' => 'Working', 'intermittent' => 'Intermittent',
                           'not_working' => 'Not working', 'restored' => 'Restored'] as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= ($hw['working_state'] ?? 'untested') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--half">
        <label for="hw_manufactured_year">Manufactured</label>
        <input id="hw_manufactured_year" name="hw_manufactured_year" type="number" min="1950" max="2100"
               value="<?= ($hw['manufactured_year'] ?? null) !== null ? e((string) $hw['manufactured_year']) : '' ?>">
      </div>
    </div>

    <?php if (!empty($hardwareModels)): ?>
    <?php
    // "Known model" said nothing about what kind of thing it names. The list is
    // already filtered to one or the other by the role this form was opened for.
    $modelLabel = $isMachineRole ? 'Machine model'
        : ($isPeripheralRole ? 'Peripheral model' : 'Known model');
    ?>
    <div class="field" style="margin-bottom:.5rem">
      <label for="hardware-model"><?= e($modelLabel) ?></label>
      <input type="hidden" name="model_shown" value="1">
      <select id="hardware-model" name="hardware_model_id">
        <option value="">Fill in "model / revision" myself</option>
        <?php foreach ($hardwareModels as $hm): ?>
          <?php
          // Everything the model states, carried on the option so choosing one
          // needs no request. A field the model answers is filled and then held:
          // the model is the definition of what an Amiga 2000 is, and a copy of
          // one cannot have a different interface from the thing itself. What
          // the model leaves blank stays editable, because that is a fact about
          // this particular unit and nobody else's business.
          ?>
          <option value="<?= (int) $hm['id'] ?>"
                  data-platform="<?= (int) ($hm['platform_id'] ?? 0) ?>"
                  data-name="<?= e((string) $hm['name']) ?>"
                  data-interface="<?= e((string) ($hm['interface'] ?? '')) ?>"
                  data-fields="<?= e(json_encode(array_map(
                      static fn(array $f): array => [
                          'label' => (string) ($f['label'] ?? ''),
                          'value' => (string) ($f['default_value'] ?? ''),
                      ],
                      (array) ($hm['fields'] ?? [])
                  ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
                  <?php
                  // `model`, not `model_id`.
                  //
                  // item_to_api() reports the catalogued model as an object -
                  // `model.id` and `model.name` - and never as a flat id. This
                  // read the flat one, which is always absent, so the picker
                  // never showed the model an entry already had: a seeded
                  // BigRAM 2008 opened on "fill in myself" as though nothing
                  // had been chosen, and the fields the model states were
                  // editable when they should have been held.
                  ?>
                  <?= (int) ($item['model']['id'] ?? 0) === (int) $hm['id'] ? 'selected' : '' ?>>
            <?= e($hm['name']) ?><?= !empty($hm['platform']['name']) ? ' — ' . e((string) $hm['platform']['name']) : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
      <span class="hint" style="display:block;margin-top:.3rem">
        A real, catalogued model for this platform. Picking one fills in what the model
        already states and holds those fields, since a copy of an <?= e($isPeripheralRole ? 'expansion card' : 'Amiga 2000') ?>
        cannot differ from the model itself - choose "fill in myself" to edit them by hand.
        Only models for the platform chosen above are shown; change the platform first if
        the list looks empty.
      </span>
    </div>
    <?php endif; ?>

    <div class="formgrid">
      <div class="field field--half">
        <label for="hw_model">Model / revision</label>
        <input id="hw_model" name="hw_model" maxlength="160" value="<?= e((string) ($hw['model'] ?? '')) ?>" placeholder="A500 Rev 5">
      </div>
      <div class="field field--half">
        <label for="hw_board_revision">Board revision</label>
        <input id="hw_board_revision" name="hw_board_revision" maxlength="80" value="<?= e((string) ($hw['board_revision'] ?? '')) ?>">
      </div>
    </div>

    <div class="formgrid">
      <div class="field field--half">
        <label for="hw_firmware">Firmware</label>
        <input id="hw_firmware" name="hw_firmware" maxlength="80" value="<?= e((string) ($hw['firmware'] ?? '')) ?>">
      </div>
      <div class="field field--half">
        <label for="hw_serial_number">Serial number</label>
        <input id="hw_serial_number" name="hw_serial_number" maxlength="120" value="<?= e((string) ($hw['serial_number'] ?? '')) ?>">
      </div>
    </div>

    <?php
    /*
     * Interface describes a part, not a machine.
     *
     * The schema says so: interface is "how it attaches to a host". An Amiga
     * 2000 attaches to nothing - it is the thing parts attach to - so asking a
     * machine is asking a question with no answer.
     *
     * "Fits" is gone. It was prose beside a real list: **Fits these machines**
     * below is what the catalogue actually checks when somebody installs a card,
     * and a sentence saying "any big-box Amiga" alongside it is a second answer
     * that nothing reads and that can disagree with the first. Anything the list
     * cannot express belongs in Specifications, which is one editable place
     * rather than a field per idea.
     *
     * "Provides" went the same way, and for the same reason: "8MB Fast RAM" is a
     * specification, and a dedicated box for one kind of specification is a
     * schema decision leaking into a form.
     *
     * Shown for a peripheral, and for hardware whose kind is not yet known -
     * hiding a field somebody has already filled would lose what it holds.
     */
    ?>
    <?php if (!$isMachineRole): ?>
    <div class="formgrid">
      <div class="field field--half">
        <label for="hw_interface">Interface</label>
        <input id="hw_interface" name="hw_interface" maxlength="80" value="<?= e((string) ($hw['interface'] ?? '')) ?>" placeholder="Zorro II">
        <span class="hint" data-locked-hint="hw_interface" hidden>From the model.</span>
      </div>
    </div>
    <?php endif; ?>

    <div class="formgrid">
      <div class="field field--half">
        <label for="hw_recapped_on">Recapped</label>
        <input id="hw_recapped_on" name="hw_recapped_on" type="date" value="<?= e((string) ($hw['recapped_on'] ?? '')) ?>">
      </div>
      <div class="field field--half">
        <label for="hw_serviced_on">Serviced</label>
        <input id="hw_serviced_on" name="hw_serviced_on" type="date" value="<?= e((string) ($hw['serviced_on'] ?? '')) ?>">
      </div>
    </div>

    <div class="field" style="margin-bottom:.6rem">
      <label for="hw_modifications">Modifications</label>
      <textarea id="hw_modifications" name="hw_modifications" rows="2"><?= e((string) ($hw['modifications'] ?? '')) ?></textarea>
    </div>

    <div class="field" style="margin-bottom:0">
      <label>Specifications</label>
      <div id="spec-rows">
        <?php foreach (($hw['specs'] ?? []) as $spec): ?>
          <div class="spec-row" style="display:flex;gap:.5rem;margin-bottom:.4rem">
            <input type="text" name="spec_label[]" value="<?= e($spec['label'] ?? '') ?>" placeholder="Processor" style="flex:1">
            <?php // The answer is the long half - "68030 @ 25MHz with 32MB Fast"
                  // needs the room, and the label rarely does. ?>
            <input type="text" name="spec_value[]" value="<?= e($spec['value'] ?? '') ?>" placeholder="68030 @ 25MHz" style="flex:3">
            <button type="button" class="btn btn--sm" data-up title="Move up">&uarr;</button>
            <button type="button" class="btn btn--sm" data-down title="Move down">&darr;</button>
            <button type="button" class="btn btn--sm" data-remove>&times;</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn btn--sm" id="spec-add">+ Add a row</button>
      <span class="hint" style="display:block;margin-top:.3rem">Whatever this machine has - Processor, Memory, Chipset. A row with no label is dropped when you save.</span>
    </div>
  </fieldset>
  <?php endif; ?>

  <?php
  /*
   * Compatibility: what this fits, and what it runs under.
   *
   * Both tables have been enforced all along - api_link_refusal() consults
   * effective_compatibility() before letting a card into a machine - against
   * lists this client had no way to edit. A rule enforced on data nobody can
   * supply is worse than no rule: it refuses, and the person refused has
   * nowhere to go and fix it.
   *
   * Which section applies is decided by kind, not by domain. A peripheral says
   * which machines it fits. Software says which machines it needs (an A1200
   * rather than any Amiga) and which environments it runs under - both, because
   * a 1995 PC release commonly ran on MS-DOS *and* Windows 3.x, which is why
   * these are ticks and not a select.
   *
   * A machine gets neither: what is inside it is the Installed peripherals
   * section below, which is a different question with a different table.
   *
   * Films and records get neither either, and used to get both. "Which machines
   * does it need" is a question about something that runs, and a record does not
   * run - it plays, on whatever will read the format, which the platform already
   * says. The list offered was machine models, so a DVD was being asked which
   * Amiga it needed. Two sections of ticks nobody could truthfully answer.
   *
   * `$kind` decides, not `$domain`, because the two disagree usefully: a game
   * and an application are both software and are asked the same thing, while a
   * machine and a peripheral are both hardware and are not.
   */
  // The role the form was opened for, or the entry's own kind when editing -
  // `$hwRole` is that answer, worked out once at the top. This read `kind` only,
  // which a new entry does not have, so "Add a game" never offered the section
  // at all and it appeared only on the second visit.
  $kind = $hwRole;
  $runsOnSomething = in_array($kind, ['game', 'application'], true);
  $showCompat = $kind === 'peripheral' || $runsOnSomething;
  $showEnv    = $runsOnSomething;

  $machineModels = $machineModels ?? [];
  $environments  = $environments ?? [];

  // What this entry itself says, not what it inherits from a model - the boxes
  // edit the item's own list, and pre-ticking an inherited answer would make
  // clearing a box look like it did nothing.
  $ownCompat = array_map('intval', $item['compatibility']['own_model_ids'] ?? []);
  $compatFrom = $item['compatibility']['from'] ?? 'none';
  $ownEnv = array_map('intval', array_column($item['environments'] ?? [], 'id'));

  // Only this entry's own machine.
  //
  // Both boxes listed every model and every environment on the instance, grouped
  // by platform - so filing an Amiga game meant scrolling past the PC's and the
  // C64's to find the Amigas, and ticking one of them was possible. A copy
  // cannot be compatible with a machine from another platform; offering it is
  // offering a mistake.
  //
  // Rows that name no platform are kept: those are the ones somebody added by
  // hand without saying, and hiding them would make their own model vanish from
  // a form with no way to tell why - the same rule the platform picker itself
  // follows.
  $chosenPlatform = (int) ($item['platform']['id'] ?? $_GET['platform_id'] ?? 0);
  $forThisPlatform = function (array $rows, array $ticked) use ($chosenPlatform): array {
      if ($chosenPlatform <= 0) {
          return $rows;
      }
      return array_values(array_filter($rows, function (array $r) use ($chosenPlatform, $ticked): bool {
          $own = (int) ($r['platform']['id'] ?? $r['platform_id'] ?? 0);
          // Anything already ticked stays, whatever platform it belongs to.
          //
          // Hiding a claim somebody made is worse than showing one that no
          // longer fits - they can untick it, and a box that vanishes takes the
          // record with it. app.js says the same thing about the rows it hides
          // live; this is that rule applied before the page is sent, so it holds
          // with the script off.
          return $own === 0 || $own === $chosenPlatform
              || in_array((int) ($r['id'] ?? 0), $ticked, true);
      }));
  };
  $machineModels = $forThisPlatform($machineModels, $ownCompat);
  $environments  = $forThisPlatform($environments, $ownEnv);

  $groupBy = function (array $rows): array {
      $out = [];
      foreach ($rows as $r) {
          $out[(string) ($r['platform']['slug'] ?? $r['platform_slug'] ?? '')][] = $r;
      }
      return $out;
  };
  ?>

  <?php if ($showCompat || $showEnv): ?>
  <fieldset>
    <legend>Compatibility</legend>
    <?php
    // Side by side when both are shown, full width when only one is. They are
    // the same kind of question asked of two different lists and read better as
    // a pair than stacked - and stacked, the second box was below the fold on
    // every screen while the first was still scrolling.
    $compatWidth = ($showCompat && $showEnv) ? 'field--half' : 'field--full';
    ?>
    <div class="formgrid">

    <?php if ($showCompat): ?>
      <input type="hidden" name="compat_shown" value="1">
      <div class="field <?= $compatWidth ?>">
        <label>Compatible hardware</label>
        <?php if ($compatFrom === 'model'): ?>
          <p class="hint" style="margin:.2rem 0 .5rem">
            This is currently answered by its model, which wins over anything ticked
            here - a copy of a part cannot fit something the part itself does not.
            Ticks below are kept and take over if the model is ever detached.
          </p>
        <?php else: ?>
          <p class="hint" style="margin:.2rem 0 .5rem">
            <?php // The sentence explaining what the box is for has gone: the
                // heading says Compatible hardware and the ticks say the rest. ?>
          </p>
        <?php endif; ?>
        <?php
        // `data-fits-box`, which app.js has been looking for since the narrowing
        // was written and never found: the box was plain `.fitsbox`, so the
        // script bailed on its first line and every machine on the instance
        // stayed listed whatever platform was chosen.
        //
        // That left the server-side filter as the only narrowing - and that one
        // cannot work on the add page, where no platform has been chosen yet
        // when the page is built.
        ?>
        <div class="fitsbox" data-fits-box>
          <?php $grouped = $groupBy($machineModels); ?>
          <?php foreach ($grouped as $pslug => $group): ?>
            <p class="fitsbox__group"><?= e($pslug !== '' ? $pslug : 'other') ?></p>
            <?php foreach ($group as $m): ?>
              <?php // No inline display:block. .checkline is a flex row that
                    // centres the box against its label; overriding it with
                    // block was what dropped the label onto its own line and
                    // left the tick floating above it. ?>
              <label class="checkline">
                <?php
                // Which machine this model belongs to, which is what the
                // narrowing reads. The box carried the hook and the rows carried
                // nothing, so both halves of one feature were missing and each
                // looked like the other one's job.
                ?>
                <input type="checkbox" name="item_compatibility[]" value="<?= (int) $m['id'] ?>"
                       data-platform="<?= (int) ($m['platform']['id'] ?? $m['platform_id'] ?? 0) ?>"
                       <?= in_array((int) $m['id'], $ownCompat, true) ? 'checked' : '' ?>>
                <span><?= e((string) $m['name']) ?></span>
              </label>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if ($grouped === []): ?>
            <p class="hint" style="margin:0">
              No machine models on file yet, so there is nothing to be specific about.
              Add some under <a href="<?= e(url('/hardware-models?role=machine')) ?>">Machine models</a>.
            </p>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($showEnv): ?>
      <input type="hidden" name="env_shown" value="1">
      <div class="field <?= $compatWidth ?>">
        <label>Compatible environments</label>
        <p class="hint" style="margin:.2rem 0 .5rem">
        </p>
        <?php // `data-env-box`, the same hook and the same story. ?>
        <div class="fitsbox" data-env-box>
          <?php $envGrouped = $groupBy($environments); ?>
          <?php foreach ($envGrouped as $pslug => $group): ?>
            <p class="fitsbox__group"><?= e($pslug !== '' ? $pslug : 'other') ?></p>
            <?php foreach ($group as $os): ?>
              <label class="checkline">
                <input type="checkbox" name="item_environments[]" value="<?= (int) $os['id'] ?>"
                       data-platform="<?= (int) ($os['platform']['id'] ?? $os['platform_id'] ?? 0) ?>"
                       <?= in_array((int) $os['id'], $ownEnv, true) ? 'checked' : '' ?>>
                <span><?= e((string) $os['name']) ?></span>
              </label>
            <?php endforeach; ?>
          <?php endforeach; ?>
          <?php if ($envGrouped === []): ?>
            <p class="hint" style="margin:0">
              No environments in this library yet. They arrive with the platforms when
              you synchronise it, or add them under
              <a href="<?= e(url('/environments')) ?>">Environments</a>.
            </p>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    </div>
  </fieldset>
  <?php endif; ?>

  <?php
  // Only a machine can have anything fitted to it, and only once it
  // exists - a link needs two real ids, and the second one isn't
  // allocated until this entry is saved. The same gate the real app's
  // own hardware form uses.
  $isMachine = $item !== null && ($item['kind'] ?? '') === 'machine';
  ?>
  <?php if ($isMachine): ?>
  <fieldset>
    <legend>Installed peripherals</legend>
    <?php $fitted = $fitted ?? []; $fittable = $fittable ?? []; ?>
    <?php if ($fitted !== []): ?>
        <table class="table" style="margin-bottom:.8rem">
          <tbody>
            <?php foreach ($fitted as $f): ?>
            <tr>
              <td><a href="<?= e(url('/items/' . (int) $f['id'])) ?>"><?= e($f['title']) ?></a></td>
              <td style="text-align:right;width:8rem">
                <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/fitted/remove')) ?>" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="remove" value="<?= (int) $f['link_id'] ?>">
                  <button type="submit" class="btn btn--sm btn--danger">Remove</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <?php if ($fittable === []): ?>
        <p class="hint" style="margin:0">
          Nothing available. Catalogue a peripheral for this machine, and
          it will appear here.
        </p>
      <?php else: ?>
        <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/fitted')) ?>" style="display:flex;gap:.5rem">
          <select name="fit" aria-label="Peripheral to fit" style="flex:1">
            <option value="">Choose a peripheral…</option>
            <?php foreach ($fittable as $a): ?>
              <option value="<?= (int) $a['id'] ?>"><?= e($a['title']) ?></option>
            <?php endforeach; ?>
          </select>
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--sm">Install the peripheral</button>
        </form>
      <?php endif; ?>
  </fieldset>
  <?php endif; ?>

  <?php $isPeripheral = $item !== null && ($item['kind'] ?? '') === 'peripheral'; ?>
  <?php if ($isPeripheral): ?>
  <fieldset>
    <legend>Installed in machine</legend>
    <?php
    $hostId    = (int) ($currentHost['id'] ?? 0);
    $machines  = $installableMachines ?? [];
    ?>
    <?php if ($machines === [] && $hostId === 0): ?>
      <p class="hint" style="margin:0">
        No machine catalogued that this fits. Add one and it appears here.
      </p>
    <?php else: ?>
      <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/installed-in')) ?>">
        <?= csrf_field() ?>
        <select id="installed_in_item_id" name="installed_in_item_id">
          <option value="">Not installed</option>
          <?php $seen = []; foreach ($machines as $mc): $seen[] = (int) $mc['id']; ?>
            <option value="<?= (int) $mc['id'] ?>" <?= $hostId === (int) $mc['id'] ? 'selected' : '' ?>>
              <?= e($mc['title']) ?>
            </option>
          <?php endforeach; ?>
          <?php if ($hostId > 0 && !in_array($hostId, $seen, true)): ?>
            <option value="<?= $hostId ?>" selected><?= e((string) $currentHost['title']) ?> — where it is now</option>
          <?php endif; ?>
        </select>
        <span class="hint" style="display:block;margin-top:.3rem">
          Machines you have catalogued on this platform. A peripheral is in one
          machine or none.
          <?php if ($hostId > 0): ?>To take it out, use the Remove button on the machine's own edit page.<?php endif; ?>
        </span>
        <button class="btn btn--sm" type="submit" style="margin-top:.5rem">Save</button>
      </form>
    <?php endif; ?>
  </fieldset>
  <?php endif; ?>

  <?php if ($domain !== 'hardware' && !empty($models)): ?>
  <div class="field" style="margin-bottom:.5rem">
    <label for="packaging-model">Packaging template</label>
    <select id="packaging-model">
      <option value="">Fill in "what it comes on" myself</option>
      <?php foreach ($models as $m): ?>
        <option value="<?= (int) $m['id'] ?>"
                data-platform="<?= (int) ($m['platform_id'] ?? 0) ?>"
                data-media="<?= e((string) ($m['media'] ?? '')) ?>">
          <?= e($m['name']) ?><?= !empty($m['platform']['name']) ? ' — ' . e((string) $m['platform']['name']) : '' ?>
        </option>
      <?php endforeach; ?>
    </select>
    <span class="hint" style="display:block;margin-top:.3rem">
      A shape this platform's releases generally come in - picking one fills in
      "what it comes on" below. Only templates for the platform chosen above are shown;
      change the platform first if the list looks empty.
    </span>
  </div>
  <?php endif; ?>

  <?php if ($domain !== 'hardware'): ?>
  <div class="field" style="margin-bottom:.7rem">
    <label>What it comes on</label>
    <div id="media-rows">
      <?php foreach (($item['media'] ?? []) as $m): ?>
        <div class="media-row" style="display:flex;gap:.5rem;margin-bottom:.4rem">
          <input type="text" name="media_medium[]" value="<?= e($m['medium'] ?? '') ?>" placeholder="3.5-inch disk" style="flex:2">
          <input type="number" name="media_qty[]" value="<?= (int) ($m['quantity'] ?? 1) ?>" min="1" max="999" style="width:5rem">
          <button type="button" class="btn btn--sm" data-remove>&times;</button>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn--sm" id="media-add">+ Add a row</button>
    <span class="hint" style="display:block;margin-top:.3rem">A row per medium - "6 x 3.5-inch disk" and "1 x CD-ROM" are two rows, not one.</span>
  </div>
  <?php endif; ?>

  <?php if ($domain !== 'hardware'): ?>
  <div class="field" style="margin-bottom:.7rem">
    <input type="hidden" name="item_specs_shown" value="1">
    <label>Specifications</label>
    <div id="item-spec-rows">
      <?php foreach (($item['specs'] ?? []) as $spec): ?>
        <div class="item-spec-row" style="display:flex;gap:.5rem;margin-bottom:.4rem">
          <input type="text" name="item_spec_label[]" value="<?= e($spec['label'] ?? '') ?>" placeholder="Genre" style="flex:1">
          <input type="text" name="item_spec_value[]" value="<?= e($spec['value'] ?? '') ?>" placeholder="Action" style="flex:3">
          <button type="button" class="btn btn--sm" data-up title="Move up">&uarr;</button>
          <button type="button" class="btn btn--sm" data-down title="Move down">&darr;</button>
          <button type="button" class="btn btn--sm" data-remove>&times;</button>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn--sm" id="item-spec-add">+ Add a row</button>
    <span class="hint" style="display:block;margin-top:.3rem">Whatever this has - Genre, Director, Running time. A row with no label is dropped when you save.</span>
  </div>
  <?php endif; ?>

  <?php
  $linkPlaceholder = ['video' => 'IMDb', 'audio' => 'Discogs', 'hardware' => 'Wikipedia'][$domain ?? ''] ?? 'MobyGames';
  ?>
  <div class="field" style="margin-bottom:.7rem">
    <label>Reference links</label>
    <div id="link-rows">
      <?php foreach (($item['links'] ?? []) as $l): ?>
        <div class="link-row" style="display:flex;gap:.5rem;margin-bottom:.4rem">
          <input type="text" name="link_label[]" value="<?= e($l['label'] ?? '') ?>" placeholder="<?= e($linkPlaceholder) ?>" style="flex:1">
          <input type="url" name="link_url[]" value="<?= e($l['url'] ?? '') ?>" placeholder="https://..." style="flex:2">
          <button type="button" class="btn btn--sm" data-remove>&times;</button>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn--sm" id="link-add">+ Add a row</button>
    <span class="hint" style="display:block;margin-top:.3rem">Where this release is documented elsewhere. Label is optional - left blank, the link's own address stands in.</span>
  </div>

  <div class="field" style="margin-bottom:.7rem">
    <label for="tags">Tags</label>
    <input id="tags" name="tags" value="<?= e(implode(', ', $item['tags'] ?? [])) ?>" placeholder="boxed, favourite, for sale">
    <span class="hint">Comma-separated. A name that doesn't exist yet is created.</span>
  </div>

  <div class="field">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="3"><?= $v('notes') ?></textarea>
  </div>

  <div class="formactions">
    <button class="btn btn--accent" type="submit"><?= $isNew ? 'Add entry' : 'Save' ?></button>
    <?php if (!$isNew): ?>
      <a class="btn" href="<?= e(url('/items/' . (int) $item['id'])) ?>">Cancel</a>
    <?php endif; ?>
  </div>
  <?php
  // No "photographs can be added once this is saved". An entry that has just
  // been made opens on its own page, where the button to add them is - so the
  // sentence was explaining a wait that is over by the time anybody reads it.
  ?>
</form>

<?php // Shown on any saved entry, not only one that already has observations -
      // the empty case is where somebody most wants to record the first. ?>
<?php if (!$isNew): ?>
  <?php
  // What has been recorded about what this is worth.
  //
  // A market's quote is evidence rather than gospel: it may be a different
  // edition, a mispriced listing, or simply wrong for a shelf in another
  // country. This is where somebody says so.
  //
  // Its own forms rather than fields in the entry's: an observation is not part
  // of the entry - it belongs to a title and a machine, and two shelves holding
  // the same game share it. Saving the entry should not quietly rewrite what a
  // market said.
  ?>
  <section class="panel" style="margin-top:1.2rem">
    <h2 class="panel__title">Valuation</h2>
    <?php // A table of headers with no rows under it says less than a sentence. ?>
    <?php if (!$observations): ?>
      <p class="hint" style="margin:0 0 .6rem">
        Nothing recorded yet. A lookup fills this in, and so does the form below.
      </p>
    <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Condition</th><th class="num">Amount</th><th>How often</th>
            <th>Seen</th><th>When</th><th style="width:1%"></th></tr>
      </thead>
      <tbody>
        <?php foreach ($observations as $o): ?>
          <?php
          // The form wraps nothing: a <form> between <tr> and <td> is invalid,
          // and a browser moves it out of the table - which leaves the inputs
          // orphaned and submitting nothing. The fields name the row instead.
          ?>
          <tr>
              <td>
                <?= e($o['band'] === 'cib' ? 'complete' : str_replace('_', ' ', (string) $o['band'])) ?>
                <br><span class="hint"><?= e((string) $o['source']) ?></span>
              </td>
              <td class="num">
                <input form="obs-<?= (int) $o['id'] ?>" name="amount" type="number" step="0.01" min="0.01"
                       value="<?= e((string) $o['amount']) ?>" style="width:7rem">
                <?= e((string) $o['currency']) ?>
              </td>
              <td>
                <input form="obs-<?= (int) $o['id'] ?>" name="volume_note" type="text" maxlength="60"
                       value="<?= e((string) ($o['volume_note'] ?? '')) ?>" style="width:10rem">
              </td>
              <td>
                <input form="obs-<?= (int) $o['id'] ?>" name="sales_count" type="number" min="0"
                       value="<?= $o['sales_count'] === null ? '' : (int) $o['sales_count'] ?>"
                       style="width:5rem">
              </td>
              <td>
                <?php // A price is a fact about a day, so the day is a field. ?>
                <input form="obs-<?= (int) $o['id'] ?>" name="observed_on" type="date"
                       value="<?= e((string) $o['observed_on']) ?>" style="width:9.5rem">
              </td>
              <td style="white-space:nowrap">
                <button form="obs-<?= (int) $o['id'] ?>" class="btn btn--sm" type="submit"
                        name="action" value="save">Save</button>
                <?php
                // Removal confirms: an observation that is wrong can be
                // corrected, and one that is removed has to be looked up again.
                ?>
                <button form="obs-<?= (int) $o['id'] ?>" class="btn btn--sm btn--danger" type="submit"
                        name="action" value="delete"
                        data-confirm="Forget this observation?">&times;</button>
              </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
    <?php
    // The forms, outside the table where they are allowed to be. `form=` on each
    // field says which one it belongs to, which is what that attribute is for.
    ?>
    <?php foreach ($observations as $o): ?>
      <form id="obs-<?= (int) $o['id'] ?>" method="post"
            action="<?= e(url('/items/' . (int) $item['id'] . '/observations')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="observation_id" value="<?= (int) $o['id'] ?>">
      </form>
    <?php endforeach; ?>

    <?php
    // And one to add.
    //
    // Observations arrived from an agent or not at all, so a price the owner
    // knew for certain - three copies sold locally, a dealer's asking price -
    // could only be typed into the entry's own "estimated value", which was
    // undated, single-currency and a different question. That field has gone;
    // this is where a figure goes now.
    //
    // Its own form rather than a row in the table above: those each patch one
    // observation, and this creates one.
    ?>
    <form method="post" action="<?= e(url('/items/' . (int) $item['id'] . '/observations')) ?>"
          class="form" style="margin-top:1rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="formgrid">
        <div class="field field--third">
          <label for="obs-new-amount">Record a price</label>
          <input id="obs-new-amount" name="amount" type="number" step="0.01" min="0.01"
                 placeholder="420">
        </div>
        <div class="field field--third">
          <label for="obs-new-when">When</label>
          <?php // Today, because "I saw this today" is what somebody usually means. ?>
          <input id="obs-new-when" name="observed_on" type="date"
                 value="<?= e(date('Y-m-d')) ?>">
        </div>
        <div class="field field--third">
          <label for="obs-new-band">Condition</label>
          <select id="obs-new-band" name="band">
            <?php
            // This copy's own band first, since that is the one being priced -
            // the engine picks the same default when nothing is sent.
            $bands = ['cib' => 'complete', 'loose' => 'loose', 'new' => 'new',
                      'graded' => 'graded', 'box_only' => 'box only',
                      'manual_only' => 'manual only'];
            $ownBand = (string) ($item['valuation']['band'] ?? 'cib');
            ?>
            <?php foreach ($bands as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $key === $ownBand ? 'selected' : '' ?>>
                <?= e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field field--half">
          <label for="obs-new-note">How often</label>
          <input id="obs-new-note" name="volume_note" type="text" maxlength="60"
                 placeholder="seen locally">
        </div>
        <div class="field field--half">
          <label for="obs-new-seen">Sales seen</label>
          <input id="obs-new-seen" name="sales_count" type="number" min="0">
        </div>
      </div>
      <div class="formactions">
        <button class="btn" type="submit">Record it</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php
// No photo section here.
//
// It had already shrunk to a sentence pointing at the photos page, and a panel
// whose whole content is "this is somewhere else" is a panel that costs a
// heading and gives nothing.
//
// Two comment blocks had also collected here, one of them with no opening tag -
// so its text was printing on the page as though it were prose.
?>

<?php if (!$isNew): ?>
<form method="post" action="<?= e(url('/items/' . (int) $item['id'])) ?>" style="margin-top:1.5rem">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="delete">
  <button class="btn" type="submit"
          data-confirm="Remove &quot;<?= e($item['title']) ?>&quot;? This cannot be undone from here.">
    Remove this entry
  </button>
</form>
<?php endif; ?>

<script>
/* Specification rows - add a blank pair, remove any row by its own button.
 * Plain DOM cloning rather than a template string, so the two inputs stay
 * real form fields the moment they exist rather than needing their own
 * event wiring after the fact. One generic initializer, called once per
 * repeater, rather than the same logic copied for specs and media with
 * only the field names changed. */
(function () {
  'use strict';

  function initRepeater(opts) {
    var list = document.getElementById(opts.listId);
    var add  = document.getElementById(opts.addId);
    if (!list || !add) { return; }

    /* Remove, and move up or down.
     *
     * Order matters in these lists - a specification list reads top to bottom
     * and Processor before Storage is not the same page as the reverse - and
     * the only way to reorder one was to retype it. The rows are submitted in
     * document order, so moving the element is the whole change: nothing
     * renumbers and no index is stored.
     */
    function wire(row) {
      var rm = row.querySelector('[data-remove]');
      if (rm) { rm.addEventListener('click', function () { row.remove(); ends(); }); }

      var up = row.querySelector('[data-up]');
      if (up) {
        up.addEventListener('click', function () {
          var prev = row.previousElementSibling;
          if (prev) { list.insertBefore(row, prev); ends(); }
        });
      }
      var down = row.querySelector('[data-down]');
      if (down) {
        down.addEventListener('click', function () {
          var next = row.nextElementSibling;
          if (next) { list.insertBefore(next, row); ends(); }
        });
      }
    }

    /* The first row cannot go up and the last cannot go down.
     *
     * Disabled rather than hidden, so the buttons do not shift position as rows
     * move - a control that jumps under the pointer while being used is worse
     * than one that greys out.
     */
    function ends() {
      var rows = list.querySelectorAll('.' + opts.rowClass);
      Array.prototype.forEach.call(rows, function (r, i) {
        var up = r.querySelector('[data-up]'), down = r.querySelector('[data-down]');
        if (up)   { up.disabled   = (i === 0); }
        if (down) { down.disabled = (i === rows.length - 1); }
      });
    }

    Array.prototype.forEach.call(list.querySelectorAll('.' + opts.rowClass), wire);
    ends();

    add.addEventListener('click', function () {
      var row = document.createElement('div');
      row.className = opts.rowClass;
      row.style.display = 'flex';
      row.style.gap = '.5rem';
      row.style.marginBottom = '.4rem';
      row.innerHTML = opts.rowHtml;
      list.appendChild(row);
      wire(row);
      ends();
      row.querySelector('input').focus();
    });
  }

  initRepeater({
    listId: 'spec-rows', addId: 'spec-add', rowClass: 'spec-row',
    rowHtml: '<input type="text" name="spec_label[]" placeholder="Processor" style="flex:1">' +
             '<input type="text" name="spec_value[]" placeholder="68030 @ 25MHz" style="flex:3">' +
             '<button type="button" class="btn btn--sm" data-up title="Move up">&uarr;</button><button type="button" class="btn btn--sm" data-down title="Move down">&darr;</button><button type="button" class="btn btn--sm" data-remove>&times;</button>'
  });

  initRepeater({
    listId: 'media-rows', addId: 'media-add', rowClass: 'media-row',
    rowHtml: '<input type="text" name="media_medium[]" placeholder="3.5-inch disk" style="flex:2">' +
             '<input type="number" name="media_qty[]" value="1" min="1" max="999" style="width:5rem">' +
             '<button type="button" class="btn btn--sm" data-remove>&times;</button>'
  });

  initRepeater({
    listId: 'item-spec-rows', addId: 'item-spec-add', rowClass: 'item-spec-row',
    rowHtml: '<input type="text" name="item_spec_label[]" placeholder="Genre" style="flex:1">' +
             '<input type="text" name="item_spec_value[]" placeholder="Action" style="flex:3">' +
             '<button type="button" class="btn btn--sm" data-up title="Move up">&uarr;</button><button type="button" class="btn btn--sm" data-down title="Move down">&darr;</button><button type="button" class="btn btn--sm" data-remove>&times;</button>'
  });

  initRepeater({
    listId: 'link-rows', addId: 'link-add', rowClass: 'link-row',
    rowHtml: '<input type="text" name="link_label[]" placeholder="<?= e($linkPlaceholder) ?>" style="flex:1">' +
             '<input type="url" name="link_url[]" placeholder="https://..." style="flex:2">' +
             '<button type="button" class="btn btn--sm" data-remove>&times;</button>'
  });

  // Packaging template - filtered to the chosen platform, and filling
  // in "what it comes on" is all it does. No hidden state carried
  // beyond that: choosing one is a one-time convenience for a field
  // that would otherwise be typed by hand, not a link kept to the
  // template afterward.
  var modelSel = document.getElementById('packaging-model');
  var platSel  = document.querySelector('[data-platform-select]');
  if (modelSel && platSel) {
    var filterModels = function () {
      var wanted = platSel.value;
      Array.prototype.forEach.call(modelSel.options, function (opt) {
        if (!opt.value) { return; }
        var show = !wanted || opt.dataset.platform === wanted;
        opt.hidden = !show;
        if (!show && modelSel.value === opt.value) { modelSel.value = ''; }
      });
    };
    platSel.addEventListener('change', filterModels);
    filterModels();

    modelSel.addEventListener('change', function () {
      var opt = modelSel.options[modelSel.selectedIndex];
      var media = opt ? opt.dataset.media : '';
      if (!media) { return; }
      var mediumInput = document.querySelector('#media-rows input[name="media_medium[]"]');
      if (mediumInput && !mediumInput.value) {
        mediumInput.value = media;
      } else if (!mediumInput) {
        // No row yet - the media-add button already knows how to make
        // one; reusing it here rather than a second way of building
        // the same markup.
        var addBtn = document.getElementById('media-add');
        if (addBtn) {
          addBtn.click();
          var newInput = document.querySelector('#media-rows input[name="media_medium[]"]');
          if (newInput) { newInput.value = media; }
        }
      }
    });
  }

  // Known hardware model - same idea, for the hardware side: filtered
  // to the chosen platform, and picking one fills in "model / revision"
  // and, where the catalogued model states one, the interface field.
  // A one-time convenience the same way the packaging template above
  // is - nothing about the choice persists beyond the fields it fills.
  var hwModelSel = document.getElementById('hardware-model');
  if (hwModelSel && platSel) {
    var filterHwModels = function () {
      var wanted = platSel.value;
      Array.prototype.forEach.call(hwModelSel.options, function (opt) {
        if (!opt.value) { return; }
        var show = !wanted || opt.dataset.platform === wanted;
        opt.hidden = !show;
        if (!show && hwModelSel.value === opt.value) { hwModelSel.value = ''; }
      });
    };
    platSel.addEventListener('change', filterHwModels);
    filterHwModels();

    // What the model states, filled in and then held.
    //
    // `readonly`, not `disabled`: a disabled input posts nothing, so locking the
    // interface that way would have saved the entry with no interface at all -
    // the field would look filled and arrive empty. readonly keeps the value in
    // the form and out of the person's hands, which is the whole intent.
    //
    // Only the fields the model actually answers. A model that states no
    // interface leaves the interface editable, because then it is a fact about
    // this unit rather than about the model - and holding an empty box would be
    // holding nothing.
    var hwLocked = [
      { id: 'hw_model',     key: 'name' },
      { id: 'hw_interface', key: 'interface' }
      // `fits` was here and its input is gone. A locked field that does not
      // exist is a null every time a model is chosen - harmless today and a
      // silent no-op that outlives the reason for it.
    ];

    var applyHwModel = function () {
      var opt = hwModelSel.options[hwModelSel.selectedIndex];
      var chosen = opt && opt.value;

      hwLocked.forEach(function (f) {
        var input = document.getElementById(f.id);
        if (!input) { return; }
        var stated = chosen ? (opt.dataset[f.key] || '') : '';
        var hint = document.querySelector('[data-locked-hint="' + f.id + '"]');

        if (stated) {
          input.value = stated;
          input.readOnly = true;
          input.setAttribute('aria-readonly', 'true');
          input.classList.add('is-fromodel');
          if (hint) { hint.hidden = false; }
        } else {
          // Released when the model is cleared or swapped for one that says
          // nothing here. The value is left alone rather than wiped: it may be
          // something typed by hand before the model was picked, and throwing
          // that away on a stray click would be its own small disaster.
          input.readOnly = false;
          input.removeAttribute('aria-readonly');
          input.classList.remove('is-fromodel');
          if (hint) { hint.hidden = true; }
        }
      });
    };

    // The model's specification rows, added to the ones already there.
    //
    // Added, never replacing: the rows on screen may be this unit's own -
    // somebody typed the serial-numbered detail before picking the model - and
    // throwing that away on a dropdown change would be a real loss for a
    // convenience. A label the form already has is left alone rather than
    // duplicated, so picking the same model twice is a no-op.
    //
    // Editable, unlike the three fields above. What the model *is* cannot differ
    // per copy; what a copy has very much can - a particular Amiga 2000 may have
    // had its memory changed, and the model saying 1MB is a starting point
    // rather than a fact about this one.
    var seedSpecs = function () {
      var opt = hwModelSel.options[hwModelSel.selectedIndex];
      if (!opt || !opt.value) { return; }
      var fields = [];
      try { fields = JSON.parse(opt.dataset.fields || '[]'); } catch (e) { return; }
      if (!fields.length) { return; }

      var list = document.getElementById('spec-rows');
      var add  = document.getElementById('spec-add');
      if (!list || !add) { return; }

      var have = {};
      Array.prototype.forEach.call(list.querySelectorAll('input[name="spec_label[]"]'), function (el) {
        if (el.value.trim()) { have[el.value.trim().toLowerCase()] = true; }
      });

      fields.forEach(function (f) {
        if (!f.label || have[f.label.toLowerCase()]) { return; }
        // An empty row already on the form is filled rather than left blank
        // above the ones being added.
        var blank = null;
        Array.prototype.forEach.call(list.querySelectorAll('.spec-row'), function (row) {
          var l = row.querySelector('input[name="spec_label[]"]');
          var v = row.querySelector('input[name="spec_value[]"]');
          if (!blank && l && !l.value.trim() && v && !v.value.trim()) { blank = row; }
        });
        if (!blank) {
          add.click();
          var rows = list.querySelectorAll('.spec-row');
          blank = rows[rows.length - 1];
        }
        if (!blank) { return; }
        blank.querySelector('input[name="spec_label[]"]').value = f.label;
        blank.querySelector('input[name="spec_value[]"]').value = f.value || '';
        have[f.label.toLowerCase()] = true;
      });
    };

    hwModelSel.addEventListener('change', function () { applyHwModel(); seedSpecs(); });
    // applyHwModel on load too, so editing an entry that already names a model
    // shows the same held fields it will show after a change. seedSpecs is
    // deliberately *not* called on load: the rows are already saved by then, and
    // re-adding them would grow the list every time the page was opened.
    applyHwModel();
  }

  // Title search - live, as typed, rather than every title in the
  // library pre-loaded into a picker that could run to thousands of
  // rows. Narrowed to the chosen platform once one is picked, the same
  // way TheGamesDB or IGDB narrow a metadata search - a title search
  // with no platform filter mixes an Amiga release in with a same-named
  // DOS one.
  var titleInput = document.getElementById('title-search');
  var titleIdField = document.getElementById('title_id');
  var titleResults = document.getElementById('title-results');
  if (titleInput && titleIdField && titleResults) {
    var lastQuery = '';
    var searchTimer = null;

    var closeResults = function () {
      titleResults.style.display = 'none';
      titleResults.innerHTML = '';
    };

    var runSearch = function () {
      var q = titleInput.value.trim();
      if (q.length < 2) { closeResults(); return; }
      lastQuery = q;
      var params = new URLSearchParams({ q: q });
      if (platSel && platSel.value) { params.set('platform_id', platSel.value); }
      fetch('<?= e(url('/titles/search')) ?>?' + params.toString())
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (q !== lastQuery) { return; } // a later keystroke already superseded this reply
          var rows = (json && json.data) || [];
          if (rows.length === 0) { closeResults(); return; }
          titleResults.innerHTML = '';
          rows.forEach(function (t) {
            var row = document.createElement('div');
            row.className = 'dropdown-menu__item';
            row.style.cssText = 'padding:.5rem .7rem;cursor:pointer;border-bottom:1px solid var(--line)';
            var bits = [t.name];
            if (t.subtitle) { bits.push(t.subtitle); }
            var meta = [t.developer, t.release_year].filter(Boolean).join(' · ');
            row.innerHTML = '<div>' + bits.map(function (b) {
              return b.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; });
            }).join(' — ') + '</div>' +
              (meta ? '<div class="hint" style="font-size:.75rem">' + meta.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; }) + '</div>' : '');
            row.addEventListener('click', function () {
              titleInput.value = t.name;
              titleIdField.value = t.id;
              closeResults();
            });
            titleResults.appendChild(row);
          });
          titleResults.style.display = 'block';
        })
        .catch(closeResults);
    };

    titleInput.addEventListener('input', function () {
      // Typing changes the text away from whatever was linked - the id
      // only means something once a result from the list below is
      // actually clicked again.
      titleIdField.value = '';
      clearTimeout(searchTimer);
      searchTimer = setTimeout(runSearch, 300);
    });
    titleInput.addEventListener('blur', function () {
      // A short delay, not an immediate close - a click landing on a
      // result row fires blur first, and closing before that click is
      // handled would throw the selection away.
      setTimeout(closeResults, 150);
    });
  }
})();
</script>
