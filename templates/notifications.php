<?php /** @var array $items @var int $unread @var bool $unreadOnly */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow"><?= (int) $unread ?> unread</span>
    <h1>Notifications</h1>
  </div>
  <?php if ($unread > 0): ?>
  <div class="pagehead__actions">
    <form method="post" action="<?= e(url('/notifications/read')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="all" value="1">
      <?php if ($unreadOnly): ?><input type="hidden" name="unread" value="1"><?php endif; ?>
      <button class="btn" type="submit">Mark all read</button>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php // The same tab strip every other page with sections uses. ?>
<nav class="tabs" aria-label="Which notifications">
  <a href="<?= e(url('/notifications')) ?>"
     class="tabs__tab <?= !$unreadOnly ? 'is-current' : '' ?>">All</a>
  <a href="<?= e(url('/notifications', ['unread' => 1])) ?>"
     class="tabs__tab <?= $unreadOnly ? 'is-current' : '' ?>">
    Unread only<?php if ($unread > 0): ?> <span class="hint">· <?= (int) $unread ?></span><?php endif; ?>
  </a>
</nav>

<?php if (!$items): ?>
  <div class="empty">
    <h2>Nothing here</h2>
    <p><?= $unreadOnly ? "No unread notifications." : "Nothing has notified you yet." ?></p>
  </div>
<?php else: ?>
<section class="panel">
  <?php foreach ($items as $n): ?>
    <div style="padding:.7rem 0;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;gap:1rem">
      <div>
        <?php if (!empty($n['link_path'])): ?>
          <a href="<?= e(url($n['link_path'])) ?>" style="font-weight:<?= $n['read'] ? 'normal' : '600' ?>"><?= e($n['subject']) ?></a>
        <?php else: ?>
          <span style="font-weight:<?= $n['read'] ? 'normal' : '600' ?>"><?= e($n['subject']) ?></span>
        <?php endif; ?>
        <?php if (!empty($n['body'])): ?>
          <p class="hint" style="margin:.2rem 0 0"><?= nl2br(e($n['body'])) ?></p>
        <?php endif; ?>
        <span class="hint"><?= e($n['created_at']) ?></span>
      </div>
      <?php if (!$n['read']): ?>
        <form method="post" action="<?= e(url('/notifications/read')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
          <?php if ($unreadOnly): ?><input type="hidden" name="unread" value="1"><?php endif; ?>
          <button class="btn btn--sm" type="submit">Mark read</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
