<?php
/**
 * The page shown when the engine, or the database behind it, is not answering.
 *
 * Deliberately standalone: it does not go through render(), so layout.php never
 * runs and no navigation, library switcher, search box or footer is drawn. That
 * is the whole point. Every one of those is built from its own API call, so on a
 * database outage they either failed in turn or drew empty - and an interface
 * with working menus over an empty catalogue says "your collection is gone",
 * which is both alarming and untrue.
 *
 * It also carries no detail about the fault. The engine's own message on a
 * database failure can contain a DSN, a host name, credentials or a fragment of
 * SQL, and none of that belongs in front of whoever happened to be browsing -
 * including, especially, when this instance is reachable from the internet. The
 * detail goes to the server log, where the person who can act on it will look.
 *
 * Everything is inline. A stylesheet is a second request to a server that has
 * just been shown to be having trouble, and if the asset host is the one that
 * is down the page would arrive unreadable.
 *
 * @var string $heading
 * @var string $explanation
 */
http_response_code(503);
header('Content-Type: text/html; charset=utf-8');
// Not cached: the whole hope is that the next request finds things working.
header('Cache-Control: no-store, must-revalidate');
header('Retry-After: 30');
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Temporarily unavailable</title>
  <style>
    :root { color-scheme: dark; }
    body {
      margin: 0; min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      background: #1e1e2e; color: #cdd6f4;
      font: 16px/1.6 ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
      padding: 2rem;
    }
    main { max-width: 32rem; }
    h1 { font-size: 1.4rem; margin: 0 0 .8rem; color: #f38ba8; font-weight: 600; }
    p { margin: 0 0 .8rem; color: #a6adc8; }
    .retry {
      display: inline-block; margin-top: .6rem; padding: .45rem .9rem;
      border: 1px solid #45475a; border-radius: 6px;
      color: #cdd6f4; text-decoration: none;
    }
    .retry:hover { border-color: #cba6f7; }
  </style>
</head>
<body>
  <main>
    <h1><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <p><?= htmlspecialchars($explanation, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <a class="retry" href="">Try again</a>
  </main>
</body>
</html>
