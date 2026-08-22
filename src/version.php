<?php
declare(strict_types=1);

/**
 * Release identity for the browser client.
 *
 * 1.0.0, the same as the engine it talks to and the two phone apps - they are
 * one product released together, and four different numbers would be four things
 * for somebody to report instead of one.
 *
 * This client had no version at all until now, only a build number. That was
 * fine while it was developed beside the engine and deployed in the same breath;
 * it stops being fine the moment somebody else is running it and has to say
 * which one they have.
 *
 * The build number stays in BUILD and is still what changes with every package.
 * A version says which release, a build says which copy of it.
 */
const CLIENT_VERSION  = '1.0.0';
const CLIENT_RELEASED = '2026-08-22';

/** "1.0.0 (build 234)", for anywhere that identifies this client to a person. */
function client_version_label(): string
{
    $build = trim((string) @file_get_contents(APP_ROOT . '/BUILD'));
    return $build === '' ? CLIENT_VERSION : CLIENT_VERSION . ' (build ' . $build . ')';
}
