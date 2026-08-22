<?php /** @var array $rows @var array $channels @var array $events @var string $channel
       @var array $query @var int $page @var int $per @var int $prunable @var int $retentionDays */
$prunable      = $prunable ?? 0;
$retentionDays = $retentionDays ?? 0;
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Instance Logs</h1>
  </div>
  <?php if ($prunable > 0): ?>
  <div class="pagehead__actions">
    <?php
    // The button says what it will do.
    //
    // "Prune" on its own is a button whose effect nobody can see until it has
    // happened, on a screen where the thing being removed is the record of what
    // happened. The count and the rule come down with the log itself, so saying
    // both costs nothing.
    //
    // Only shown when there is something to remove: an instance keeping
    // everything, or one whose log is all recent, has no use for it.
    ?>
    <form method="post" action="<?= e(url('/admin/logs/prune')) ?>">
      <?= csrf_field() ?>
      <?php foreach (['channel', 'event', 'actor', 'since', 'q', 'severity'] as $k): ?>
        <?php if (trim((string) ($query[$k] ?? '')) !== ''): ?>
          <input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $query[$k]) ?>">
        <?php endif; ?>
      <?php endforeach; ?>
      <button class="btn" type="submit"
              data-confirm="Remove <?= (int) $prunable ?> log <?= $prunable === 1 ? 'entry' : 'entries' ?> older than <?= (int) $retentionDays ?> days? This cannot be undone.">
        Remove <?= (int) $prunable ?> older than <?= (int) $retentionDays ?> days
      </button>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php
// The same tab strip every other page with sections uses.
//
// These were "chips" - a pill style this client also uses for a company's
// website link, for a library's `shared` badge and for a platform match on a
// metadata result. Three of those are labels and one was navigation, all
// wearing the same clothes, so the only thing that said "this is a menu" was
// that one of them happened to be filled in.
?>
<nav class="tabs" aria-label="Log channel">
  <a href="<?= e(url('/admin/logs', ['channel' => 'all'])) ?>"
     class="tabs__tab <?= $channel === 'all' ? 'is-current' : '' ?>">
    All <span class="hint">· <?= (int) ($channels['all'] ?? 0) ?></span>
  </a>
  <?php foreach ($channels as $ch => $n): ?>
    <?php if ($ch === 'all') { continue; } ?>
    <a href="<?= e(url('/admin/logs', ['channel' => $ch])) ?>"
       class="tabs__tab <?= $channel === $ch ? 'is-current' : '' ?>">
      <?= e(ucfirst($ch)) ?> <span class="hint">· <?= (int) $n ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<section class="panel">
  <form method="get" action="<?= e(url('/admin/logs')) ?>" class="form">
    <input type="hidden" name="channel" value="<?= e($channel) ?>">
    <div class="formgrid">
      <div class="field field--third">
        <label for="event">Event</label>
        <select id="event" name="event">
          <option value="">Any</option>
          <?php foreach ($events as $ev): ?>
            <option value="<?= e($ev) ?>" <?= ($query['event'] ?? '') === $ev ? 'selected' : '' ?>><?= e($ev) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field field--third">
        <label for="q">Search</label>
        <input id="q" name="q" value="<?= e($query['q'] ?? '') ?>">
      </div>
      <div class="field field--third">
        <label for="since">Since</label>
        <input id="since" name="since" type="date" value="<?= e($query['since'] ?? '') ?>">
      </div>
    </div>
    <div class="formactions">
      <button class="btn btn--accent" type="submit">Filter</button>
      <?php if (count($query) > 3): ?>
        <a class="btn" href="<?= e(url('/admin/logs', ['channel' => $channel])) ?>">Clear</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<?php if (!$rows): ?>
  <div class="empty"><h2>Nothing here</h2><p>No entries match.</p></div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead><tr><th>When</th><th>Channel</th><th>Event</th><th>Message</th><th>Who</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="hint" style="white-space:nowrap"><?= e($r['created_at']) ?></td>
          <td><span class="mono"><?= e($r['channel']) ?></span> <span class="hint"><?= e($r['severity_label']) ?></span></td>
          <td class="mono"><?= e($r['event']) ?></td>
          <td><?= e($r['message']) ?></td>
          <td class="hint"><?= e($r['actor']['name'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="formactions" style="margin-top:1rem">
    <?php if ($page > 1): ?>
      <a class="btn" href="<?= e(url('/admin/logs', array_merge($query, ['page' => $page - 1]))) ?>">Newer</a>
    <?php endif; ?>
    <?php if (count($rows) === $per): ?>
      <a class="btn" href="<?= e(url('/admin/logs', array_merge($query, ['page' => $page + 1]))) ?>">Older</a>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>
