<div class="pagehead">
  <div>
    <a class="eyebrow" href="<?= e(url('/items')) ?>"><?= e($library['name']) ?></a>
    <h1>Maintenance reminders</h1>
  </div>
</div>

<?php partial('manage_nav', ['current' => 'maintenance_reminders']) ?>

<section class="panel">
  <?php if ($reminders === []): ?>
    <p>No hardware maintenance is scheduled in this library.</p>
  <?php else: ?>
    <?php $labels = ['overdue' => 'Overdue', 'due_today' => 'Due today', 'upcoming' => 'Upcoming']; ?>
    <table class="table">
      <thead><tr><th>Item</th><th>Due</th><th>Status</th><th>Repeat</th></tr></thead>
      <tbody>
        <?php foreach ($reminders as $reminder): ?>
          <tr>
            <td><a href="<?= e(url('/items/' . (int) $reminder['id']) . '#maintenance') ?>"><?= e($reminder['title']) ?></a></td>
            <td><time datetime="<?= e($reminder['due_on']) ?>"><?= e($reminder['due_on']) ?></time></td>
            <td><?= e($labels[$reminder['state']]) ?></td>
            <td><?= isset($reminder['repeat_months']) ? (int) $reminder['repeat_months'] . ' months' : 'Once' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
