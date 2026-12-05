<?php
/**
 * One entry, shown as the kind of thing it is.
 *
 * @var array $item @var array $images @var array $contains @var array $inside @var array $linkRelations
 */

// What each domain calls the two companies. The entry form and the browse table
// have relabelled these for a long time; this page had not, so a film's studio
// was headed "Developer" and a record label was a "Publisher".
$domain = $item['domain'] ?? '';
$kind   = $item['kind'] ?? '';
$developerLabel = ['video' => 'Studio', 'audio' => 'Artist', 'hardware' => 'Manufacturer'][$domain] ?? 'Developer';
$publisherLabel = ['video' => 'Distributor', 'audio' => 'Label'][$domain] ?? 'Publisher';

// Whether this account may change this entry.
//
// The engine answers it per item - membership decides, not role - and sends it
// on the item itself. Defined here rather than beside the pictures because the
// buttons that need it start at the top of the page.
$canEdit = !empty($item['can_edit']);

$isHardware   = $domain === 'hardware';
$isMachine    = $kind === 'machine';
$isPeripheral = $kind === 'peripheral';

// What the three condition components are called here.
//
// "Box, Manual, Media" is a boxed software release. A film has a case, an insert
// and a disc; a record has a sleeve, an inner and the record itself; a machine
// has none of the three in that sense - what matters is whether it works.
$componentLabels = [
    'video'    => ['box' => 'Case',   'manual' => 'Insert',   'media' => 'Disc or tape'],
    'audio'    => ['box' => 'Sleeve', 'manual' => 'Inner',    'media' => 'Record or disc'],
    'hardware' => ['box' => 'Box',    'manual' => 'Manual',   'media' => 'Cables and extras'],
][$domain] ?? ['box' => 'Box', 'manual' => 'Manual', 'media' => 'Media'];

// A one-word noun for this copy, used wherever the page talks about the object.
$copyWord = $isHardware ? 'unit' : 'copy';
?>

<?php
// The cover beside the title rather than above it.
//
// Everything was stacked full width: a 280px picture, then the title under it,
// then the maker, then the buttons - which on a wide screen is a column of short
// lines down the left and a page of nothing to the right, and reads as four
// unrelated blocks rather than one entry.
//
// The grid collapses to one column under 40rem, where stacking is right.
?>
<?php if ($cleanupReview !== null): ?>
  <nav class="formactions" aria-label="Cleanup review">
    <span><?= e($cleanupReview['label']) ?></span>
    <a class="btn" href="<?= e(url('/items/health/next', [
        'library' => $item['library']['slug'], 'view' => $cleanupReview['view'], 'after' => $item['id'],
    ])) ?>">Next item</a>
    <a href="<?= e(url('/items/health', ['library' => $item['library']['slug']])) ?>">Library health</a>
  </nav>
<?php endif; ?>
<div class="titleblock" style="--spine: var(--accent-2)">
  <div class="entry-head">
    <?php if (!empty($item['cover']['display'])): ?>
      <?php $coverSource = $item['cover']['source'] ?? null; ?>
      <div class="entry-head__art">
        <?php
        // The cover opens too.
        //
        // It was the one picture on the page that could not be looked at
        // properly - the largest thing on screen and the only one that did
        // nothing when clicked.
        //
        // `original` where there is one: the cover is served at display size,
        // and enlarging that gives a bigger blurry copy rather than more of the
        // photograph. A stock picture has no original and falls back.
        ?>
        <a href="<?= e($item['cover']['original'] ?? $item['cover']['display']) ?>"
           data-full="<?= e($item['cover']['original'] ?? $item['cover']['display']) ?>"
           data-caption="<?= e($item['title'] ?? '') ?>"
           target="_blank" rel="noopener noreferrer">
          <img src="<?= e($item['cover']['display']) ?>" alt="">
        </a>
        <?php if ($coverSource === 'stock' || $coverSource === 'category'): ?>
          <?php
          // Four words, not two sentences. The distinction still has to be
          // drawn - a blank mock-up of a DVD case is convincing enough at a
          // glance to be taken for a photograph of this copy - but that is a
          // label's job.
          ?>
          <p class="hint" style="margin:.4rem 0 0">
            <?= $coverSource === 'stock' ? 'Standard picture' : "This branch's picture" ?>
          </p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="entry-head__facts">
      <span class="eyebrow"><?= e($item['platform']['name'] ?? '') ?> · <?= e($item['category']['name'] ?? '') ?></span>
      <h1 style="margin:.2rem 0 0"><?= e($item['title']) ?></h1>
      <?php if (!empty($item['title_ref']['id'])): ?>
        <p><a href="<?= e(url('/titles/' . $item['title_ref']['id'] . '/copies')) ?>">Compare copies</a>
          <?php if (!empty($item['can_edit'])): ?>
            · <a href="<?= e(url('/items/' . $item['id'] . '/copy-unlink')) ?>">Unlink copy</a>
          <?php endif; ?>
        </p>
      <?php endif; ?>

      <?php if (!empty($item['subtitle'])): ?><p class="sub" style="margin:.15rem 0 0"><?= e($item['subtitle']) ?></p><?php endif; ?>

      <?php
      // Named, not just listed. Two company names separated by a slash is only
      // readable if you already know which is which - and which they are differs
      // by domain, which is exactly what somebody looking at an unfamiliar entry
      // does not know.
      ?>
      <?php if (!empty($item['developer']) || !empty($item['publisher'])): ?>
        <p style="margin:.5rem 0 0">
          <?php if (!empty($item['developer'])): ?>
            <span class="hint"><?= e($developerLabel) ?></span>
            <?= e($item['developer']['name']) ?>
          <?php endif; ?>
          <?php if (!empty($item['publisher']) && (empty($item['developer']) || $item['publisher']['id'] !== $item['developer']['id'])): ?>
            <?php if (!empty($item['developer'])): ?><br><?php endif; ?>
            <span class="hint"><?= e($publisherLabel) ?></span>
            <?= e($item['publisher']['name']) ?>
          <?php endif; ?>
        </p>
      <?php endif; ?>
      <?php if (!empty($item['release_year'])): ?>
        <p style="margin:.35rem 0 0"><span class="hint">Released</span> <?= (int) $item['release_year'] ?></p>
      <?php endif; ?>

      <p style="margin:.9rem 0 0">
        <?php
        // Offered only where the engine says this account may write.
        //
        // These have never checked. A viewer on a shared shelf saw Edit and Look
        // up, pressed one, and met a refusal on the far side - which reads as a
        // broken button rather than as a shelf that is not theirs to change.
        //
        // Related items stays: it is a way of reading the catalogue, and the
        // page it opens refuses its own writes.
        ?>
        <?php if ($canEdit): ?>
        <a class="chip" href="<?= e(url('/items/' . (int) $item['id'] . '/edit')) ?>">Edit</a>
        <?php
        // Looking a release up is something you do *to* an entry, from the page
        // that shows it - not a field on the form that describes it. It sat on
        // the editor, which meant opening a form of eighteen fields to press one
        // button and come straight back.
        //
        // The mobile clients put it here, and somebody moving between the two
        // should not have to learn two places.
        ?>
        <?php
        // Two questions, two buttons.
        //
        // "What is this release" and "what is a copy worth" are answered by
        // different sources and their answers do not mix: one offers fields to
        // copy onto the entry, the other offers numbers that are not fields at
        // all. One list would have to explain, for every row, which kind it is.
        //
        // The second only when a source can answer it. `can_value` comes from
        // the engine, so a price source added later lights this without the
        // client being touched.
        ?>
        <?php
        // Only when somebody would answer. `can_look_up` is the engine asking
        // providers_for() about this entry's own branch - a branch nobody is
        // asked about must not offer to ask, which is a rule this client used to
        // carry as an attribute on every category option and a script to read
        // it. Neither exists any more; the question does, and it is the engine's.
        ?>
        <?php if (!empty($item['can_look_up'])): ?>
        <a class="chip" href="<?= e(url('/metadata/lookup',
            ['item' => (int) $item['id'], 'kind' => 'details'])) ?>">Look up details</a>
        <?php endif; ?>
        <?php if (!empty($item['can_value'])): ?>
          <a class="chip" href="<?= e(url('/metadata/lookup',
              ['item' => (int) $item['id'], 'kind' => 'prices'])) ?>">Look up valuation</a>
        <?php endif; ?>
        <?php endif; ?>
        <a class="chip" href="<?= e(url('/items/' . (int) $item['id'] . '/links')) ?>">Where is it used?</a>
        <a class="chip" href="<?= e(url('/items/' . (int) $item['id'] . '/label')) ?>">Print QR label</a>
        <?php if ($isMachine && !empty($item['model']['id'])): ?>
          <a class="chip" href="<?= e(url('/hardware-models/' . (int) $item['model']['id'] . '/parts')) ?>">Find compatible parts</a>
        <?php endif; ?>
        <?php if ($isHardware && ($maintenance ?? null) !== null): ?>
          <a class="chip" href="#maintenance">Maintenance history</a>
        <?php endif; ?>
      </p>
    </div>
  </div>

  <?php
  // No strip here.
  //
  // It listed every picture that was not the cover, and the two sections at the
  // foot of the page - the publisher's and the user's - already list all of
  // them, named and told apart. Three galleries on one page showed the same
  // photographs twice and gave the duplicate no heading to say which half it
  // came from.
  //
  // The cover stays, and opens like the rest.
  ?>
</div>

<?php if ($contains || $inside): ?>
<div class="cols cols--main" style="margin-bottom:1rem">
  <?php if ($contains): ?>
  <section class="panel">
    <?php
    // "Installed peripherals" when that is what these are, which on a machine it
    // almost always is - a card in a slot, and the word somebody uses for it.
    //
    // Not unconditionally: this panel carries four relations, and a bundled
    // manual or a spare is contained without being installed. So the heading
    // follows the rows rather than the panel's name for them.
    $allInstalled = $contains !== []
        && array_reduce($contains, fn($c, $l) => $c && ($l['relation'] ?? '') === 'installed_in', true);
    ?>
    <h2 class="panel__title"><?= $allInstalled ? 'Installed peripherals' : 'Contains' ?></h2>
    <table class="table table--plain">
      <?php foreach ($contains as $l): ?>
        <tr>
          <td><a href="<?= e(url('/items/' . (int) $l['id'])) ?>"><?= e($l['title']) ?></a></td>
          <td class="hint"><?= e($linkRelations[$l['relation']] ?? $l['relation']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </section>
  <?php endif; ?>
  <?php if ($inside): ?>
  <section class="panel">
    <h2 class="panel__title">Part of</h2>
    <table class="table table--plain">
      <?php foreach ($inside as $l): ?>
        <tr>
          <td><a href="<?= e(url('/items/' . (int) $l['id'])) ?>"><?= e($l['title']) ?></a></td>
          <td class="hint"><?= e($linkRelations[$l['relation']] ?? $l['relation']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </section>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($isHardware && ($maintenance ?? null) !== null): ?>
  <?php require __DIR__ . '/maintenance.php'; ?>
<?php endif; ?>

<div class="cols cols--main">
  <?php
  /*
   * A column that is always a column.
   *
   * Every panel below is conditional on having something to say, which is right -
   * and on a freshly added entry *none* of them does. The wide left track then
   * has no children at all, the aside becomes the grid's first item and lands in
   * it, and the page reads as a different layout: narrow panels down the left,
   * nothing on the right, while an older entry beside it is two proper columns.
   *
   * The grid needs an occupant, so this is one. A `<div>` rather than a panel
   * with an apology in it: somebody who has not graded a copy is not owed a
   * paragraph about grading, and an empty column is quieter than a full one
   * saying nothing.
   */
  ?>
  <div>
  <?php
  /*
   * Which release this is.
   *
   * Above condition, because it answers a different and earlier question: not
   * "what state is it in" but "which one is it". A PAL Turrican and an NTSC one
   * are the same title and different objects, and the catalogue number is what a
   * seller quotes back.
   *
   * Only what is filled in. Three labels against dashes describes nothing.
   */
  $release = array_filter([
      'Catalogue number' => $item['catalog_number'] ?? null,
      'Barcode'          => $item['barcode'] ?? null,
      'Region'           => $item['region'] ?? null,
      'Language'         => $item['language'] ?? null,
  ], static fn($v): bool => $v !== null && $v !== '');
  ?>
  <?php if ($release !== []): ?>
  <section class="panel">
    <h2 class="panel__title">This copy</h2>
    <table class="table table--plain">
      <?php foreach ($release as $label => $value): ?>
        <tr>
          <td><?= e($label) ?></td>
          <?php // Monospaced: a catalogue number and a barcode are strings to be
                // compared character by character against a box or a listing. ?>
          <td class="mono" style="font-size:.85rem"><?= e((string) $value) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </section>
  <?php endif; ?>

  <?php
  // What is graded, and nothing about what is not.
  //
  // The intent was already here - the parts are drawn only where they have a
  // label - but every part had one: the engine answered "Not graded" for a
  // column nobody had filled in, so the guard passed on all of them and the
  // panel showed four rows saying nothing.
  //
  // Counted first, because a heading with nothing under it is worse than no
  // heading: it reads as something that failed to load.
  $graded = [];
  if (!empty($item['condition_label'])) {
      $graded['Overall'] = $item['condition_label'];
  }
  foreach (['box', 'manual', 'media'] as $part) {
      if (!empty($item['components'][$part]['label'])) {
          $graded[$componentLabels[$part]] = $item['components'][$part]['label'];
      }
  }
  if (!empty($item['completeness_label'])) {
      $graded['Completeness'] = $item['completeness_label'];
  }
  ?>
  <?php
  // The panel holds more than the grades: the machine's own fields, the
  // specifications, what it was made from and what it comes on. Guarding it on
  // the grades alone hid all of that on an entry nobody had graded, which is a
  // worse fault than the empty heading it was meant to fix.
  //
  // So: drawn when any of its parts has something. The heading inside is what is
  // conditional on the grades.
  $hasSpecs = !empty($item['hardware']['specs']) || !empty($item['specs']);
  ?>
  <?php if ($graded !== [] || !empty($item['hardware']) || $hasSpecs
            || !empty($item['software_model']) || !empty($item['media'])): ?>
  <section class="panel">
    <?php if ($graded !== []): ?>
      <h2 class="panel__title">Condition</h2>
      <table class="table table--plain">
        <?php foreach ($graded as $label => $value): ?>
          <tr><td><?= e((string) $label) ?></td><td><?= e((string) $value) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <?php if (!empty($item['hardware'])): ?>
      <?php
      /*
       * The hardware fields, split the way the entry form splits them.
       *
       * Interface, Provides and Fits describe a part: how it attaches, what it
       * adds, what it goes inside. An Amiga 2000 is the thing parts attach to,
       * so the form stopped asking a machine those three - and this page kept
       * showing them, which is the same mistake read-only.
       */
      $hwFields = ['model' => 'Model', 'board_revision' => 'Board revision',
                   'serial_number' => 'Serial number', 'firmware' => 'Firmware',
                   'working_state' => 'Working state', 'manufactured_year' => 'Manufactured'];
      if (!$isMachine) {
          // Interface only. `provides` and `fits` are no longer asked for -
          // "8MB Fast RAM" is a Specification row, and what a card fits is the
          // checked list this page already shows under "Fits".
          //
          // Still shown when a card carries one from before, because hiding a
          // value that is there is losing it in the only place somebody would
          // look to find out it exists.
          $hwFields += ['interface' => 'Interface'];
          if (!empty($item['hardware']['provides'])) { $hwFields += ['provides' => 'Provides']; }
          if (!empty($item['hardware']['fits']))     { $hwFields += ['fits' => 'Fits']; }
      }
      $hwFields += ['recapped_on' => 'Recapped', 'serviced_on' => 'Serviced',
                    'modifications' => 'Modifications'];
      ?>
      <h2 class="panel__title" style="margin-top:1.2rem"><?= $isPeripheral ? 'The part' : 'The machine' ?></h2>
      <table class="table table--plain">
        <?php foreach ($hwFields as $k => $label): ?>
          <?php if (!empty($item['hardware'][$k])): ?>
            <tr><td><?= e($label) ?></td><td><?= e((string) $item['hardware'][$k]) ?></td></tr>
          <?php endif; ?>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <?php
    // What it fits, and what it runs under.
    //
    // Both have been recorded and enforced for a while - a link into a machine
    // is refused against the first - and neither was ever shown here, so the
    // page could not answer the question the data exists to answer.
    // Only for the kinds that can truthfully answer it.
    //
    // Films and records were offered these boxes for a while and could have been
    // ticked, so the rows may exist - but "needs an Amiga 1200" under a DVD is
    // wrong however it got there. Hidden rather than deleted: leftover data is
    // somebody's mistake to undo, and destroying it on their behalf while
    // showing them nothing is a worse answer than not drawing it.
    $showsCompat = in_array($kind, ['peripheral', 'game', 'application'], true);
    $compat = $showsCompat ? ($item['compatibility'] ?? null) : null;
    $compatNames = $compat['names'] ?? [];
    ?>
    <?php if ($compatNames !== []): ?>
      <h2 class="panel__title" style="margin-top:1.2rem">
        <?= $isPeripheral ? 'Fits these machines' : 'Needs one of these' ?>
      </h2>
      <p><?= e(implode(', ', $compatNames)) ?></p>
      <?php if (($compat['from'] ?? '') === 'model'): ?>
        <p class="hint" style="margin:.2rem 0 0">Stated by its model rather than by this <?= e($copyWord) ?>.</p>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ($showsCompat && !empty($item['environments'])): ?>
      <h2 class="panel__title" style="margin-top:1.2rem">Runs under</h2>
      <p><?= e(implode(', ', array_column($item['environments'], 'name'))) ?></p>
    <?php endif; ?>

    <?php
    // Whichever of the two places actually holds this entry's own spec
    // rows - a hardware detail row's own specs, or the entry's own
    // column for everything else - shown the same way either way, since
    // a person reading this page has no reason to care which table a
    // genre or a processor speed happens to live in.
    $specRows = !empty($item['hardware']['specs']) ? $item['hardware']['specs'] : ($item['specs'] ?? []);
    // Filtered here rather than in the loop, so a set where nothing has been
    // filled in draws no panel at all instead of a heading over an empty table.
    $specRows = array_values(array_filter($specRows,
        fn($spec) => trim((string) ($spec['value'] ?? '')) !== ''));
    ?>
    <?php
    // The ones that have an answer, counted before the heading is drawn.
    //
    // `!empty($specRows)` asks whether the entry has any specification fields,
    // which is not the same as whether any of them say anything - and a heading
    // over an empty table reads as something that failed to load.
    $specRows = array_values(array_filter($specRows,
        fn($spec) => trim((string) ($spec['value'] ?? '')) !== ''));
    ?>
    <?php if (!empty($specRows)): ?>
      <h2 class="panel__title" style="margin-top:1.2rem"><?= [
          'hardware' => 'Specifications',
          'video'    => 'About the film',
          'audio'    => 'About the record',
      ][$domain] ?? 'Details' ?></h2>
      <table class="table table--plain">
        <?php foreach ($specRows as $spec): ?>
          <tr><td><?= e((string) ($spec['label'] ?? '')) ?></td><td><?= e((string) $spec['value']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <?php
    /*
     * Which template this was made from.
     *
     * The hardware side has always shown its model - it is on the entry itself.
     * The software side records it on the *title*, because "big box, two floppies
     * and a manual" describes a release rather than one copy of it, and the entry
     * never mentioned it. So the packaging templates looked like something only
     * machines used, when in fact most entries come from one.
     *
     * Only when there is one. A title typed by hand is a perfectly good title,
     * and a row saying "made from: nothing" would be noise on most shelves.
     */
    $madeFrom = $item['software_model'] ?? null;
    ?>
    <?php if ($madeFrom !== null): ?>
      <h2 class="panel__title" style="margin-top:1.2rem">Made from</h2>
      <table class="table table--plain">
        <tr>
          <td>Packaging</td>
          <td>
            <a href="<?= e(url('/software-models')) ?>"><?= e((string) $madeFrom['name']) ?></a>
          </td>
        </tr>
      </table>
      <p class="hint" style="margin:.2rem 0 0">
        The template this release was made from. It filled in what the box holds and
        what it comes on; changing it here would change every copy of the release.
      </p>
    <?php endif; ?>

    <?php if (!empty($item['media'])): ?>
      <h2 class="panel__title" style="margin-top:1.2rem"><?= $isHardware ? 'Supplied with' : 'Comes on' ?></h2>
      <table class="table table--plain">
        <?php foreach ($item['media'] as $m): ?>
          <tr><td><?= e($m['medium']) ?></td><td><?= (int) $m['quantity'] ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </section>
  <?php endif; ?>
  </div>

  <aside>
    <?php
    // Status first.
    //
    // "Have I still got this" is the question somebody scanning an entry asks
    // before any of the others, and it was at the foot of the column under
    // valuation, photographs and where it is kept - which is where somebody
    // looks last.
    ?>
    <section class="panel">
      <h2 class="panel__title">Status</h2>
      <p><?= e($item['status_label'] ?? $item['status'] ?? '—') ?></p>
      <?php
      // What it sold for is not here.
      //
      // Status answers "have I still got it"; what it fetched and when is money,
      // and money is the panel below - beside what was paid and what it is
      // worth, which are the figures somebody compares it against. It was in
      // both places, and the two lines said the same thing in different words.
      ?>
    </section>

    <?php if (!empty($item['valuation'])): ?>
      <?php $v = $item['valuation']; ?>
      <section class="panel">
        <h2 class="panel__title">Price and valuation</h2>
        <?php
        // The band that matches this copy, not six numbers.
        //
        // A loose disc and a boxed copy are worth very different money, and the
        // one that matters is the one on the shelf. The engine picks it from the
        // entry's own completeness and sends nothing when the market does not
        // quote that state.
        ?>
        <?php
        // In this instance's money, when there is a rate to convert by.
        //
        // The market quotes dollars and a shelf in Sweden is not priced in
        // dollars. The published figure stays underneath rather than being
        // replaced: it is what the source actually said, and a converted number
        // with no original beside it cannot be checked against anything.
        $shown = $v['shown'] ?? null;
        $money = function (float $amount, string $currency): string {
            return ($currency === 'USD' ? '$' : $currency . ' ') . number_format($amount, 2);
        };
        ?>
        <p style="font-size:1.4rem;margin:0">
          <?= e($money((float) ($shown['amount'] ?? $v['amount']),
                       (string) ($shown['currency'] ?? $v['currency']))) ?>
        </p>
        <?php if ($shown !== null): ?>
          <p class="hint" style="margin:.1rem 0 0">
            <?= e($money((float) $v['amount'], (string) $v['currency'])) ?> as published
          </p>
        <?php elseif (!empty($v['not_converted'])): ?>
          <?php
          // Said, rather than left to be guessed at. A price in dollars on an
          // instance set to kronor looks like the setting did not take - it did,
          // and this is the different thing that is missing.
          ?>
          <p class="hint" style="margin:.1rem 0 0">
            <?= e((string) $v['not_converted']) ?>
          </p>
        <?php endif; ?>
        <p class="hint" style="margin:.2rem 0 0">
          <?php
          // How much the number is worth believing, in the source's own words.
          //
          // A price with no volume beside it is a guess wearing a decimal point:
          // $599.50 and "rare" says something quite different from $599.50 and
          // "3 sales per year".
          ?>
          <?= e($v['band'] === 'cib' ? 'complete' : str_replace('_', ' ', (string) $v['band'])) ?>
          <?php if (!empty($v['volume_note'])): ?>
            &middot; <?= e($v['volume_note']) ?>
          <?php endif; ?>
          <?php if ($v['sales_count'] !== null): ?>
            &middot; <?= (int) $v['sales_count'] ?> sale<?= $v['sales_count'] === 1 ? '' : 's' ?> seen
          <?php endif; ?>
        </p>
        <?php
        // What it has been doing, when there is more than one observation.
        //
        // A single price answers "what is it worth"; two or more answer "which
        // way is it going", which is the question somebody deciding whether to
        // sell is actually asking - and the whole reason observations are rows
        // rather than a column that gets overwritten.
        //
        // Drawn as an SVG rather than a table: the shape is the answer, and
        // twelve dates and twelve figures is the shape hidden in a list.
        ?>
        <?php $series = $history[$v['band']] ?? []; ?>
        <?php
        // What was paid, on the same axis.
        //
        // "Worth $272" means one thing on its own and another beside "paid $40"
        // - the comparison the two numbers exist to support, and reading it off
        // two figures in different parts of the page is work somebody should not
        // have to do.
        //
        // Converted to the same money as the line, or left out. A flat line at a
        // number in a different currency is worse than no line: it is the right
        // shape and the wrong scale, and nothing about it looks wrong.
        //
        // Worked out before the line is drawn, because whether there is a line
        // at all now depends on it.
        $paid = null;
        $paidCurrency = (string) ($item['acquired_shown']['currency'] ?? $item['currency'] ?? '');
        $lineCurrency = (string) ($shown['currency'] ?? $v['currency']);
        if ($item['acquired_price'] !== null && $paidCurrency === $lineCurrency) {
            $paid = (float) ($item['acquired_shown']['amount'] ?? $item['acquired_price']);
        }

        // A purchase counts as a point.
        //
        // "Paid 240, now worth 272" is a line with two ends and the answer
        // somebody is looking for - refusing to draw it because only one of them
        // came from a market was a rule about where numbers come from rather
        // than about whether there is anything to show.
        //
        // Drawn from the purchase forward: the market's observations sit after
        // it in time, which is the order they happened in.
        //
        // A purchase only makes a second point when its date is known - without
        // one there is nowhere on the timeline to put it.
        $paidFirst = $paid !== null && count($series) === 1
            && (bool) strtotime((string) ($item['acquired_on'] ?? ''));
        ?>
        <?php if (count($series) > 1 || $paidFirst): ?>
          <?php
          // Points on a timeline, not a row of evenly spaced dots.
          //
          // The line was drawn by index: four observations sat a quarter apart
          // whether they were a week or three years apart, which draws the shape
          // of a schedule rather than of a price. A purchase from 2019 beside a
          // quote from last month is exactly the case that made it obvious.
          $observed = array_map(fn($p) => (float) $p['amount'], $series);
          $points3  = [];
          foreach ($series as $p) {
              $points3[] = ['at' => strtotime((string) $p['observed_on']) ?: 0,
                            'amount' => (float) $p['amount']];
          }
          // What was paid, on the day it was paid.
          //
          // Only when that day is known. A purchase with no date placed at zero
          // sits seventy years before everything else and squashes the whole
          // series into the last half-percent of the picture - a line that is
          // technically correct and shows nothing.
          //
          // Without a date the rule below still draws, which is the honest half:
          // the level is known even when the moment is not.
          $paidAt = $paid === null ? null : strtotime((string) ($item['acquired_on'] ?? ''));
          if ($paid !== null && $paidAt) {
              $points3[] = ['at' => $paidAt, 'amount' => $paid, 'paid' => true];
          }
          usort($points3, fn($a, $b) => $a['at'] <=> $b['at']);

          $amounts = array_map(fn($p) => $p['amount'], $points3);
          $low  = min($amounts);
          $high = max($amounts);
          $span = $high - $low ?: 1;

          // The horizontal is time. A single day - everything recorded at once -
          // has no width to spread over, so those are spaced evenly instead:
          // a line squeezed to one x is a dot pretending to be a trend.
          $times = array_map(fn($p) => $p['at'], $points3);
          $from  = min($times);
          $to    = max($times);
          $width = $to - $from;

          $points = [];
          foreach ($points3 as $ix => $p) {
              $x = $width > 0
                  ? (($p['at'] - $from) / $width) * 100
                  : (count($points3) > 1 ? ($ix / (count($points3) - 1)) * 100 : 0);
              // Inverted, because SVG counts down and money reads up.
              $points[] = round($x, 1) . ',' . round(28 - (($p['amount'] - $low) / $span) * 26, 1);
          }
          $first = $amounts[0];
          $last  = $amounts[count($amounts) - 1];

          // What it sold for, if it did.
          //
          // Same currency rule as the purchase: a sale in euros drawn on a line
          // in kronor is the right shape at the wrong scale, and nothing about
          // it looks wrong. Left out rather than converted at today's rate,
          // which would be a third number nobody recorded.
          $sold = null;
          if (($item['status'] ?? '') === 'sold' && ($item['sold_price'] ?? null) !== null) {
              $soldCurrency = (string) ($item['sold_currency'] ?? $item['currency'] ?? '');
              if ($soldCurrency === $lineCurrency) {
                  $sold = (float) $item['sold_price'];
              }
          }
          $soldAt = $sold === null ? null : (strtotime((string) ($item['sold_on'] ?? '')) ?: null);

          // The picture, with a scale to read it against.
          //
          // This was a 2.6rem sparkline with no axis at all: a shape, and no way
          // to say what any point on it was worth or when it happened. The
          // numbers were underneath in a table, which means reading a shape in
          // one place and its scale in another.
          //
          // Zero at the bottom, not the lowest observation. A y-axis that starts
          // at the cheapest quote makes a 5% drift look like a collapse - and
          // this chart exists to be read against what was paid, which is a
          // comparison of two heights. Heights only compare from a common floor.
          $chartW = 700.0;
          $chartH = 300.0;
          $padL   = 78.0;   // room for "2,200 SEK"
          $padR   = 14.0;
          $padT   = 14.0;
          $padB   = 42.0;   // room for the year labels
          $plotW  = $chartW - $padL - $padR;
          $plotH  = $chartH - $padT - $padB;

          $ceiling = max($amounts);
          if ($paid !== null) { $ceiling = max($ceiling, $paid); }
          if ($sold !== null) { $ceiling = max($ceiling, $sold); }
          // A round number above the tallest thing drawn, so the top gridline is
          // a figure somebody can hold in their head rather than 1,873.40.
          $step = $ceiling <= 0 ? 1.0 : pow(10, floor(log10($ceiling / 4)));
          $niceStep = $step;
          // 1.25 is in the list because without it a ceiling of 45,000 jumps to a top
          // gridline of 80,000 and draws the whole series in the bottom half of the
          // picture. Found by running the arithmetic over a spread of ceilings
          // rather than by looking at one chart that happened to be fine.
          foreach ([1, 1.25, 2, 2.5, 5, 10] as $mult) {
              $niceStep = $step * $mult;
              if ($niceStep * 4 >= $ceiling) { break; }
          }
          $top = $niceStep * 4;

          $xAt = function (int $at) use ($from, $to, $padL, $plotW): float {
              $width = $to - $from;
              return $width > 0 ? $padL + (($at - $from) / $width) * $plotW : $padL + $plotW / 2;
          };
          $yAt = function (float $amount) use ($top, $padT, $plotH): float {
              return $padT + $plotH - ($top > 0 ? ($amount / $top) * $plotH : 0);
          };

          // Evenly spaced when everything was recorded on one day, the same rule
          // the old line used: a series squeezed to one x is a dot pretending to
          // be a trend.
          $plot = [];
          foreach ($points3 as $ix => $p) {
              $x = ($to - $from) > 0
                  ? $xAt((int) $p['at'])
                  : $padL + (count($points3) > 1 ? ($ix / (count($points3) - 1)) * $plotW : $plotW / 2);
              $plot[] = ['x' => round($x, 1), 'y' => round($yAt((float) $p['amount']), 1),
                         'paid' => !empty($p['paid'])];
          }

          // The years actually spanned, one label each, and never more than can
          // be read: a decade of observations is not ten legible labels.
          $ticks = [];
          if ($to > $from) {
              $y1 = (int) date('Y', $from);
              $y2 = (int) date('Y', $to);
              $every = max(1, (int) ceil((($y2 - $y1) + 1) / 6));
              for ($y = $y1; $y <= $y2; $y += $every) {
                  $at = strtotime($y . '-01-01') ?: $from;
                  $ticks[] = ['x' => round($xAt(max($at, $from)), 1), 'label' => (string) $y];
              }
              // The last year always, so the right-hand end is dated.
              if ($ticks === [] || (int) end($ticks)['label'] !== $y2) {
                  $ticks[] = ['x' => round($xAt($to), 1), 'label' => (string) $y2];
              }
          }

          $axisMoney = function (float $amount) use ($lineCurrency): string {
              return ($lineCurrency === 'USD' ? '$' : '')
                  . number_format($amount, 0)
                  . ($lineCurrency === 'USD' ? '' : ' ' . $lineCurrency);
          };
          ?>
          <svg viewBox="0 0 <?= (int) $chartW ?> <?= (int) $chartH ?>"
               style="width:100%;height:auto;margin-top:.5rem"
               role="img"
               aria-label="Purchase price compared with estimated market value over time">
            <?php
            // Gridlines and their figures. Dashed and dim: they are there to be
            // read off, not to be looked at.
            ?>
            <?php for ($i = 0; $i <= 4; $i++): ?>
              <?php $gy = round($padT + $plotH - ($i / 4) * $plotH, 1); ?>
              <line x1="<?= e((string) $padL) ?>" y1="<?= e((string) $gy) ?>"
                    x2="<?= e((string) ($chartW - $padR)) ?>" y2="<?= e((string) $gy) ?>"
                    stroke="var(--faint)" stroke-width="1" stroke-dasharray="4 4"
                    stroke-opacity=".45" vector-effect="non-scaling-stroke" />
              <text x="<?= e((string) ($padL - 10)) ?>" y="<?= e((string) ($gy + 4)) ?>"
                    text-anchor="end" font-size="13" fill="var(--faint)">
                <?= e($axisMoney($niceStep * $i)) ?>
              </text>
            <?php endfor; ?>

            <?php foreach ($ticks as $t): ?>
              <text x="<?= e((string) $t['x']) ?>" y="<?= e((string) ($chartH - 14)) ?>"
                    text-anchor="middle" font-size="13" fill="var(--faint)">
                <?= e($t['label']) ?>
              </text>
            <?php endforeach; ?>

            <?php if ($paid !== null): ?>
              <?php
              // What was paid, level across the whole width.
              //
              // It was a dashed rule before, which reads as an annotation on the
              // market's line rather than as the other half of the comparison.
              // It is a series: the price never moved, and a flat line is what
              // "never moved" looks like beside one that did.
              $paidY = round($yAt($paid), 1);
              ?>
              <line x1="<?= e((string) $padL) ?>" y1="<?= e((string) $paidY) ?>"
                    x2="<?= e((string) ($chartW - $padR)) ?>" y2="<?= e((string) $paidY) ?>"
                    stroke="var(--good)" stroke-width="2"
                    vector-effect="non-scaling-stroke" />
              <?php foreach ($plot as $p): ?>
                <circle cx="<?= e((string) $p['x']) ?>" cy="<?= e((string) $paidY) ?>" r="4"
                        fill="var(--good)" />
              <?php endforeach; ?>
            <?php endif; ?>

            <polyline points="<?= e(implode(' ', array_map(fn($p) => $p['x'] . ',' . $p['y'], $plot))) ?>"
                      fill="none" stroke="var(--accent)" stroke-width="2.5"
                      stroke-linejoin="round" vector-effect="non-scaling-stroke" />
            <?php foreach ($plot as $p): ?>
              <circle cx="<?= e((string) $p['x']) ?>" cy="<?= e((string) $p['y']) ?>" r="4.5"
                      fill="var(--accent)" stroke="var(--base)" stroke-width="1.5" />
            <?php endforeach; ?>

            <?php if ($sold !== null && $soldAt !== null && $to > $from): ?>
              <?php
              // Where the sale actually happened, against what the market was
              // saying at the time. "Sold for 1,900" is in the line underneath;
              // this is the part of it that is a fact about a moment.
              $sx = round($xAt($soldAt), 1);
              $sy = round($yAt($sold), 1);
              ?>
              <line x1="<?= e((string) $sx) ?>" y1="<?= e((string) $padT) ?>"
                    x2="<?= e((string) $sx) ?>" y2="<?= e((string) ($padT + $plotH)) ?>"
                    stroke="var(--dim)" stroke-width="1" stroke-dasharray="3 4"
                    stroke-opacity=".6" vector-effect="non-scaling-stroke" />
              <circle cx="<?= e((string) $sx) ?>" cy="<?= e((string) $sy) ?>" r="6"
                      fill="var(--base)" stroke="var(--good)" stroke-width="2.5" />
            <?php endif; ?>
          </svg>

          <?php
          // The key, under the picture rather than in it.
          //
          // Two lines of the same weight in different colours need one, and the
          // shapes alone were doing the work before - a hollow dot meaning "this
          // one is what you paid" is a convention somebody has to be told.
          $keys = [['colour' => 'var(--accent)', 'label' => 'Market value']];
          if ($paid !== null) { $keys[] = ['colour' => 'var(--good)', 'label' => 'Purchase price']; }
          if ($sold !== null && $soldAt !== null) { $keys[] = ['colour' => 'var(--good)', 'label' => 'Sold', 'hollow' => true]; }
          ?>
          <p style="display:flex;gap:1.2rem;justify-content:center;flex-wrap:wrap;margin:.4rem 0 0">
            <?php foreach ($keys as $k): ?>
              <span class="hint" style="display:inline-flex;align-items:center;gap:.4rem">
                <span aria-hidden="true" style="display:inline-block;width:.6rem;height:.6rem;border-radius:50%;
                      <?= empty($k['hollow'])
                          ? 'background:' . e($k['colour'])
                          : 'border:2px solid ' . e($k['colour']) ?>"></span>
                <?= e($k['label']) ?>
              </span>
            <?php endforeach; ?>
          </p>

          <?php
          // Which way it has gone, and by how much. One phrase.
          //
          // This was a sentence restating the whole trade - purchased for,
          // sold for, profit - and every figure in it is already in the table
          // directly underneath, with the date it belongs to. Saying it twice in
          // two shapes is not emphasis; it is two things to keep in agreement.
          //
          // What the table cannot say is the direction, which is the one thing
          // somebody is looking for and the reason the two lines are drawn.
          //
          // Against what was paid, always. The market's own first-to-last drift
          // is a different question and would put a different number under the
          // same words depending on what happened to be recorded.
          if ($paid !== null):
              $closing = $sold ?? $amounts[count($amounts) - 1];
              $change  = $closing - $paid;
              $up      = $change >= 0;
              $pct     = $paid > 0 ? sprintf(' (%+.0f%%)', ($change / $paid) * 100) : '';
              // A sale is settled; a valuation is not. "Profit" on something
              // still on the shelf reports a quote as a result.
              $word = $sold !== null
                  ? ($up ? 'Profit' : 'Loss')
                  : ($up ? 'Value increase' : 'Value depreciation');
          ?>
            <p style="margin:.5rem 0 0">
              <?php if ($sold !== null): ?>
                <span style="color:var(--dim)">Sold</span> &middot;
              <?php endif; ?>
              <span style="color:<?= $up ? 'var(--good)' : 'var(--bad)' ?>">
                <?= e($word) ?> <?= e($money(abs($change), $lineCurrency)) ?><?= e($pct) ?>
              </span>
            </p>
          <?php elseif ($sold !== null): ?>
            <p style="margin:.5rem 0 0">
              <?php
              // Sold, and nothing more. Without a purchase price there is no
              // profit to state, and taking the market's quote as the other half
              // would be reporting a guess as a result.
              ?>
              <span style="color:var(--dim)">Sold</span>
            </p>
          <?php endif; ?>
          <?php
          // A table, not a sentence.
          //
          // "109.88 to 109.88 over 1 observation · paid 25.00, up on it · up"
          // is four facts joined by middots, wrapping mid-phrase in a narrow
          // column. Each of them is a row.
          //
          // The colours match the chart, so the legend is the table: no key to
          // read and nothing to remember between looking at the line and looking
          // at the numbers.
          $money = function (float $amount) use ($shown, $v): string {
              $currency = (string) ($shown['currency'] ?? $v['currency']);
              return ($currency === 'USD' ? '$' : $currency . ' ') . number_format($amount, 2);
          };
          // Paid and the change on it are in the line under the chart now, which
          // is where the whole trade is stated at once. Repeating them here made
          // the table say a second time what the sentence above it had just
          // said, in a different order and to two decimal places.
          //
          // What stays is what the sentence cannot carry: the dates each figure
          // belongs to, and the spread the market has quoted across.
          $rows = [];
          if ($paid !== null) {
              $rows[] = ['label' => 'Paid', 'value' => $money($paid),
                         'colour' => 'var(--good)', 'note' => $item['acquired_on'] ?? null];
          }
          $rows[] = ['label' => count($series) === 1 ? 'Worth' : 'Latest',
                     'value' => $money($amounts[count($amounts) - 1]),
                     'colour' => 'var(--accent)',
                     'note' => (string) ($series[count($series) - 1]['observed_on'] ?? '')];
          if (count($series) > 1) {
              $rows[] = ['label' => 'Range',
                         'value' => $money(min($observed)) . ' – ' . $money(max($observed)),
                         'colour' => null,
                         'note' => count($series) . ' observations'];
          }
          if ($sold !== null) {
              // The sale, with its date. The profit itself is in the sentence
              // above; this is the moment it happened, which the sentence has no
              // room for.
              $rows[] = ['label' => 'Sold', 'value' => $money($sold),
                         'colour' => 'var(--good)', 'note' => $item['sold_on'] ?? null];
          }
          ?>
          <table class="table table--plain" style="margin-top:.5rem">
            <?php foreach ($rows as $r): ?>
              <tr>
                <td style="white-space:nowrap">
                  <?php if ($r['colour'] !== null): ?>
                    <span aria-hidden="true" style="display:inline-block;width:.55rem;height:.55rem;
                          border-radius:50%;background:<?= e($r['colour']) ?>;margin-right:.4rem"></span>
                  <?php endif; ?>
                  <?= e($r['label']) ?>
                </td>
                <td style="text-align:right;white-space:nowrap"><?= e($r['value']) ?></td>
                <td class="hint" style="text-align:right;white-space:nowrap">
                  <?= e((string) ($r['note'] ?? '')) ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </table>
        <?php
        // Nothing said about *why* there is no chart.
        //
        // "One observation so far; a trend needs a second" explained the
        // software's own reasoning to somebody who came to read a price. The
        // figure is above, the date is in the row beneath, and a missing line is
        // not a fault that needs apologising for - a chart appears when there is
        // something to draw and does not when there is not.
        ?>
        <?php endif; ?>

        <?php
        // No "as of" line.
        //
        // The date the figure was true is the third column of the Worth row in
        // the table above, beside the figure itself - which is where it belongs
        // and where somebody comparing it with the purchase date is already
        // looking. Repeated at the foot of the panel it was the same date twice
        // with nothing else in the sentence.
        //
        // The warning underneath it is not the same fact and stays: a price with
        // no sales behind it in this condition came from somewhere else, and
        // nothing else on the panel says so.
        ?>
        <?php if ($v['sales_count'] === 0): ?>
          <p class="hint" style="margin:.35rem 0 0">
            No sales in this condition - the figure comes from elsewhere.
          </p>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <section class="panel">
      <h2 class="panel__title">Where it is</h2>
      <p><?= $item['location']['path'] ?? 'Not set' ?></p>
      <?php if (!empty($item['location_position'])): ?><p class="hint"><?= e($item['location_position']) ?></p><?php endif; ?>
    </section>

    <?php
    // No "Acquired" panel.
    //
    // What was paid is a line on the price chart above - level across the whole
    // width, against what the market has said since - which is the comparison
    // the figure is for. The date and where it came from are in the rows under
    // that chart. A panel repeating them was the same three facts in a second
    // place, with no chart to read them against.
    ?>

  </aside>
</div>

<?php
/*
 * Two galleries, not one.
 *
 * `kind` says what a picture shows - a box front, a manual, the media. That was
 * the only axis this page used, so the publisher's own artwork and a photograph
 * somebody took of their own worn copy sat in the same strip looking equally
 * authoritative. They answer different questions: the artwork says what the
 * release looked like when it was new, and the photographs say what this copy
 * is like now, which is the whole point of recording condition at all.
 *
 * `provenance` is the axis that separates them and has been on item_images
 * throughout - metadata agents have always written 'official' - so this is the
 * client catching up with a distinction the engine already drew.
 */
$official = [];
$personal = [];
foreach ($images as $img) {
    if (($img['provenance'] ?? 'personal') === 'official') { $official[] = $img; } else { $personal[] = $img; }
}

/*
 * The pictures, to look at.
 *
 * Working on them - adding, describing, covering, moving, removing - is on
 * /photos, which is the shape the mobile clients have. This page had a gallery
 * with four buttons on every thumbnail and two upload forms below, on a page
 * whose job is reading an entry.
 */
$official = [];
$personal = [];
foreach ($images as $img) {
    if (($img['provenance'] ?? 'personal') === 'official') { $official[] = $img; } else { $personal[] = $img; }
}

$officialLabel = [
    'hardware' => 'Stock photos',
    'software' => 'Release artwork',
    'video'    => 'Cover art',
    'audio'    => 'Sleeve art',
][$domain] ?? 'Release artwork';

// "User photos", not "your own".
//
// A shared shelf has several people adding to it, and half of what is in this
// half was taken by somebody else - so "your own" is wrong on the page it is
// most often read on.
$personalLabel = ['hardware' => 'User photos'][$domain] ?? 'User photos and scans';

$strip = function (string $heading, array $shots) use ($item) {
    if ($shots === []) { return; }
    ?>
    <section class="panel" style="margin-top:1.2rem" data-gallery>
      <h2 class="panel__title"><?= e($heading) ?></h2>
      <div style="display:flex;gap:.7rem;flex-wrap:wrap">
        <?php foreach ($shots as $img): ?>
          <?php
          // A real link to the real file, enhanced into a lightbox by the
          // script. Without it - or with a middle click - this still opens the
          // photograph, which is what it did before.
          ?>
          <a href="<?= e($img['urls']['original'] ?? '#') ?>"
             data-full="<?= e($img['urls']['original'] ?? '') ?>"
             data-caption="<?= e(trim(($img['kind_label'] ?? '') . ' ' . ($img['caption'] ?? ''))) ?>"
             target="_blank" rel="noopener noreferrer">
            <img src="<?= e($img['urls']['thumb'] ?? '') ?>" alt="<?= e($img['caption'] ?? '') ?>"
                 title="<?= e($img['kind_label'] ?? '') ?><?= !empty($img['is_primary']) ? ' · cover' : '' ?>"
                 style="width:6rem;height:6rem;object-fit:cover;border-radius:6px;<?= !empty($img['is_primary']) ? 'outline:2px solid var(--accent-2)' : '' ?>">
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php
};

$strip($officialLabel, $official);
$strip($personalLabel, $personal);
?>

<?php if ($canEdit || $images !== []): ?>
<p style="margin-top:1rem">
  <a class="chip" href="<?= e(url('/items/' . (int) $item['id'] . '/photos')) ?>">
    <?= $canEdit ? 'Add or edit photos' : 'All photos' ?>
  </a>
</p>
<?php endif; ?>

<?php if (!empty($item['notes']) || !empty($item['description'])): ?>
<section class="panel">
  <?php if (!empty($item['description'])): ?>
    <h2 class="panel__title"><?= [
        'hardware' => 'About this model',
        'video'    => 'Synopsis',
        'audio'    => 'About this record',
    ][$domain] ?? 'About the release' ?></h2>
    <p><?= nl2br(e($item['description'])) ?></p>
  <?php endif; ?>
  <?php if (!empty($item['notes'])): ?>
    <h2 class="panel__title" style="margin-top:1rem">Notes on this <?= e($copyWord) ?></h2>
    <p><?= nl2br(e($item['notes'])) ?></p>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
  <h2 class="panel__title">Rating</h2>
  <?php partial('rating', ['rating' => $item['rating'] ?? null]); ?>
</section>
