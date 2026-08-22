<?php
declare(strict_types=1);

/**
 * The hub Manage's own nav link never had anywhere to point at.
 *
 * Reuses the real app's own manage_nav.php partial rather than a new,
 * invented layout - same groups, same per-link Global/Hardware/Software
 * split and the same reasoning behind it (a platform is read by both
 * domains, Titles is reached through Software instead of listed here).
 * Trimmed to the entries that actually have a working screen behind them
 * in this client - Machine models, Peripheral models, Software models and
 * Environments aren't built yet, so they aren't offered as if they were.
 *
 * Not gated on can_manage_library() itself - the real partial shows some
 * links to anyone signed in and reserves others for curators, one flag
 * per link, and each destination screen already enforces its own real
 * write permission regardless of whether its nav link was shown. Gating
 * the whole hub the same way the strictest screen behind it is gated
 * would hide Companies and Platforms from someone who could still read
 * them, just to protect Locations, which is the one screen here that
 * actually needs it.
 */
function manage_index(): void
{
    require_login();
    render('manage/index', ['pageTitle' => 'Manage']);
}
