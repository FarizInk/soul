# Personal Shortlinks — Design

Date: 2026-11-26
Status: draft, awaiting approval

## Intent

Fariz wants a personal URL shortener. Only he creates and manages links; anyone he
shares a link with can open it. Like typical shorteners, every visit is recorded so he
can see how a link performs.

The confusing part was the two domains (`soul.fariz.dev` = this Laravel app,
`fariz.dev` = static Svelte SPA on GitHub Pages). Resolution: **one engine (Soul), two
front doors.** Soul stores links, records clicks and performs the redirect. `fariz.dev/s/*`
is forwarded to Soul at the Cloudflare edge, so `fariz.dev/s/abc` and
`soul.fariz.dev/s/abc` are the same link.

## Goals

- Create, edit, deactivate and delete short links from Soul (owner only).
- Public redirect `GET /s/{slug}` → 302 to the destination, fast, no JS.
- Canonical shared URL is `https://fariz.dev/s/{slug}`; `https://soul.fariz.dev/s/{slug}` also works.
- Record every visit and show analytics per link: clicks over time, unique visitors,
  top referrers, countries, device / browser / OS, bot vs human.
- JSON API behind `auth.orApiKey` so fariz.dev (or anything else) can manage links and read stats later.

## Non-goals (v1)

- A management UI inside fariz.dev (separate repo; the API makes it possible later).
- Merging with the existing temp-upload shortlinks (`metadata` rows, `/files/{code}`) — they stay as they are.
- Multi-user / per-user ownership, password-protected links, QR codes, link tags, UTM builder.
- Click-data retention / pruning, rate limiting on the redirect route.
- A Filament resource.

## Anti-goals

- Redirect done in client-side JS on GitHub Pages (404 status, slow, breaks link previews).
- Storing raw visitor IP addresses.
- Browsers caching the redirect so later visits never reach Soul (use 302 + `Cache-Control: no-store`, never 301).
- Anyone other than the owner (admin user) being able to create links.

## Constraints / current state

- Both `fariz.dev` and `soul.fariz.dev` are proxied by Cloudflare (NS fred/naomi.ns.cloudflare.com).
  Soul therefore sees Cloudflare's IP as `REMOTE_ADDR`; the real visitor IP is in
  `CF-Connecting-IP` and country in `CF-IPCountry`. `bootstrap/app.php` has no trusted-proxy setup today.
- fariz.dev SPA has no `/s` route (checked `src/routes/main.ts`), so the path is free.
- Routing is YALR class-based (`app/Http/Routes/*Route.php` + `config/routes.php`), then regenerate Wayfinder.
- Actions pattern, thin controllers, ULID primary keys, SQLite (WAL), Pest 4 tests.
- Web UI is Inertia 3 + Vue 3 on the Fariz DS design (dock shell; owner prefers bold layouts over re-skins).

## Approaches considered

1. **fariz.dev as canonical address, forwarded to Soul at Cloudflare** — *chosen.* Short,
   on-brand links; redirect stays server-side (fast, link previews work); all data in Soul.
   Cost: one rule lives in Cloudflare, outside the repo.
2. **Soul only** (`soul.fariz.dev/s/abc` or a dedicated `s.fariz.dev` pointing at Soul). Simplest,
   everything in Laravel, but longer / off-brand URLs. Rejected by owner.
3. **JS redirect via fariz.dev's GitHub Pages `404.html` hack.** No infra change, but 404 status,
   SPA load before redirect, broken previews. Rejected.

## Design

### Edge (Cloudflare, manual config — documented, not code)

Redirect Rule on the `fariz.dev` zone:

- When: `http.host eq "fariz.dev" and starts_with(http.request.uri.path, "/s/")`
- Then: dynamic redirect, **302**, to `concat("https://soul.fariz.dev", http.request.uri.path)`, preserve query string.

Browsers keep the original `Referer` across redirects, so referrer analytics survive the extra hop.
(A Worker could collapse the two hops into one later; not needed for v1.)

### Data model

`short_links`
- `id` ULID
- `slug` string, unique — lowercase `[a-z0-9-]`, 1–64 chars; lookup is case-insensitive (input lowercased)
- `destination_url` text — must be a valid `http`/`https` URL
- `title` string nullable
- `is_active` bool, default true
- `expires_at` timestamp nullable
- `clicks_count` unsigned int, default 0 (cached counter, human clicks only)
- `last_clicked_at` timestamp nullable
- timestamps

`short_link_clicks`
- `id` ULID
- `short_link_id` FK → cascade on delete, indexed with `clicked_at`
- `clicked_at` timestamp
- `referrer_host` string nullable, `referrer_url` text nullable (truncated)
- `country` char(2) nullable (from `CF-IPCountry`; `XX`/`T1` → null)
- `device_type` (desktop / mobile / tablet / bot / unknown), `browser`, `os` — short strings
- `is_bot` bool
- `visitor_hash` string — `sha256(ip | user_agent | APP_KEY)`, truncated; for unique-visitor counts, no raw IP
- `query_string` text nullable (so UTM params on the short link are visible)

Deleting a link hard-deletes it and its clicks (my call: no soft deletes; keeps slugs simple).

### Slugs

- Optional custom slug on create; otherwise random 6 chars from `[a-z0-9]` minus ambiguous `0 o 1 l`,
  regenerated on collision.
- Slug editable later (old slug stops working — acceptable, owner's choice).

### Redirect endpoint

`GET /s/{slug}` on Soul (web group, no auth, no session/CSRF/Inertia middleware needed).

1. Lowercase slug, find link. Missing, inactive, or expired → 404 (plain Soul 404 page).
2. Record a click: parse UA (bot detection + device/browser/OS families), read
   `CF-Connecting-IP` (fallback `request()->ip()`), `CF-IPCountry`, `Referer`. Increment
   `clicks_count` / set `last_clicked_at` only for non-bot clicks.
3. Respond 302 to `destination_url` with `Cache-Control: no-store`.

Recording is done inline (single insert + update on SQLite WAL is cheap). If it ever shows up
in latency, move it after the response with `defer()`. A failure to record must never block the redirect
(catch + log).

UA parsing: small in-house parser (regex families + bot list) — no new Composer dependency (my call).

### Actions (`app/Actions/ShortLink/`)

`CreateShortLink`, `UpdateShortLink`, `DeleteShortLink`, `ToggleShortLink`, `ResolveShortLink`,
`RecordShortLinkClick`, `GetShortLinkStats` (range: 7d / 30d / 90d / all; returns totals, uniques,
daily series, top referrers, countries, devices, browsers, OS; bots excluded unless asked).

### Web UI (Soul, auth)

Routes under `/links` (`WebShortLinkRoute`), Inertia page `resources/js/pages/links/`.
Layout direction (exact visuals settled during implementation with the frontend-design pass):
two-pane, like the notebook — link list on the left (slug, title, destination host, clicks,
active state, search), selected link's analytics on the right (clicks chart, uniques,
referrers, countries, devices). Create / edit in a modal; copy-to-clipboard of
`https://fariz.dev/s/{slug}`. Add a dock entry and a command-palette action ("New short link").

### API (`ApiShortLinkRoute`, `auth.orApiKey`)

- `GET /api/links` (paginated, search), `POST /api/links`, `GET /api/links/{id}`,
  `PUT/PATCH /api/links/{id}`, `DELETE /api/links/{id}`, `PATCH /api/links/{id}/toggle`,
  `GET /api/links/{id}/stats?range=30d`.
- Responses include `short_url` built from config.

### Config

`config/shortlinks.php` / env: `SHORTLINK_BASE_URL=https://fariz.dev/s` (used to display/copy links;
falls back to `APP_URL/s`).

### Tests (Pest)

Redirect (302, no-store header, 404 for missing/inactive/expired, case-insensitive slug),
click recording (bot vs human, counter only for humans, CF headers, no raw IP stored,
recording failure still redirects), slug generation/validation, owner-only web + API access,
stats aggregation.

### Docs

Update CLAUDE.md / ARCHITECTURE.md with the new routes, models, and the Cloudflare rule.

## Decisions settled after builder review (author's calls — owner may override)

- **Owner = `is_admin` user.** Web routes use `['auth', IsAdmin::class]` (same as `WebTempUploadRoute`);
  API routes use `auth.orApiKey` + `IsAdmin`, so a non-admin user's key/token gets 403. Tests assert this.
- **Query string is forwarded.** `fariz.dev/s/abc?utm_source=x` → destination with incoming params merged
  in; the destination's own params are kept, and on a key clash the incoming value wins. The incoming
  query string is also stored in `query_string`.
- **Cloudflare headers are trusted as-is.** `CF-Connecting-IP` (fallback `request()->ip()`) and
  `CF-IPCountry` are read directly, no trusted-proxy ranges. If the origin is reachable without
  Cloudflare, someone could spoof them, but that only skews analytics (no auth decision depends on them).
  Accepted for v1.
- **Daily charts group by `Asia/Jakarta`.** Config `shortlinks.timezone` (env `SHORTLINK_TIMEZONE`,
  default `Asia/Jakarta`); timestamps stay stored in UTC and are converted when grouping.

## Left to the builder

Exact UA regexes and bot list, chart component choice (reuse whatever Dashboard/Finance uses),
pagination size, migration index details, 404 page wording.
