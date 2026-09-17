<?php /** @var string $current */ ?>

<div class="pagehead">
  <div>
    <span class="eyebrow">Your profile</span>
    <h1>Appearance</h1>
  </div>
</div>

<?php
/*
 * Which flavour this browser wears.
 *
 * Chosen by looking rather than by name: a swatch of the page, a card on it and
 * the accent are the three colours the difference is actually visible in, and a
 * list of words asks somebody to remember what Macchiato was like.
 *
 * Kept in a cookie, so it applies to the sign-in page too and belongs to this
 * browser rather than the account - the same person may want a different flavour
 * on the machine in the workshop.
 */
$flavours = [
    'mocha'     => ['family' => 'Catppuccin', 'label' => 'Mocha',     'note' => 'Darkest',
                    'base' => '#1e1e2e', 'surface' => '#262637', 'accent' => '#cba6f7', 'line' => '#3b3b52', 'text' => '#cdd6f4', 'dim' => '#a6adc8'],
    'macchiato' => ['family' => 'Catppuccin', 'label' => 'Macchiato', 'note' => 'Between the two',
                    'base' => '#24273a', 'surface' => '#363a4f', 'accent' => '#c6a0f6', 'line' => '#5b6078', 'text' => '#cad3f5', 'dim' => '#b8c0e0'],
    'frappe'    => ['family' => 'Catppuccin', 'label' => 'Frappé',    'note' => 'Softest dark',
                    'base' => '#303446', 'surface' => '#414559', 'accent' => '#ca9ee6', 'line' => '#626880', 'text' => '#c6d0f5', 'dim' => '#b5bfe2'],
    'latte'     => ['family' => 'Catppuccin', 'label' => 'Latte',     'note' => 'Light',
                    'base' => '#eff1f5', 'surface' => '#ffffff', 'accent' => '#8839ef', 'line' => '#bcc0cc', 'text' => '#4c4f69', 'dim' => '#5c5f77'],
    'nord'      => ['family' => 'Nord',       'label' => 'Nord',      'note' => 'Arctic, blue-grey',
                    'base' => '#2e3440', 'surface' => '#3b4252', 'accent' => '#88c0d0', 'line' => '#4c566a', 'text' => '#eceff4', 'dim' => '#d8dee9'],
    'gruvbox'   => ['family' => 'Gruvbox',    'label' => 'Gruvbox',   'note' => 'Warm, retro',
                    'base' => '#282828', 'surface' => '#3c3836', 'accent' => '#d3869b', 'line' => '#665c54', 'text' => '#ebdbb2', 'dim' => '#d5c4a1'],
    'solarized' => ['family' => 'Solarized',  'label' => 'Solarized', 'note' => 'The old standard',
                    'base' => '#002b36', 'surface' => '#073642', 'accent' => '#2aa198', 'line' => '#18606f', 'text' => '#93a1a1', 'dim' => '#839496'],

    // Six more, each a published scheme with canonical values.
    'dracula'   => ['family' => 'Dracula',    'label' => 'Dracula',   'note' => 'Purple, high contrast',
                    'base' => '#282a36', 'surface' => '#343746', 'accent' => '#bd93f9', 'line' => '#4d5066', 'text' => '#f8f8f2', 'dim' => '#c8c8d0'],
    'tokyo-night' => ['family' => 'Tokyo Night', 'label' => 'Tokyo Night', 'note' => 'Near-navy, blue',
                    'base' => '#1a1b26', 'surface' => '#24283b', 'accent' => '#7aa2f7', 'line' => '#3b4261', 'text' => '#c0caf5', 'dim' => '#a9b1d6'],
    // Rosé Pine ships a dark and a light under one name, the way Catppuccin
    // ships four - grouped rather than listed as two schemes sharing a word.
    'rose-pine' => ['family' => 'Rosé Pine',  'label' => 'Rosé Pine', 'note' => 'Muted, dusky',
                    'base' => '#191724', 'surface' => '#1f1d2e', 'accent' => '#c4a7e7', 'line' => '#403d52', 'text' => '#e0def4', 'dim' => '#908caa'],
    'rose-pine-dawn' => ['family' => 'Rosé Pine', 'label' => 'Dawn',  'note' => 'Light, warm',
                    'base' => '#faf4ed', 'surface' => '#fffaf3', 'accent' => '#907aa9', 'line' => '#dfdad9', 'text' => '#575279', 'dim' => '#797593'],
    'everforest' => ['family' => 'Everforest', 'label' => 'Everforest', 'note' => 'Green-grey, gentle',
                    'base' => '#2d353b', 'surface' => '#343f44', 'accent' => '#a7c080', 'line' => '#4f585e', 'text' => '#d3c6aa', 'dim' => '#a7ac9e'],
    'one-dark'  => ['family' => 'One Dark',   'label' => 'One Dark',  'note' => 'The editor one',
                    'base' => '#282c34', 'surface' => '#31363f', 'accent' => '#61afef', 'line' => '#4b5263', 'text' => '#abb2bf', 'dim' => '#9199a8'],
];

// Grouped, because four Catppuccin flavours and three other schemes in one flat
// row reads as seven unrelated choices. The four are variants of one thing.
$byFamily = [];
foreach ($flavours as $slug => $f) {
    $byFamily[$f['family']][$slug] = $f;
}
?>

<section class="panel">
  <h2 class="panel__title">Theme</h2>
  <form method="post" action="<?= e(url('/appearance')) ?>">
    <?= csrf_field() ?>
    <?php foreach ($byFamily as $family => $group): ?>
    <h3 class="hint" style="margin:.9rem 0 .4rem;text-transform:uppercase;letter-spacing:.08em"><?= e($family) ?></h3>
    <div style="display:flex;gap:.9rem;flex-wrap:wrap">
      <?php foreach ($group as $slug => $f): ?>
        <?php
        // The card is a picture of the theme, drawn entirely in that theme's own
        // colours - the page above it, the text on it, the accent, and the name
        // beneath on the theme's own surface. The phone clients draw the same
        // card, and somebody who has used one should recognise the other.
        //
        // Text as bars rather than words: a card is a picture, and lorem ipsum
        // is a translation problem for something nobody reads.
        ?>
        <button type="submit" name="flavour" value="<?= e($slug) ?>"
                title="<?= e($f['label']) ?>"
                style="all:unset;cursor:pointer;flex:0 0 auto">
          <div style="width:10rem;border-radius:10px;overflow:hidden;
                      outline:<?= $current === $slug ? '3px solid ' . e($f['accent']) : '1px solid var(--line)' ?>;
                      outline-offset:-1px">
            <div style="background:<?= e($f['base']) ?>;padding:.75rem">
              <div style="width:4.6rem;height:.44rem;border-radius:3px;
                          background:<?= e($f['text']) ?>"></div>
              <div style="width:3rem;height:.44rem;border-radius:3px;margin-top:.42rem;
                          background:<?= e($f['dim']) ?>"></div>
              <div style="height:.7rem;border-radius:4px;margin-top:.7rem;
                          background:<?= e($f['accent']) ?>"></div>
            </div>
            <div style="background:<?= e($f['surface']) ?>;padding:.55rem .75rem">
              <strong style="color:<?= e($f['text']) ?>"><?= e($f['label']) ?></strong>
              <?php if ($current === $slug): ?>
                <span style="color:<?= e($f['accent']) ?>">·&nbsp;in use</span>
              <?php endif; ?>
              <div style="font-size:.78rem;color:<?= e($f['dim']) ?>"><?= e($f['note']) ?></div>
            </div>
          </div>
        </button>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <p class="hint" style="margin-top:.8rem">
      Every one of these is somebody else's published scheme, used as published.
      Kept in this browser rather than on your account, so a different machine can
      look different. The phone apps have the same thirteen.
    </p>
  </form>
</section>
