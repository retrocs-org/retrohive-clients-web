# RetroHive for Web

The browser client for a RetroHive instance. It renders HTML; it holds no database credentials
and makes no database call anywhere in this codebase — `publish/retrohive-clients-web.sh` checks
that on every publish, not just once. GPL v3.0.

**Status: this is the web interface.** Not a prototype beside a monolith any more - the split
happened, and `retrohive-core` is the engine. Every screen is here: the browser, the entry form
and its photos, the category tree, locations, libraries and members, the metadata sources, the
admin pages. 152 routes over 37 templates, all of them reaching the data the same way the phones
do.

`MIGRATION.md` is kept as the record of what the split cost, with a note at the top saying so.
It is history rather than a plan.

## How it talks to the server

Every request goes through one class, `CoreEngineClient` — the same bearer-token pattern the
iOS and Android clients use, not a special web-only path.

```mermaid
sequenceDiagram
    participant B as Browser
    participant W as retrohive-clients-web
    participant S as retrohive-core (the engine)

    B->>W: GET /companies
    W->>W: session holds a token? no → redirect to /login

    B->>W: POST /login {username, password}
    W->>S: POST /api/v1/auth/login (CoreEngineClient)
    S-->>W: {"data": {"token": "..."}}
    W->>W: token kept in the PHP session, never sent to the browser

    B->>W: GET /companies (same session)
    W->>S: GET /api/v1/companies  Authorization: Bearer <token>
    S-->>W: {"data": [...]}
    W-->>B: rendered HTML
```

## Running it

```
make serve CORE_ENGINE_URL=https://your-instance/api/v1
```

No database, no schema, no `config.local.php` — everything else needed is in `src/config.php`,
read from environment variables. `make test` runs PHP lint and local HTTP regression checks
against a stub Core Engine. The checks require PHP cURL and loopback access.

## Collection workflows

- **Import CSV** shows duplicate candidates and proposed changes. If an entry changes after
  review, the refreshed preview marks the affected records and asks you to review them before importing.
- **Collection cleanup** links to duplicate barcodes, missing photos, incomplete sets, and ungraded
  items. **Library health** shows counts that link to those views. Save and pin a view from
  **Saved filters**. Choose **Link copies** in the duplicate-barcode view to share a catalogue
  title while preserving each copy’s details. Open **Compare copies** to see
  checklist gaps, locations, and photos side by side, or unlink one copy.
  **Start review** opens the first matching entry and keeps a **Next item** link on each entry.
- **Bulk editing** can review all matching editable entries across pages and queue up to 5,000 changes
  for the Core Engine worker. Bulk edit history offers a CSV of the outcomes and shows worker status
  to instance administrators.
- **Capture queue** opens from **Quick add**. Each photo becomes a separate private draft and the queue
  shows which entries still need a title, platform, or category. If an upload fails, retry the photo
  from that browser. The open capture page can queue up to 25 photos per library while offline.
  Each stays in the browser until Core Engine confirms its draft. Saved drafts are available on
  other signed-in devices.

Cross-device drafts, duplicate candidates, and background bulk edits require an updated Core Engine.
Apply pending Core Engine migrations, including 027 for cleanup history. Schedule its
`bin/bulk-edits.php` worker and the daily `bin/library-health.php` snapshot.

Run `make test-live` with `RETROHIVE_TEST_DB_USER` set to a MariaDB account that can create and drop
scratch databases. Set `RETROHIVE_TEST_DB_HOST`, `RETROHIVE_TEST_DB_PORT`, or `RETROHIVE_TEST_DB_PASS`
when needed. The setup uses the sibling Core Engine checkout by default, installs a temporary
instance, seeds catalogue entries and test accounts, and drops the scratch database afterward.
Set `CORE_ENGINE_DIR` to use a different Core Engine checkout. Release builds run this check whenever
`RETROHIVE_TEST_DB_USER` is set.

## Support

RetroHive is free software and stays that way. If it saves you an afternoon of
spreadsheet work, it keeps the coffee going:

[![Support me on Ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/R7P325M7NE)

## Releasing

See [RELEASING.md](RELEASING.md).
