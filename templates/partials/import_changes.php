<?php if ($changes === []): ?>
  <p class="hint">No differences in the previewed fields.</p>
<?php else: ?>
  <ul>
    <?php foreach ($changes as $field => $change): ?>
      <li><?= e(ucfirst(str_replace('_', ' ', $field))) ?> ·
        <del><?= e($change['before'] ?? 'Empty') ?></del> → <ins><?= e($change['after'] ?? 'Empty') ?></ins>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
