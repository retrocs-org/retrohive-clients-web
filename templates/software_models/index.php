<?php /** @var array $rows @var array $library */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= e($library['name']) ?></span>
    <h1>Packaging models</h1>
  </div>
  <?php if (can_own_working_library()): ?>
    <div class="pagehead__actions"><a class="btn btn--accent" href="<?= e(url('/software-models/new')) ?>">New model</a></div>
  <?php endif; ?>
</div>

<?php partial('manage_nav', ['current' => 'software_models']) ?>

<?php if (!$rows): ?>
  <div class="empty">
    <h2>No software models yet</h2>
    <?php if (!can_own_working_library()): ?>
      <p>Defining a boxed-release template needs owner access on this library.</p>
    <?php endif; ?>
  </div>
<?php else: ?>
<section class="panel">
  <table class="table">
    <thead>
      <tr>
        <th>Name</th>
        <th>Platform</th>
        <th>Category</th>
        <?php // What each model actually carries. A table of names alone made
              // an empty model and a fully described one look identical, which
              // is the wrong thing for a screen whose job is to show which of
              // them still need filling in. ?>
        <th style="width:16rem">What it defines</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(url('/software-models/' . (int) $r['id'] . '/edit')) ?>"><?= e($r['name']) ?></a></td>
        <td><?= e($r['platform']['name'] ?? '—') ?></td>
        <td><?= e($r['category']['name'] ?? '—') ?></td>
        <td>
          <?php
          $bits = [];
          if ((int) ($r['field_count'] ?? 0) > 0)   { $bits[] = (int) $r['field_count'] . ' field' . ((int) $r['field_count'] === 1 ? '' : 's'); }
          if ((int) ($r['content_count'] ?? 0) > 0) { $bits[] = (int) $r['content_count'] . ' in the box'; }
          if ((int) ($r['media_count'] ?? 0) > 0)   { $bits[] = (int) $r['media_count'] . ' medium' . ((int) $r['media_count'] === 1 ? '' : 's'); }
          ?>
          <?php if ($bits === []): ?>
            <span class="hint">Nothing yet</span>
          <?php else: ?>
            <span class="hint"><?= e(implode(' · ', $bits)) ?></span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>
