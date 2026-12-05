<div class="pagehead"><h1><?= e($pageTitle) ?></h1></div>
<section class="panel">
  <h2 class="panel__title"><?= count($plan['rows']) ?> selected</h2>
  <ul>
    <?php foreach ($plan['rows'] as $id => $title): ?>
      <li><a href="<?= e(url('/items/' . $id)) ?>"><?= e($title) ?></a>
        <?php if (isset($results[$id])): ?> · <?= e($results[$id]) ?><?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if (!isset($results)): ?>
    <form class="form" method="post" action="<?= e(url('/items/bulk/apply')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($plan['token']) ?>">
      <?php partial('bulk_fields', ['locations' => $plan['locations']]); ?>
      <div class="formactions"><button type="submit" class="btn btn--accent">Apply to selected entries</button></div>
    </form>
  <?php endif; ?>
  <p><a href="<?= e(url('/items', $plan['back'])) ?>">Back to collection</a></p>
</section>
