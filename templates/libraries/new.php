<?php ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">A new shelf</span>
    <h1>Create a library</h1>
  </div>
</div>

<section class="panel">
  <form method="post" action="<?= e(url('/libraries')) ?>" class="form">
    <?= csrf_field() ?>

    <div class="field" style="margin-bottom:.7rem">
      <label for="name">Name</label>
      <input id="name" name="name" required maxlength="120" placeholder="My retro shelf">
    </div>

    <div class="field" style="margin-bottom:.7rem">
      <label for="kind">Who can reach it</label>
      <select id="kind" name="kind">
        <option value="private">Private</option>
        <option value="public">Public</option>
      </select>
      <span class="hint" style="display:block;margin-top:.4rem">
        <strong>Private</strong> - access has to be granted to each person by name.<br>
        <strong>Public</strong> - anybody signed in can find it and join it themselves, which
        grants read access and nothing more.<br>
        Either way, somebody invited directly can be given more, up to administrator.
      </span>
    </div>

    <div class="formgrid">
      <div class="field field--half">
        <label for="color">Colour</label>
        <input id="color" name="color" type="color" value="#cba6f7" style="height:2.4rem;padding:.2rem">
      </div>
    </div>

    <div class="field">
      <label for="description">Description</label>
      <textarea id="description" name="description" rows="2"></textarea>
    </div>

    <fieldset class="field" style="border:1px solid var(--line);border-radius:8px;padding:.8rem">
      <legend class="hint" style="padding:0 .4rem">What it starts out holding</legend>
      <label class="checkline" style="margin-bottom:.4rem">
        <input type="checkbox" name="with_structure" value="1" id="with_structure">
        Platforms, makers, and hardware models - the shared starter set
      </label>
      <label class="checkline">
        <input type="checkbox" name="with_examples" value="1" id="with_examples">
        A few example entries across hardware, software, video, and audio
      </label>
      <span class="hint" style="display:block;margin-top:.4rem">
        Leave both unticked for a completely empty shelf. Examples bring the starter set along
        automatically, even if left unticked here.
      </span>
    </fieldset>

    <div class="formactions">
      <button class="btn btn--accent" type="submit">Create</button>
    </div>
  </form>
</section>
