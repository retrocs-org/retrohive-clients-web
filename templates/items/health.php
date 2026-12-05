<div class="pagehead">
  <div><span class="eyebrow"><?= e($library['name']) ?></span><h1>Library health</h1></div>
  <a class="btn" href="<?= e(url('/items', ['library' => $library['slug']])) ?>">Open collection</a>
</div>
<?php if ((int) $counts['total'] === 0): ?>
  <p>No owned or ordered entries yet. Cleanup counts will appear as you add entries to this library.</p>
<?php else: ?>
  <p><?= (int) $counts['total'] ?> owned or ordered entries in this library. An entry can appear in more than one view.</p>
<?php endif; ?>
<?php $baseline = $history[0] ?? null; ?>
<?php if ($baseline === null && (int) $counts['total'] > 0): ?>
  <p class="hint">Changes appear after the first daily snapshot. Counts cover the last 30 days.</p>
<?php elseif ($baseline !== null): ?>
  <p class="hint">Compared with the snapshot from <time datetime="<?= e($baseline['date']) ?>"><?= e($baseline['date']) ?></time>.</p>
<?php endif; ?>
<div class="grid library-health-grid">
  <?php foreach (COLLECTION_CLEANUP_VIEWS as $key => [$label, $filters]): ?>
    <section class="panel">
      <h2 class="panel__title"><?= e($label) ?></h2>
      <a class="btn btn--sm" href="<?= e(url('/items', $filters + ['library' => $library['slug']])) ?>">
        <?= (int) $counts[$key] ?> <?= $counts[$key] === 1 ? 'entry' : 'entries' ?>
        <span class="sr-only">in <?= e($label) ?></span>
      </a>
      <?php if (isset($baseline['counts'][$key])): ?>
        <?php $delta = $counts[$key] - $baseline['counts'][$key]; ?>
        <p class="hint"><?= $delta === 0 ? 'No change' : e(sprintf('%+d since snapshot', $delta)) ?></p>
      <?php endif; ?>
      <?php if ($counts[$key] > 0): ?>
        <a class="btn btn--sm" href="<?= e(url('/items/health/next', ['library' => $library['slug'], 'view' => $key])) ?>">
          Start review <span class="sr-only">of <?= e($label) ?></span>
        </a>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>


<?php if ($history !== []): ?>
  <details class="panel">
    <summary>Daily cleanup counts</summary>
    <div class="copy-comparison">
      <table class="table">
        <thead><tr><th scope="col">Date</th>
          <?php foreach (COLLECTION_CLEANUP_VIEWS as [$label]): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
          <?php foreach (array_reverse($history) as $snapshot): ?>
            <tr><th scope="row"><?= e($snapshot['date']) ?></th>
              <?php foreach (array_keys(COLLECTION_CLEANUP_VIEWS) as $key): ?>
                <td><?= isset($snapshot['counts'][$key]) ? (int) $snapshot['counts'][$key] : '—' ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </details>
<?php endif; ?>
