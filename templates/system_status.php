<?php /** @var array|null $data */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Administration</span>
    <h1>Instance statistics</h1>
  </div>
  <?php if ($data !== null): ?>
    <span class="hint">RetroHive <?= e($data['app_version'] ?? '') ?> · <?= e($data['server_time'] ?? '') ?></span>
  <?php endif; ?>
</div>

<?php if ($data === null): ?>
  <div class="empty"><h2>Could not load</h2></div>
<?php else: ?>
  <?php
  $php = $data['php'] ?? [];
  $sys = $data['system'] ?? [];
  $db  = $data['database'] ?? [];
  $req = $data['request'] ?? [];
  $diskPct = $sys['disk_used_pct'] ?? null;
  ?>

<section class="panel">
  <h2 class="panel__title">Backups and restore verification</h2>
  <?php if (!isset($data['backup'])): ?>
    <p>Backup status reporting is not configured.</p>
  <?php else:
    $backup = $data['backup']['latest_backup'] ?? null;
    $verification = $data['backup']['latest_verification'] ?? null;
  ?>
    <p><strong>Latest recorded backup</strong><br>
      <?php if ($backup === null): ?>
        No completed backup has been recorded.
      <?php else: ?>
        Archive <?= e($backup['archive']) ?> · <?= e($backup['completed_at']) ?>
      <?php endif; ?>
    </p>
    <p><strong>Latest recorded restore verification</strong><br>
      <?php if ($verification === null): ?>
        No restore verification has been recorded.
      <?php else: ?>
        <?= $verification['outcome'] === 'passed' ? 'Passed' : 'Failed' ?> ·
        Archive <?= e($verification['archive']) ?> · <?= e($verification['completed_at']) ?>
      <?php endif; ?>
    </p>
    <?php if ($backup !== null && ($verification === null || $verification['archive'] !== $backup['archive'])): ?>
      <p>The latest restore verification result does not cover this backup.</p>
    <?php endif; ?>
  <?php endif; ?>
</section>

<div class="stats">
  <div class="stat">
    <span class="stat__n"><?= e($php['version'] ?? '—') ?></span>
    <span class="stat__label">PHP version</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= isset($php['memory_used_mb']) ? number_format((float) $php['memory_used_mb'], 1) . ' MB' : '—' ?></span>
    <span class="stat__label">Memory in use</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= isset($php['memory_peak_mb']) ? number_format((float) $php['memory_peak_mb'], 1) . ' MB' : '—' ?></span>
    <span class="stat__label">Peak memory this request</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= !empty($php['opcache_enabled']) ? 'On' : 'Off' ?></span>
    <span class="stat__label">Opcache</span>
  </div>
  <?php if (!empty($sys['load_average'])): ?>
  <div class="stat">
    <span class="stat__n" style="font-size:1.3rem"><?= e($sys['load_average']['1min'] ?? '—') ?> / <?= e($sys['load_average']['5min'] ?? '—') ?> / <?= e($sys['load_average']['15min'] ?? '—') ?></span>
    <span class="stat__label">Load average (1 / 5 / 15 min)</span>
  </div>
  <?php endif; ?>
  <div class="stat">
    <span class="stat__n"<?= $diskPct !== null && $diskPct >= 90 ? ' style="color:var(--bad)"' : '' ?>>
      <?= $diskPct !== null ? number_format((float) $diskPct, 1) . '%' : '—' ?>
    </span>
    <span class="stat__label">Disk in use</span>
  </div>
  <div class="stat">
    <span class="stat__n" style="font-size:1.3rem"><?= isset($sys['disk_free_gb']) ? number_format((float) $sys['disk_free_gb'], 1) . ' GB' : '—' ?></span>
    <span class="stat__label">Disk free of <?= isset($sys['disk_total_gb']) ? number_format((float) $sys['disk_total_gb'], 1) . ' GB' : '—' ?></span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= isset($db['size_mb']) ? number_format((float) $db['size_mb'], 1) . ' MB' : '—' ?></span>
    <span class="stat__label">Database size · <?= (int) ($db['tables'] ?? 0) ?> tables</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= number_format((int) ($db['item_count'] ?? 0)) ?></span>
    <span class="stat__label">Catalogue rows, instance-wide</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= isset($req['sampled_at_ms']) ? number_format((float) $req['sampled_at_ms'], 1) . ' ms' : '—' ?></span>
    <span class="stat__label">This request, start to a real query</span>
  </div>
  <div class="stat">
    <span class="stat__n"><?= isset($req['query_ms']) ? number_format((float) $req['query_ms'], 2) . ' ms' : '—' ?></span>
    <span class="stat__label">That one query, on its own</span>
  </div>
</div>

<?php
$reqStats = $data['requests'] ?? [];
$timeline = $reqStats['timeline'] ?? [];
$maxReq   = max(1, (int) max(array_column($timeline, 'requests') ?: [1]));
$byStatus = $reqStats['by_status'] ?? [];
$bySource = $reqStats['by_source'] ?? [];
$topRoutes = $reqStats['top_routes'] ?? [];
?>

<section class="panel">
  <h2 class="panel__title">API requests, last <?= (int) ($reqStats['window_hours'] ?? 24) ?> hours</h2>
  <div class="stats" style="margin-bottom:1.2rem">
    <div class="stat">
      <span class="stat__n"><?= number_format((int) ($reqStats['total'] ?? 0)) ?></span>
      <span class="stat__label">Total requests</span>
    </div>
    <div class="stat">
      <span class="stat__n"><?= $reqStats['avg_ms'] !== null ? number_format((float) $reqStats['avg_ms'], 1) . ' ms' : '—' ?></span>
      <span class="stat__label">Average response time</span>
    </div>
    <div class="stat">
      <span class="stat__n"<?= (int) ($byStatus['4xx'] ?? 0) + (int) ($byStatus['5xx'] ?? 0) > 0 ? ' style="color:var(--bad)"' : '' ?>>
        <?= number_format((int) ($byStatus['4xx'] ?? 0) + (int) ($byStatus['5xx'] ?? 0)) ?>
      </span>
      <span class="stat__label">Errors (4xx + 5xx)</span>
    </div>
  </div>

  <?php if ($timeline): ?>
  <p class="hint" style="margin-bottom:.4rem">Requests per hour, oldest to newest. Red marks any hour with an error in it.</p>
  <div style="display:flex;align-items:flex-end;gap:2px;height:80px;border-bottom:1px solid var(--line);padding-bottom:2px">
    <?php foreach ($timeline as $t): ?>
      <?php
      $h = max(2, (int) round(((int) $t['requests'] / $maxReq) * 76));
      $hasError = (int) $t['errors'] > 0;
      ?>
      <div title="<?= e(substr($t['hour'], 11, 5)) ?> — <?= (int) $t['requests'] ?> request<?= (int) $t['requests'] === 1 ? '' : 's' ?><?= $hasError ? ', ' . (int) $t['errors'] . ' error(s)' : '' ?>"
           style="flex:1;height:<?= $h ?>px;background:<?= $hasError ? 'var(--bad)' : 'var(--accent)' ?>;border-radius:2px 2px 0 0;min-width:3px"></div>
    <?php endforeach; ?>
  </div>
  <div style="display:flex;justify-content:space-between;margin-top:.2rem">
    <span class="hint" style="font-size:.7rem"><?= e(substr($timeline[0]['hour'] ?? '', 11, 5)) ?></span>
    <span class="hint" style="font-size:.7rem"><?= e(substr(end($timeline)['hour'] ?? '', 11, 5)) ?> (now)</span>
  </div>
  <?php else: ?>
    <p class="hint" style="margin:0">No requests recorded yet in this window.</p>
  <?php endif; ?>
</section>

<?php
$recent = $reqStats['recent'] ?? [];
$recentTimeline = $recent['timeline'] ?? [];
$recentSources = $recent['sources'] ?? [];
// A fixed palette rather than one generated per source, so "token" is
// always the same colour across a reload instead of shuffling with
// whatever order sources happened to come back in.
$sourceColors = ['web' => 'var(--accent)', 'ios' => '#89b4fa', 'android' => '#a6e3a1',
                 'macos' => '#f9e2af', 'token' => '#cba6f7', 'unknown' => 'var(--dim)'];
$maxRecent = max(1, (int) max(array_column($recentTimeline, 'requests') ?: [1]));
?>

<section class="panel" style="margin-top:1rem">
  <h2 class="panel__title">
    Recent activity, last <?= (int) (($recent['window_minutes'] ?? 180) / 60) ?> hours
    (<?= (int) ($recent['bucket_minutes'] ?? 5) ?>-minute buckets)
  </h2>
  <?php $recentTotal = array_sum(array_column($recentTimeline, 'requests')); ?>
  <?php if ($recentTotal === 0): ?>
    <p class="hint" style="margin:0">Nothing in this window yet - check back in a few minutes.</p>
  <?php else: ?>
    <?php if ($recentSources): ?>
    <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-bottom:.6rem;font-size:.8rem">
      <?php foreach ($recentSources as $s): ?>
        <span style="display:inline-flex;align-items:center;gap:.35rem">
          <span style="width:.6rem;height:.6rem;border-radius:2px;display:inline-block;background:<?= e($sourceColors[$s] ?? 'var(--dim)') ?>"></span>
          <?= e(ucfirst($s)) ?>
        </span>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div style="display:flex;align-items:flex-end;gap:2px;height:80px;border-bottom:1px solid var(--line);padding-bottom:2px">
      <?php foreach ($recentTimeline as $b): ?>
        <?php
        $barH = max(2, (int) round(((int) $b['requests'] / $maxRecent) * 76));
        $hasError = (int) $b['errors'] > 0;
        $tip = substr($b['bucket'], 11, 5) . ' — ' . (int) $b['requests'] . ' request' . ((int) $b['requests'] === 1 ? '' : 's');
        if ($hasError) { $tip .= ', ' . (int) $b['errors'] . ' error(s)'; }
        ?>
        <?php if ((int) $b['requests'] === 0): ?>
          <div title="<?= e($tip) ?>" style="flex:1;height:2px;background:var(--line);min-width:2px"></div>
        <?php elseif ($hasError): ?>
          <div title="<?= e($tip) ?>" style="flex:1;height:<?= $barH ?>px;background:var(--bad);border-radius:2px 2px 0 0;min-width:2px"></div>
        <?php else: ?>
          <div title="<?= e($tip) ?>" style="flex:1;height:<?= $barH ?>px;min-width:2px;border-radius:2px 2px 0 0;display:flex;flex-direction:column-reverse;overflow:hidden">
            <?php foreach ($b['by_source'] as $src => $n): ?>
              <?php $segH = max(1, (int) round(($n / max(1, (int) $b['requests'])) * $barH)); ?>
              <div style="height:<?= $segH ?>px;background:<?= e($sourceColors[$src] ?? 'var(--dim)') ?>"></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;justify-content:space-between;margin-top:.2rem">
      <span class="hint" style="font-size:.7rem"><?= e(substr($recentTimeline[0]['bucket'] ?? '', 11, 5)) ?></span>
      <span class="hint" style="font-size:.7rem"><?= e(substr(end($recentTimeline)['bucket'] ?? '', 11, 5)) ?> (now)</span>
    </div>
  <?php endif; ?>
  <p class="hint" style="margin:.6rem 0 0">
    Each bar is stacked by where the calls came from - a token's own declared platform, or the
    web session this page itself is one of. Kept for only a few hours, on purpose: this chart
    exists to show what's happening right now, not to be a second copy of the 24-hour one above.
  </p>
</section>

<div class="cols cols--2" style="margin-top:1rem">
  <section class="panel">
    <h2 class="panel__title">By status</h2>
    <?php $statusMax = max(1, array_sum($byStatus)); ?>
    <?php foreach (['2xx' => 'Success', '3xx' => 'Redirect', '4xx' => 'Client error', '5xx' => 'Server error'] as $cls => $label): ?>
      <?php $n = (int) ($byStatus[$cls] ?? 0); ?>
      <?php if ($n === 0) { continue; } ?>
      <div style="margin-bottom:.5rem">
        <div style="display:flex;justify-content:space-between;font-size:.85rem;margin-bottom:.15rem">
          <span><?= e($label) ?> (<?= e($cls) ?>)</span><span class="mono"><?= number_format($n) ?></span>
        </div>
        <div style="background:var(--line);border-radius:3px;height:6px;overflow:hidden">
          <div style="width:<?= round(($n / $statusMax) * 100) ?>%;height:100%;background:<?= in_array($cls, ['4xx', '5xx'], true) ? 'var(--bad)' : 'var(--accent)' ?>"></div>
        </div>
      </div>
    <?php endforeach; ?>

    <h2 class="panel__title" style="margin-top:1.2rem">By source</h2>
    <?php $sourceMax = max(1, ...array_column($bySource, 'count') ?: [1]); ?>
    <?php foreach ($bySource as $s): ?>
      <div style="margin-bottom:.5rem">
        <div style="display:flex;justify-content:space-between;font-size:.85rem;margin-bottom:.15rem">
          <span><?= e(ucfirst($s['source'])) ?></span><span class="mono"><?= number_format($s['count']) ?></span>
        </div>
        <div style="background:var(--line);border-radius:3px;height:6px;overflow:hidden">
          <div style="width:<?= round(($s['count'] / $sourceMax) * 100) ?>%;height:100%;background:var(--accent)"></div>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="panel">
    <h2 class="panel__title">Top endpoints</h2>
    <?php if (!$topRoutes): ?>
      <p class="hint" style="margin:0">Nothing recorded yet.</p>
    <?php else: ?>
    <table class="table">
      <thead><tr><th>Endpoint</th><th style="text-align:right">Calls</th><th style="text-align:right">Avg</th><th style="text-align:right">Max</th></tr></thead>
      <tbody>
        <?php foreach ($topRoutes as $r): ?>
          <tr>
            <td class="mono" style="font-size:.8rem"><?= e($r['method']) ?> <?= e($r['route']) ?></td>
            <td style="text-align:right"><?= number_format($r['count']) ?></td>
            <td style="text-align:right" class="hint"><?= number_format($r['avg_ms'], 1) ?> ms</td>
            <td style="text-align:right" class="hint"><?= number_format($r['max_ms']) ?> ms</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>
</div>

<?php $slowRoutes = $reqStats['slow_routes'] ?? []; ?>
<?php if ($slowRoutes): ?>
<section class="panel" style="margin-top:1rem">
  <h2 class="panel__title">Slowest endpoints</h2>
  <p class="hint" style="margin-top:0">
    A different question than "Top endpoints" above: not what gets called most, but what's slow
    when it runs at all. Routes with fewer than 5 calls in the window are left out, so one single
    slow outlier can't crowd out an endpoint that's consistently slow.
  </p>
  <table class="table">
    <thead><tr><th>Endpoint</th><th style="text-align:right">Calls</th><th style="text-align:right">Avg</th><th style="text-align:right">Max</th></tr></thead>
    <tbody>
      <?php foreach ($slowRoutes as $r): ?>
        <tr>
          <td class="mono" style="font-size:.8rem"><?= e($r['method']) ?> <?= e($r['route']) ?></td>
          <td style="text-align:right"><?= number_format($r['count']) ?></td>
          <td style="text-align:right<?= $r['avg_ms'] > 500 ? ';color:var(--bad)' : '' ?>"><?= number_format($r['avg_ms'], 1) ?> ms</td>
          <td style="text-align:right" class="hint"><?= number_format($r['max_ms']) ?> ms</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<section class="panel" style="margin-top:1rem">
  <p class="hint" style="margin:0">
    Requests are counted per hour rather than logged one row per call, so this never grows
    unbounded - a route matched by an unmatched or unauthenticated address (a genuine 404, or a
    typo'd path) isn't counted here, only real, routed endpoint calls are. The timing figures
    above the chart are a single live sample from loading this page; the chart and the numbers
    beside it are the real, accumulated picture.
  </p>
</section>

<?php $tableCounts = $db['table_counts'] ?? []; ?>
<?php if ($tableCounts): ?>
<section class="panel" style="margin-top:1rem">
  <h2 class="panel__title">Database, by table</h2>
  <p class="hint" style="margin-top:0">
    A handful of the tables that actually grow with use, not all <?= (int) ($db['tables'] ?? 0) ?>
    of them - the rest stay close to whatever size the starter structure left them.
  </p>
  <div class="stats">
    <?php foreach ([
        'items' => 'Catalogue entries', 'users' => 'Accounts', 'libraries' => 'Libraries',
        'item_images' => 'Photos', 'titles' => 'Titles', 'hardware_models' => 'Hardware models',
        'software_models' => 'Packaging models', 'companies' => 'Companies',
        'api_tokens' => 'API tokens', 'logs' => 'Log entries',
    ] as $key => $label): ?>
      <?php if (!isset($tableCounts[$key])) { continue; } ?>
      <div class="stat">
        <span class="stat__n"><?= number_format((int) $tableCounts[$key]) ?></span>
        <span class="stat__label"><?= e($label) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php $topClients = $data['top_clients'] ?? []; ?>
<?php if ($topClients): ?>
<section class="panel" style="margin-top:1rem">
  <h2 class="panel__title">Most recently active clients</h2>
  <p class="hint" style="margin-top:0">
    Up to ten real devices, most recently seen first - a token's own name, the account it
    belongs to, and the address it was last used from. "Most active" means most recently seen,
    not a call count: a device is only ever stamped with its latest use, not a running total.
    Revoked tokens are left out entirely, since a device already cut off has nothing to say
    about who is using this instance now.
  </p>
  <table class="table">
    <thead>
      <tr>
        <th>Device</th><th>Display name</th><th>Username</th><th>Platform</th><th>Scope</th>
        <th>IP address</th><th style="text-align:right">Last used</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($topClients as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['display_name'] ?: '—') ?></td>
          <td class="mono" style="font-size:.85rem"><?= e($c['username']) ?></td>
          <td class="hint"><?= e($c['platform'] ? ucfirst($c['platform']) : '—') ?></td>
          <td class="hint"><?= e(ucfirst($c['scope'])) ?></td>
          <td class="mono" style="font-size:.85rem"><?= e($c['last_used_ip'] ?: '—') ?></td>
          <td style="text-align:right" class="hint"><?= e($c['last_used_at'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
<?php endif; ?>
