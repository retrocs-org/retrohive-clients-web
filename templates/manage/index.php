<?php
/**
 * Unlike the real app, none of this client's screens require curator
 * status just to view - each one enforces the real, write-only
 * restriction itself, deeper down. See manage_index()'s own comment.
 */
?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Structure</span>
    <h1>Manage</h1>
  </div>
</div>

<?php partial('manage_nav', ['current' => '']) ?>
