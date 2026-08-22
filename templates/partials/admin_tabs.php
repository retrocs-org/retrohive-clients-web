<?php
/**
 * The instance settings, as tabs, in the real app's own visual style
 * (.tabs/.tabs__tab/.is-current, already in this client's CSS and never
 * used until now - built as coloured "chip" links instead, which this
 * replaces).
 *
 * The four settings tabs are named directly here rather than built from
 * $sections passed in from the settings controller: this partial is
 * shared with the metadata sources and directory authentication pages
 * too, and fetching the settings schema on a page that has nothing to
 * do with settings just to draw a menu would be a real, wasted API call
 * for a cosmetic label. Genuinely the same shape as the real app's own
 * schema (general/registration/mail/logging), not a guess - checked
 * against settings_schema() directly rather than assumed stable.
 *
 * @var string $current
 * @var string $currentPage 'settings' | 'metadata' | 'auth'
 */
$currentPage = $currentPage ?? 'settings';
// Security is a real section of the engine's schema and was never listed here,
// so `require_email_verification` had no screen in this client at all. It now
// also holds search-engine indexing and library deletion, which used to sit
// under General - see settings_schema().
//
// Registration is drawn on the Security tab rather than beside it: who may
// create an account is the same question as who may reach the instance, and two
// tabs for one subject is two places to look.
// Catalogue was missing too, so the switch for the generic pictures had no
// screen here at all. Any section the engine's schema grows needs a line - which
// is the cost of naming them here rather than reading them from the schema, and
// the reason this partial says why it does that below.
//
// Logging has no tab of its own: it is drawn on Security, where it was on the
// engine's own screen. Where the log goes and how long it is kept is a question
// about the record of who did what, and a tab apiece made two places to look for
// one subject.
$settingsTabs = [
    'updates'   => 'Software updates',
    'general'   => 'General',
    'security'  => 'Security',
    'catalogue' => 'Catalogue',
    'mail'      => 'Mail',
];
?>
<nav class="tabs" aria-label="Instance settings">
  <?php foreach ($settingsTabs as $key => $label): ?>
    <a href="<?= e(url('/admin/settings', ['tab' => $key])) ?>"
       class="tabs__tab <?= $currentPage === 'settings' && ($current ?? '') === $key ? 'is-current' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
  <a href="<?= e(url('/metadata-providers')) ?>" class="tabs__tab <?= $currentPage === 'metadata' ? 'is-current' : '' ?>">Metadata agents</a>
  <a href="<?= e(url('/auth-methods')) ?>" class="tabs__tab <?= $currentPage === 'auth' ? 'is-current' : '' ?>">Authentication</a>
</nav>
