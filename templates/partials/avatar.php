<?php
/**
 * A user's picture, or their initials when there isn't one.
 * @var array  $user
 * @var string $size  'sm' | 'md' | 'lg'
 */
$size = $size ?? 'sm';
$name = trim((string) ($user['display_name'] ?? $user['username'] ?? '?'));

// The URL first, the filename second.
//
// This read `avatar_filename` only, and `user_to_api()` has never returned one -
// it resolves the picture itself and sends `avatar`, a finished URL. So the key
// was always absent, the test always failed, and the header showed initials for
// everybody no matter what they had uploaded. It looked like an avatar that
// would not refresh; it was an avatar that had never been drawn.
//
// The filename branch stays for any caller holding a raw row rather than an API
// user - the engine's own screens pass one - and costs a single ?? to keep.
$src = $user['avatar'] ?? null;
if (($src === null || $src === '') && !empty($user['avatar_filename'])) {
    $src = image_url((string) $user['avatar_filename'], 'thumb');
}

if ($src) : ?>
  <img class="avatar avatar--<?= e($size) ?>" src="<?= e($src) ?>" alt="">
<?php else:
    // Initials from the first and last word, which reads better than one letter.
    $parts = preg_split('/\s+/', $name) ?: [];
    $initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1));
    if (count($parts) > 1) {
        $initials .= mb_strtoupper(mb_substr((string) end($parts), 0, 1));
    }
    // Stable colour per person, so the same face is the same colour every time.
    $hues = ['#f38ba8', '#fab387', '#a6e3a1', '#94e2d5', '#89b4fa', '#cba6f7', '#f5c2e7'];
    $hue  = $hues[crc32((string) ($user['username'] ?? $name)) % count($hues)];
    ?>
  <span class="avatar avatar--<?= e($size) ?> avatar--initials" style="--tint: <?= e($hue) ?>"><?= e($initials) ?></span>
<?php endif; ?>
