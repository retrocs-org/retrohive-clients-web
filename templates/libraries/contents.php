<?php
/**
 * What a library actually holds - the itemised answer to "what would I
 * be destroying", not just a bare count. Every entry, linked, and the
 * platforms, makers, models and places the library defined for itself.
 *
 * @var array $library @var array $summary @var array $entries @var int $page @var int $pages @var int $total
 * @var array $platforms @var array $companies @var array $locations @var array $hardware @var array $software @var array $members
 */
$lid = (int) $library['id'];

$list = function (string $title, array $rows) {
    ?>
    <section class="panel" style="margin:0 0 1rem">
      <h2 class="panel__title"><?= count($rows) ?> <?= e($title) ?></h2>
      <?php if ($rows === []): ?>
        <p class="hint" style="margin:0">None.</p>
      <?php else: ?>
        <ul style="margin:0;padding-left:1.1rem;font-size:.92rem;line-height:1.7">
          <?php foreach ($rows as $r): ?>
            <li>
              <?= e((string) $r['name']) ?>
              <?php
              // What each metadata source calls it, when this library has taken
              // or written a mapping.
              //
              // The sources page can only say what the shared template has - a
              // mapping belongs to a library, and whether this shelf can be
              // looked up is a fact about this shelf.
              ?>
              <?php if (!empty($r['metadata'])): ?>
                <span class="hint">
                  &mdash;
                  <?php foreach ($r['metadata'] as $ix => $m): ?><?= $ix ? ', ' : '' ?><?= e((string) $m['source']) ?>: <?= e((string) $m['remote']) ?><?php endforeach; ?>
                </span>
              <?php elseif (array_key_exists('metadata', $r)): ?>
                <span class="hint">&mdash; no metadata mapping</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
    <?php
};
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Library</span>
    <h1>What <?= e((string) $library['name']) ?> holds</h1>
  </div>
  <div>
    <a class="btn btn--sm" href="<?= e(url('/libraries/' . $lid . '/edit')) ?>">Library settings</a>
  </div>
</div>

<section class="panel">
  <h2 class="panel__title">
    <?= $total ?> entr<?= $total === 1 ? 'y' : 'ies' ?>
    <?php if ($pages > 1): ?>
      <span class="hint">page <?= $page ?> of <?= $pages ?></span>
    <?php endif; ?>
  </h2>

  <?php if ($entries === []): ?>
    <p class="hint" style="margin:0">
      Nothing is filed here. The library may still define platforms, makers and models
      of its own — those are listed below, and they go too if it is deleted.
    </p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Entry</th><th>Kind</th><th>Machine</th><th class="num">Images</th><th>Added</th></tr>
      </thead>
      <tbody>
        <?php foreach ($entries as $i): ?>
          <tr>
            <td><a href="<?= e(url('/items/' . (int) $i['id'])) ?>"><?= e((string) $i['title']) ?></a></td>
            <td><?= e((string) ($i['category_name'] ?? '—')) ?></td>
            <td><?= e((string) ($i['platform_name'] ?? '—')) ?></td>
            <td class="num"><?= (int) $i['images'] ?></td>
            <td class="hint"><?= e(substr((string) $i['created_at'], 0, 10)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($pages > 1): ?>
      <div style="display:flex;gap:.5rem;margin-top:.8rem">
        <?php if ($page > 1): ?>
          <a class="btn btn--sm" href="<?= e(url('/libraries/' . $lid . '/contents', ['page' => $page - 1])) ?>">Previous</a>
        <?php endif; ?>
        <?php if ($page < $pages): ?>
          <a class="btn btn--sm" href="<?= e(url('/libraries/' . $lid . '/contents', ['page' => $page + 1])) ?>">Next</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<div class="cols cols--2" style="margin-top:1rem">
  <div>
    <?php
    $list('platforms this library defined', $platforms);

    // Correcting one, for somebody who may.
    //
    // Every seeder says it fills gaps and never writes over a mapping somebody
    // corrected by hand - and until now there was no way to make one, so a
    // shipped mapping that was wrong for a shelf could only be lived with.
    ?>
    <?php if (!empty($sources) && $platforms): ?>
      <section class="panel" style="margin:0 0 1rem">
        <h2 class="panel__title">What a source calls a machine</h2>
        <form method="post" action="<?= e(url('/libraries/' . (int) $library['id'] . '/platform-mapping')) ?>"
              class="filters">
          <?= csrf_field() ?>
          <div class="field">
            <label for="pm-source">Source</label>
            <select id="pm-source" name="provider_id">
              <?php foreach ($sources as $src): ?>
                <option value="<?= (int) $src['id'] ?>"><?= e($src['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="pm-platform">Machine</label>
            <select id="pm-platform" name="platform_id">
              <?php foreach ($platforms as $p): ?>
                <option value="<?= (int) $p['id'] ?>"><?= e((string) $p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="pm-remote">Their name for it</label>
            <input id="pm-remote" name="remote_platform_id" type="text" placeholder="pc-games">
          </div>
          <button class="btn" type="submit">Save</button>
        </form>
        <p class="hint" style="margin:.4rem 0 0">
          Leave it empty to remove a mapping: the shipped one applies again,
          rather than the machine becoming unsearchable.
        </p>
      </section>
    <?php endif; ?>
    <?php
    $list('companies', $companies);
    $list('places', $locations);
    ?>
  </div>
  <div>
    <?php
    $list('hardware models', $hardware);
    $list('software models', $software);
    ?>
    <section class="panel" style="margin:0">
      <h2 class="panel__title"><?= count($members) ?> member<?= count($members) === 1 ? '' : 's' ?></h2>
      <?php if ($members === []): ?>
        <p class="hint" style="margin:0">Nobody but the owner.</p>
      <?php else: ?>
        <ul style="margin:0;padding-left:1.1rem;font-size:.92rem;line-height:1.7">
          <?php foreach ($members as $m): ?>
            <li>
              <?= e((string) ($m['display_name'] ?: $m['username'])) ?>
              <span class="hint"><?= e((string) $m['access']) ?><?=
                (string) $m['status'] === 'accepted' ? '' : ', ' . e((string) $m['status']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
