<?php /** @var array $rows @var array $library @var int $page @var int $pages @var int $total @var string|null $domain
       @var array $active @var string $sort @var string $view @var array $platforms
       @var array $categories @var array $genres */
$heading = ['software' => 'Software', 'hardware' => 'Hardware',
            'video' => 'Video', 'audio' => 'Audio'][$domain ?? ''] ?? 'Collection';
$pageUrl = fn(int $p) => url('/items', array_filter(array_merge($active, ['sort' => $sort, 'domain' => $domain, 'view' => $view, 'page' => $p])));
$viewUrl = fn(string $v) => url('/items', array_filter(array_merge($active, ['sort' => $sort, 'domain' => $domain, 'view' => $v])));
// "Developer" carries the maker on every domain - a studio, an artist,
// or a hardware manufacturer, the same column under the name each
// domain actually calls it. Hardware has no separate publisher concept
// of its own (a card's maker and its seller are the same fact, if
// either is known at all), so that column, and the media column that
// only ever meant a software format, both drop out for it entirely
// rather than showing empty.
$developerLabel = ['video' => 'Studio', 'audio' => 'Artist', 'hardware' => 'Manufacturer'][$domain ?? ''] ?? 'Developer';
$publisherLabel = ['video' => 'Distributor', 'audio' => 'Label'][$domain ?? ''] ?? 'Publisher';
$showPublisherColumn = $domain !== 'hardware';
// Media (what a software release comes on) only ever meant something
// for software - hardware has no such column at all, and a film or a
// record's own physical format is already named by its platform
// (VHS, Blu-ray, vinyl, CD), not a separate field worth repeating.
$showMediaColumn = $domain === 'software' || $domain === null;
// Kind (game versus application, machine versus peripheral) is a real
// software/hardware distinction with nothing to say about a film or a
// record - dropped from the table for those two domains the same way
// it's already dropped from the filter bar above.
$showKindColumn = in_array($domain, ['software', 'hardware', null], true);
// The search box's own placeholder, and the "kind" filter (games versus
// applications) both assume software - neither means anything for a
// film or a record, so kind drops out entirely for those two domains
// rather than offering a choice that can never apply.
$searchPlaceholder = [
    'video' => 'Title, studio, catalog no.',
    'audio' => 'Title, artist, catalog no.',
][$domain ?? ''] ?? 'Title, developer, catalog no.';
$showKindFilter = in_array($domain, ['software', 'video', null], true);
// Everything with genres is browsed by genre, across every platform that has
// one; hardware alone keeps the platform's own branch, because there the
// platform is the answer - an Amiga graphics card is not a PC one.
// See the genre list in items_index().
$genres = $genres ?? [];
$useGenres = in_array($domain, ['video', 'audio', 'software'], true);
// Movies and TV Shows are two different things to browse, the same way machines
// and peripherals are - and both are a category_role, so the engine answers this
// with the same column test.
$kindOptions = $domain === 'video'
    ? ['movie' => 'Movies', 'tv_show' => 'TV shows']
    : ['game' => 'Games', 'software' => 'Applications'];
// "Games or applications" spelled out the two options in the label and then
// again in the dropdown beneath it. The label's job is to name the question, not
// to answer it - and on a narrow screen a four-word label wraps to three lines
// above a control two words wide.
$kindLabel = ['video' => 'Video type', 'software' => 'Software type'][$domain ?? ''] ?? 'Type';
$conditionOptions = ['unknown' => 'Not graded', 'mint' => 'Mint', 'near_mint' => 'Near mint',
    'very_good' => 'Very good', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor'];
$statusOptions = ['owned' => 'Owned', 'wishlist' => 'Wanted', 'ordered' => 'On order', 'sold' => 'Sold'];
?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1><?= e($heading) ?></h1>
  </div>
  <div class="pagehead__actions">
    <div style="display:flex;gap:.4rem;align-items:center">
      <a class="btn btn--sm <?= $view === 'table' ? '' : 'btn--accent' ?>" href="<?= e($viewUrl('cards')) ?>" aria-pressed="<?= $view === 'table' ? 'false' : 'true' ?>">Cards</a>
      <a class="btn btn--sm <?= $view === 'table' ? 'btn--accent' : '' ?>" href="<?= e($viewUrl('table')) ?>" aria-pressed="<?= $view === 'table' ? 'true' : 'false' ?>">Table</a>
    </div>
    <?php
    // The two real kinds each domain actually has, offered directly
    // rather than one generic button that leaves picking the category
    // to a long dropdown afterward - "Add a game" already says what
    // the entry is before a single field is filled in.
    $addLinks = [
        'software' => ['game' => 'Add a game', 'application' => 'Add an application'],
        'hardware' => ['machine' => 'Add a machine', 'peripheral' => 'Add a peripheral'],
        'video'    => ['movie' => 'Add a movie', 'tv_show' => 'Add a TV show'],
        'audio'    => ['music' => 'Add a music record'],
    ][$domain ?? ''] ?? null;
    ?>
    <?php
    // Adding from the wishlist adds something wanted.
    //
    // Carried on the link rather than guessed at by the form, because the form
    // cannot see which list somebody was looking at - and an entry that lands on
    // the shelf, out of the list that was open, reads as a save that failed.
    $addQuery = ($active['status'] ?? '') === 'wishlist' ? ['status' => 'wishlist'] : [];
    ?>
    <?php
    // Only where the section knows what is being added.
    //
    // Collection is every kind at once, so its button could only say "New
    // entry" - and the form behind it then has to ask what kind of thing this
    // is before it can show the right fields. The sections each offer their own
    // "Add a game", "Add a machine", which arrive knowing the answer.
    ?>
    <?php if ($addLinks !== null): ?>
      <?php foreach ($addLinks as $role => $label): ?>
        <a class="btn btn--accent btn--sm" href="<?= e(url('/items/new', ['role' => $role] + $addQuery)) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<form class="filters" method="get" action="<?= e(url('/items')) ?>" data-autofilter>
  <?php if ($domain !== null): ?><input type="hidden" name="domain" value="<?= e($domain) ?>"><?php endif; ?>
  <div class="filters__grid filters__grid--row">
    <div class="field">
      <label for="f-q">Search</label>
      <input id="f-q" type="search" name="q" value="<?= e($active['q'] ?? '') ?>" placeholder="<?= e($searchPlaceholder) ?>">
    </div>

    <div class="field">
      <label for="f-platform">Platform</label>
      <select id="f-platform" name="platform">
        <option value="">Every platform</option>
        <?php foreach ($platforms as $p): ?>
          <option value="<?= e($p['slug']) ?>" <?= ($active['platform'] ?? '') === $p['slug'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if ($showKindFilter): ?>
    <div class="field">
      <label for="f-kind"><?= e($kindLabel) ?></label>
      <select id="f-kind" name="kind">
        <option value="">Both</option>
        <?php foreach ($kindOptions as $val => $label): ?>
          <option value="<?= e($val) ?>" <?= ($active['kind'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>

    <?php if ($useGenres): ?>
    <div class="field">
      <label for="f-genre">Genre</label>
      <select id="f-genre" name="genre">
        <option value="">Every genre</option>
        <?php foreach ($genres as $g): ?>
          <option value="<?= e($g['value']) ?>" <?= ($active['genre'] ?? '') === $g['value'] ? 'selected' : '' ?>>
            <?= e($g['label']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php else: ?>
    <div class="field">
      <label for="f-category">Category</label>
      <select id="f-category" name="category">
        <option value="">Every category</option>
        <?php foreach ($categories as $c): ?>
          <?php
          // The whole path, platform first - "Amiga › Hardware › Peripherals ›
          // Input" - rather than the leaf name behind a row of dashes.
          //
          // The dashes only ever said how deep a node was, which is not the
          // question anybody has here: the tree is copied once per platform, so
          // "Peripherals" appears sixty-odd times and the indent tells you
          // nothing about which machine you are looking at. The engine already
          // computes this breadcrumb - the root of each tree is the platform
          // itself, so the platform name comes along with it for free.
          $label = trim((string) ($c['path'] ?? ''));
          if ($label === '') {
              $label = (string) $c['name'];
          }
          ?>
          <option value="<?= e($c['slug']) ?>" <?= ($active['category'] ?? '') === $c['slug'] ? 'selected' : '' ?>>
            <?= e($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>

    <div class="field">
      <label for="f-rating">Minimum rating</label>
      <select id="f-rating" name="min_rating">
        <option value="">Any</option>
        <?php for ($i = 1; $i <= 10; $i++): ?>
          <option value="<?= $i ?>" <?= (int) ($active['min_rating'] ?? 0) === $i ? 'selected' : '' ?>><?= $i ?>+</option>
        <?php endfor; ?>
      </select>
    </div>

    <div class="field">
      <label for="f-condition">Condition</label>
      <select id="f-condition" name="condition">
        <option value="">Any condition</option>
        <?php foreach ($conditionOptions as $val => $label): ?>
          <option value="<?= e($val) ?>" <?= ($active['condition'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="f-photos">Photos</label>
      <select id="f-photos" name="photos">
        <option value="">Any</option>
        <option value="some" <?= ($active['photos'] ?? '') === 'some' ? 'selected' : '' ?>>Has photos</option>
        <option value="none" <?= ($active['photos'] ?? '') === 'none' ? 'selected' : '' ?>>Missing photos</option>
      </select>
    </div>

    <div class="field">
      <label for="f-status">Status</label>
      <select id="f-status" name="status">
        <?php
        // The default: owned and on order, not wanted and not sold - which is
        // the engine's own answer when nothing asks.
        //
        // It said so in brackets for a build, which was three words explaining a
        // list the other four options spell out anyway: somebody looking for a
        // sold entry has "Sold" directly below this. A parenthesis in a select
        // is read once and then read past forever.
        ?>
        <option value="">On the shelf</option>
        <option value="all" <?= ($active['status'] ?? '') === 'all' ? 'selected' : '' ?>>Everything</option>
        <?php foreach ($statusOptions as $val => $label): ?>
          <option value="<?= e($val) ?>" <?= ($active['status'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php
    // No Wanted button.
    //
    // It was a second way to reach the same filter: the Status dropdown two
    // fields up already offers Wanted, and a control that duplicates the one
    // beside it makes somebody wonder which of the two is the real one.
    //
    // The dropdown keeps the behaviour the button was built for - it narrows
    // whatever section is on screen rather than replacing it, and submitting
    // the form drops the page number the same way.
    ?>

    <?php if (($active['tag'] ?? '') !== ''): ?>
      <input type="hidden" name="tag" value="<?= e($active['tag']) ?>">
    <?php endif; ?>

    <?php // Sorting moved to clicking a column header, the same real
          // way the old table did it - carried here as a hidden field
          // so changing a filter doesn't reset whatever order a header
          // click already set. ?>
    <input type="hidden" name="sort" value="<?= e($sort) ?>">
  </div>

  <div class="filters__foot">
    <span class="resultcount"><?= (int) $total ?> <?= $total === 1 ? 'entry' : 'entries' ?></span>
    <span style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
      <?php
      // Kept in the markup and hidden by the script that replaces it.
      //
      // Changing a dropdown submits the form, so this button has nothing left to
      // do - but only once the script has run. Removing it outright would leave
      // an instance with JavaScript off, or one where app.js failed to load, with
      // a filter bar whose dropdowns do nothing at all and no way to apply them.
      // The search box would still work, because a text input submits its form on
      // Enter without any help.
      ?>
      <button class="btn btn--accent btn--sm" type="submit" data-autofilter-submit>Filter</button>
      <a class="btn btn--sm" href="<?= e(url('/items', array_filter(['domain' => $domain]))) ?>">Clear filters</a>
    </span>
  </div>
</form>

<?php if (!$rows): ?>
  <?php
  // An empty wishlist is good news; an empty shelf is a gap. Told apart, because
  // "No matches" over a wishlist somebody has just emptied by buying everything
  // reads as a failure.
  //
  // Only when nothing else is narrowing the list: a wishlist filtered to one
  // platform and finding nothing is a search that missed, not an empty wishlist.
  $onlyWishlist = ($active['status'] ?? '') === 'wishlist'
      && array_diff(array_keys($active), ['status', 'sort']) === [];
  ?>
  <div class="empty">
    <?php if ($onlyWishlist): ?>
      <h2>Nothing wanted</h2>
      <p>Nothing here is marked as wanted. Set an entry's status to <em>Wanted</em> to keep track of something you are looking for — it stays out of the collection until you have it.</p>
    <?php else: ?>
      <h2>No matches</h2>
      <p>Nothing fits those filters. Widen the search, add the entry if it's genuinely missing, or ask the library's owner to add starter structure and examples from its own edit page.</p>
    <?php endif; ?>
  </div>
<?php elseif ($view === 'cards'): ?>

<div class="grid">
  <?php foreach ($rows as $it) partial('item_card', ['it' => $it]); ?>
</div>

<?php else: ?>

<section class="panel">
  <table class="table">
    <thead>
      <tr>
        <th></th>
        <?php partial('sort_header', ['label' => 'Title', 'key' => 'title', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php if ($showKindColumn): ?>
          <?php partial('sort_header', ['label' => 'Kind', 'key' => 'kind', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php endif; ?>
        <?php partial('sort_header', ['label' => 'Platform', 'key' => 'platform', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php partial('sort_header', ['label' => $developerLabel, 'key' => 'company', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php if ($showPublisherColumn): ?>
        <?php partial('sort_header', ['label' => $publisherLabel, 'key' => 'publisher', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php endif; ?>
        <?php partial('sort_header', ['label' => 'Year', 'key' => 'year', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php if ($showMediaColumn): ?>
          <?php partial('sort_header', ['label' => 'Media', 'key' => 'media', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <?php endif; ?>
        <?php partial('sort_header', ['label' => 'Condition', 'key' => 'condition', 'sort' => $sort, 'active' => $active, 'domain' => $domain, 'view' => $view]); ?>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td style="width:3rem">
          <?php if (!empty($r['cover']['thumb'])): ?>
            <img src="<?= e($r['cover']['thumb']) ?>" alt="" style="width:2.4rem;height:2.4rem;object-fit:cover;border-radius:4px">
          <?php endif; ?>
        </td>
        <td>
          <a href="<?= e(url('/items/' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a>
          <?php if (!empty($r['subtitle'])): ?><span class="hint"> — <?= e($r['subtitle']) ?></span><?php endif; ?>
        </td>
        <?php if ($showKindColumn): ?>
          <td><?= e($r['kind_label'] ?? '—') ?></td>
        <?php endif; ?>
        <td><?= e($r['platform']['name'] ?? '—') ?></td>
        <td><?= e($r['developer']['name'] ?? '—') ?></td>
        <?php if ($showPublisherColumn): ?>
          <td><?= e($r['publisher']['name'] ?? '—') ?></td>
        <?php endif; ?>
        <td class="mono"><?= $r['release_year'] ? (int) $r['release_year'] : '—' ?></td>
        <?php if ($showMediaColumn): ?>
          <td><?= e($r['media_type'] ?? '—') ?></td>
        <?php endif; ?>
        <td class="mono"><?= e($r['condition_label'] ?? '—') ?></td>
        <td style="width:1%">
          <?php
          // Offered only where the engine says this account may write.
          //
          // A viewer on a shared shelf saw Edit on every row and met a refusal on
          // the far side of each - which reads as a broken button rather than as
          // a shelf that is not theirs to change. `can_edit` comes on the row
          // itself and is decided per library, so a person with two shelves sees
          // it on one and not the other.
          ?>
          <?php if (!empty($r['can_edit'])): ?>
            <a class="btn btn--sm" href="<?= e(url('/items/' . (int) $r['id'] . '/edit')) ?>">Edit</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php if ($pages > 1): ?>
<div class="formactions" style="margin-top:1rem">
  <?php if ($page > 1): ?>
    <a class="btn" href="<?= e($pageUrl($page - 1)) ?>">&larr; Previous</a>
  <?php endif; ?>
  <span class="hint">Page <?= (int) $page ?> of <?= (int) $pages ?></span>
  <?php if ($page < $pages): ?>
    <a class="btn" href="<?= e($pageUrl($page + 1)) ?>">Next &rarr;</a>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>
