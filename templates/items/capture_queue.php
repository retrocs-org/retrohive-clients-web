<div class="pagehead">
  <div><span class="eyebrow"><?= e($library['name']) ?></span><h1>Capture queue</h1></div>
  <a class="btn" href="<?= e(url('/items/quick-add', ['library' => $library['slug']])) ?>">Open quick add</a>
</div>
<section class="panel">
  <p>Each photo becomes a separate private draft. Open any draft below to fill in its details.</p>
  <form method="post" class="form" enctype="multipart/form-data"
    action="<?= e(url('/items/quick-add', ['library' => $library['slug'], 'capture' => '1'])) ?>" data-capture-queue
    data-capture-endpoint="<?= e(url('/items/quick-add/capture', ['library' => $library['slug']])) ?>"
    data-capture-user="<?= (int) current_user()['id'] ?>" data-capture-library="<?= (int) $library['id'] ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="capture">
    <div class="field">
      <label for="queue-photo">Take or choose a photo</label>
      <input id="queue-photo" name="photo" type="file" accept="image/*" capture="environment" required>
    </div>
    <div class="formactions"><button type="submit" class="btn btn--accent">Save photo and continue</button></div>
    <p role="status" data-capture-status hidden></p>
  </form>
</section>
<section class="panel" data-local-captures hidden>
  <h2 class="panel__title">Photos on this device</h2>
  <ul class="draft-list"></ul>
</section>
<?php partial('quick_drafts', ['drafts' => $drafts, 'library' => $library]); ?>
