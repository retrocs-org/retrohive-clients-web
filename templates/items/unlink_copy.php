<div class="pagehead"><h1>Unlink copy</h1></div>
<section class="panel">
  <p>Remove the link between <strong><?= e($item['title']) ?></strong> and
    <strong><?= e($item['title_ref']['name']) ?></strong>? The copy keeps its condition, location, photos, and other details.</p>
  <form method="post" class="formactions" action="<?= e(url('/items/' . $item['id'] . '/copy-unlink')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="title_id" value="<?= (int) $item['title_ref']['id'] ?>">
    <button class="btn btn--accent" type="submit">Unlink this copy</button>
    <a class="btn" href="<?= e(url('/items/' . $item['id'])) ?>">Cancel</a>
  </form>
</section>
