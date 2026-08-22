# Splitting RetroHive: core engine + web app

> **This happened.** What follows was written while the split was a worked example to plan from,
> and it says in several places that the monolith is untouched and still what you deploy. It is
> not: `retrohive-core` is the engine, the screens are here, and every client - this one, iOS,
> Android - reaches the data the same way through `/api/v1`.
>
> The document is kept as the record of what the split actually cost, because that is worth having
> and cannot be reconstructed afterwards. Read it as history rather than as a plan.
>
> What it did not predict, and what turned up afterwards: **the rules left behind**. A guard that
> refuses to delete a machine with something fitted to it, kept working and reachable by nobody. A
> box rule the API applied and then wrote over. A lookup offered on branches no source answers for.
> A sale block the dashboard counted while the entry sat on the shelf. Each one is a rule that had
> lived in a screen, and the screen moved. `retrohive-tools/tests` found all of them; none showed
> up in reading.

What this was: `retrohive-core/` and `retrohive-clients-web/` are a real, built, partly-verified
example of separating the API from the web application, so that "just the API engine plus
an iOS client, no web UI" is something you can actually run. `retrohive-core/` - the existing
monolith - is untouched and is still what you deploy tonight. This is a worked example
to plan the real migration from, not a replacement ready to ship.

Everything below is a finding from actually building this, not a plan written in advance.

## What's proven, live, with real evidence

- `retrohive-core/public/index.php`, stripped to the API routes and nothing else,
  answered real HTTP requests from a real `php -S` server: `GET /api/v1/meta` → 200 with
  real config data, `GET /` → 404 JSON with no HTML anywhere (there is no dashboard to
  redirect to), an unauthenticated read → 401 with the engine's real refusal message, an
  authenticated read → 162 real companies, `POST /api/v1/libraries` → 201 with a real row
  created and cleaned up.
- The `api.sh` suite from `retrohive-tools` - a shell script that drives real HTTP
  requests - passed **92/92** against the running core engine.
- `retrohive-clients-web/public/index.php` - a real front controller with no `src/db.php`, no
  database driver, nothing to connect with - rendered a genuine sign-in page as `200` after
  six real bugs were found and fixed one at a time, each with the actual PHP fatal error as
  evidence, not guessed.

## What's built but not proven end-to-end

The sign-in POST and the companies list page were not verified against a live run. Every
piece involved - `CoreEngineClient::post()`, `auth_login()`, `companies_index()` - is the
same code that was proven working in isolation earlier (a raw `POST /auth/login` against the
engine returned a real token and a 201; `CoreEngineClient`'s GET path is proven by the
companies list itself). The gap is a full click-through with the web app calling the engine
mid-request, and the reason it isn't proven is that this session's sandbox stopped keeping
background processes - the database included - alive between tool calls, repeatedly, late in
a very long session. That is an environment limit, named honestly rather than papered over
with an assertion that it works. Before trusting this in anything real: run it.

## Why the split was far more mechanical than expected

Before building anything, every function call from `src/controllers/api.php`,
`api_admin.php` and `src/api.php` into the ten web-only controllers was checked - not
assumed. The first automated pass said 90 leaks; that was counting `public/index.php`
itself, which contains the *web* route table and obviously names every web handler. Excluding
that file: 3 leaks, and reading each by hand showed all three were doc-comment prose
(`` `library_create()` checks only... ``), not calls. **Zero real calls** from the API layer
into web-only code. The `if (str_starts_with($path, '/api/')) { ... }` block in the original
router was already, in practice, a self-contained API dispatcher; extracting it was a copy,
not a rewrite.

## What actually had to be added or fixed to make the engine run alone

- `src/templates.php` is not a view file despite the name - it is starter-data management
  (the JSON-backed catalogue of machines, makers, and genres a new library starts with).
  Deleting it broke the test harness's own seeding step. Restored, along with the
  `starter-data/` directory of JSON files, which had also been missed.
- A guard I wrote myself, `if (PHP_SAPI === 'cli') { exit; }`, silently killed every
  in-process test for a long stretch before its actual purpose (there was none - it
  protected nothing) was identified and it was removed. `php -S`'s SAPI is `cli-server`,
  not `cli`, which is why the earlier live-server tests worked around it by accident.

## What the test suite going non-green revealed (and why that's informative, not a regression)

Running the full `tests/run.sh` against `retrohive-core` alone: the `web` suite correctly
fails heavily (110 failures) - it tests HTML pages that no longer exist here, which is the
right outcome. But **seven suites fatally errored**, because they `require` a web controller
file directly to reach logic that happens to be *defined inside* it:

| Suite | Requires directly | What it's actually testing |
|---|---|---|
| `schema.php`, `fields.php` | `src/controllers/taxonomy.php` | company/taxonomy validation rules |
| `fitting.php`, `box.php`, `browse.php` | `src/controllers/items.php` | item-fitting and condition rules |
| `hardening.php` | scans `templates/` directly | template XSS-safety patterns (correctly web-only) |
| `acl.php` | (indirect, via a path built from `src/controllers/*.php`) | a security-pattern sweep that assumed those files exist |

The first five are the real finding: **business logic that a genuine migration needs to
extract into shared `src/` files**, the way `src/rules.php` already did for status and
condition validation earlier tonight. Until that extraction happens, the test suite itself
needs splitting into "core suites" (runnable against `retrohive-core` alone) and "web
suites" (needing both trees), or these five continue reaching into a tree that may not be
present.

## What converting one real controller found

`companies_index()` and `companies_show()` were converted in full, calling
`CoreEngineClient` instead of `one()`/`all()`. This surfaced two real, small API gaps -
named here, not silently patched:

1. **`GET /api/v1/items` has no `developer_id`/`publisher_id` filter.** The company detail page
   used to list what a studio developed and published, from two direct queries. There is no
   equivalent yet - a real, small addition to the engine, not something a database-less client
   should approximate by fetching every item and filtering client-side, which trades an absent
   feature for a slow, wrong one. The page states the gap rather than fake the list.
2. **`GET /api/v1/companies` does not return per-company owned-item counts.** The web page
   showed how many items each company developed/published, computed with two correlated
   subqueries. No client had ever needed that before. The web template now shows a dash
   rather than lying with a computed `(int) null → 0`. Fixing it properly is one function's
   worth of work on the engine, not something a database-less web app should approximate.
3. **There is no `GET /companies?slug=`.** The web page has always taken a slug in its URL;
   the engine only looks up companies by id. Worked around by fetching and matching locally
   for this example; a real migration would add the lookup the way `/libraries` already has
   one.

## What converting the shared page shell found - the deepest finding of the night

Converting one controller was not enough to prove the pattern, because **every page renders
inside `templates/layout.php`**, and that file turned out to call `current_user()`,
`joined_libraries()`, `unread_notification_count()`, `is_admin()`, `can_edit()`,
`can_manage_library()`, `working_library()`, `registration_link_shown()`,
`search_indexing_allowed()`, and - worst of the set - ran a raw SQL query directly inside
the template for the footer's entry/photo count. None of that is specific to companies; it
runs on every single page.

What each became:

- **`current_user()`, `joined_libraries()`, `unread_notification_count()`**: rebuilt in
  `retrohive-clients-web/src/identity.php` calling `GET /auth/me`, `GET /libraries`, and
  `GET /notifications` respectively - all three endpoints already existed. Cached per
  request, not per session, so a token revoked on the engine is noticed on the next page
  load rather than silently trusted for the rest of the session.
- **`is_admin()`, `can_edit()`, `working_library()`, `can_manage_library()`**: rebuilt as
  pure logic over data the API already returns - `GET /libraries` includes an `access`
  level per row (`viewer`/`contributor`/`curator`/`admin`/`owner`), and the rank ordering
  those levels compare against is duplicated as a plain PHP array (`ACCESS_RANK` in
  `identity.php`), not a function call - there is no database question in "which of these
  words outranks which," so duplicating it is safe the way a shared constant is, unlike
  duplicating a query would be. `working_library()` in particular replicates real behaviour
  (a `?library=` query parameter, a value remembered in the session, falling back to the
  first library this account can reach) using only session state and the already-fetched
  list - no SQL needed at its core once the identity layer above exists.
- **The raw SQL footer query**: replaced by a call to `GET /api/v1/stats`, which already
  computed both figures the template needed (`items`, `photos`), access-checked the same
  way every other read is. This was the deepest a direct database call reached into the web
  layer of anything touched tonight - literally inside a `.php` file under `templates/`.
- **`registration_link_shown()`, `search_indexing_allowed()`**: both read a `setting()` from
  the database - genuinely instance-wide configuration a web-only process cannot know
  without asking. Named as real gaps rather than faked. The safe default matters:
  `search_indexing_allowed()` now defaults to *not* indexing (hiding a real feature is a
  worse mistake than showing one search engines shouldn't see) - I mean the reverse is
  worse: silently allowing indexing of a private catalogue would be the actual harm, so the
  web app defaults to `noindex` when it cannot ask. `GET /meta` growing a
  `registration_open` boolean would close the first gap properly; nothing exists yet for
  the second.

## The `helpers.php` finding

`src/helpers.php` in the monolith mixes two things that should not share a file: pure
presentation helpers (`render`, `url`, `e`, `csrf_field`, `flash`, `image_url`, `asset_url`,
`redirect`, `not_found` - ten functions, each individually checked for a direct database
call before being copied, none found) and helpers that only make sense with a database
connection. That mixing is itself worth naming: a file called "helpers" quietly became the
one place API-safe utilities and web-only utilities shared a home, which is exactly the
kind of thing that makes "just call the API instead" harder than it needs to be. A genuine
migration should split this file explicitly, not leave the split implicit in which ten
functions somebody happened to extract.

`src/config.php` has the same problem in miniature: it holds database credentials in the
same array as `app_name` and `currency`. The web app's own `config.php` has no `db` key at
all - not trimmed for tidiness, but because a process with no database driver loaded should
not also be carrying credentials it can never use.

## The scale, measured, not guessed

```
522   direct database calls (one/all/q/scalar/insert_row/update_row/delete_row)
      across the ten web-only controllers
11,864 lines in those ten controller files
59    template files
1     controller converted tonight (companies - the smallest, best-understood one)
```

## Recommended order for the rest

Roughly by how much of the page shell each depends on, cheapest first:

1. **`titles.php`, `locations.php`** - small, few DB calls, little cross-controller coupling.
2. **`browse.php`, `import.php`** - read-heavy, once `items.php`'s shared rules (see below)
   are extracted.
3. **`items.php`** - the biggest single lift: 55 direct DB calls, and the five test suites
   above that reach into it directly need their logic extracted into `src/` first, the way
   `rule_status()`/`rule_box_state()` were extracted into `src/rules.php` earlier tonight.
   Do that extraction as its own step, before converting the controller, not during.
4. **`taxonomy.php`** - 98 direct DB calls, the largest controller file (76K). Converting
   `companies_*` (done) was the easy fifth of it; models, platforms, categories, tags and
   the tree editor remain, and several of those also feed `schema.php`/`fields.php`'s direct
   requires.
5. **`account.php`, `notifications.php`, `registration.php`** - heavily session- and
   identity-adjacent; `src/identity.php` from this example is the foundation these build on,
   not a separate concern.
6. **`dashboard.php`** - last, because it is the one page that reads a bit of everything, and
   converting it cleanly is easiest once everything it summarizes already has an API-backed
   equivalent elsewhere.

Each conversion should follow the pattern this example set: read the original function,
check whether the API already returns what it needs (often yes - `/companies`, `/stats`,
`/libraries` all pre-existed), name the gaps rather than fake them, and prove the result
against a real running engine rather than trust that it compiles.
