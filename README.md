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
read from environment variables. `make lint` is the whole test suite there is right now.

When TLS is terminated by a reverse proxy, set `RETROHIVE_TRUSTED_PROXIES` to the proxy IP
or CIDR (comma-separated for more than one). Forwarded HTTPS headers are ignored from any
other peer so an untrusted client cannot influence session-cookie security.

## Support

RetroHive is free software and stays that way. If it saves you an afternoon of
spreadsheet work, it keeps the coffee going:

[![Support me on Ko-fi](https://ko-fi.com/img/githubbutton_sm.svg)](https://ko-fi.com/R7P325M7NE)
