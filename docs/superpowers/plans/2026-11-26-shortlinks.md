# Personal Shortlinks Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Owner-only URL shortener in Soul with a public `/s/{slug}` redirect, per-click analytics, a `/links` management page and a `/api/links` API; `fariz.dev/s/*` is forwarded to it by a Cloudflare rule.

**Architecture:** Two tables (`short_links`, `short_link_clicks`) behind Actions in `app/Actions/ShortLink/`. The redirect lives in a new middleware-free YALR route group (`edge`) so anonymous visitors never get a session row. Web + API controllers are thin and share FormRequests; stats are aggregated in PHP so days can be grouped in `Asia/Jakarta`.

**Tech Stack:** Laravel 13, Dentro YALR, Pest 4, SQLite, Inertia 3 + Vue 3 + TS, Wayfinder, Tailwind v4 (Fariz DS).

**Spec:** `docs/superpowers/specs/2026-11-26-shortlinks-design.md`

**Branch:** work on `feat/shortlinks` cut from `2027`.

## Global Constraints

- Primary keys use `HasUuids` like every other model (the spec's "ULID" means the project's string-key convention; follow the existing models).
- Slug: lowercase `[a-z0-9-]`, 1–64 chars, unique; incoming slugs are lowercased before lookup.
- Random slug: 6 chars from `abcdefghijkmnpqrstuvwxyz23456789` (no `0 o 1 l`), regenerate on collision.
- `destination_url`: required, valid URL, scheme `http` or `https` only.
- Redirect: **302** with `Cache-Control: no-store`; never 301.
- No raw IP stored. `visitor_hash = substr(hash('sha256', "{$ip}|{$ua}|".config('app.key')), 0, 32)`.
- IP from `CF-Connecting-IP`, fallback `$request->ip()`; country from `CF-IPCountry` (`XX`, `T1`, anything not `/^[A-Z]{2}$/` → null).
- `clicks_count` / `last_clicked_at` updated for non-bot clicks only.
- Owner = `is_admin` user: web `['auth', IsAdmin::class]`, API `['auth.orApiKey', IsAdmin::class]`.
- Incoming query string is merged into the destination (destination params kept, incoming wins on clash, fragment kept) and stored raw in `query_string`.
- Config `config/shortlinks.php`: `base_url` = env `SHORTLINK_BASE_URL` default `rtrim(env('APP_URL'),'/').'/s'`; `timezone` = env `SHORTLINK_TIMEZONE` default `Asia/Jakarta`. Add both to `.env.example` with `SHORTLINK_BASE_URL=https://fariz.dev/s`.
- Hard delete; clicks cascade.
- No new Composer or npm dependencies.
- Tests: `./mayo artisan test --filter <Name>`; full gate is `composer test` + `npm run lint` + `npx vue-tsc --noEmit` (or the project's existing type-check script).

## Review Focus

1. A shared link typed or autocorrected with capitals (`fariz.dev/s/MyLink`) should still resolve. → Task 3 test `slug lookup is case-insensitive`.
2. A destination that already has `?ref=x#top`, opened as `/s/abc?utm_source=wa`, must land on `…?ref=x&utm_source=wa#top`. → Task 3 test `incoming query merges into destination and keeps fragment`.
3. Pasting the link into WhatsApp/Telegram makes their preview bots fetch it; that must still 302 (so the preview works) but not inflate `clicks_count`. → Task 3 test `preview bots are redirected but not counted`.
4. Someone (or a typo) saving `javascript:alert(1)` or `ftp://…` as a destination must be rejected, since the redirect would execute it. → Task 1 test `destination must be http or https`.
5. A click at 23:30 Jakarta (16:30 UTC) belongs to that Jakarta day, and one at 00:30 Jakarta (17:30 UTC previous day) to the next. → Task 4 test `daily series groups by configured timezone`.

---

### Task 1: Data model, config, create action

**Files:**
- Create: `database/migrations/2026_11_26_000000_create_short_links_table.php` (both tables)
- Create: `app/Models/ShortLink.php`, `app/Models/ShortLinkClick.php`, `database/factories/ShortLinkFactory.php`
- Create: `config/shortlinks.php`; Modify: `.env.example`
- Create: `app/Http/Requests/ShortLink/StoreShortLinkRequest.php`, `UpdateShortLinkRequest.php`
- Create: `app/Actions/ShortLink/CreateShortLink.php`
- Test: `tests/Feature/ShortLink/CreateShortLinkTest.php`

**Interfaces:**
- Produces:
  - `ShortLink` — fillable `slug, destination_url, title, is_active, expires_at`; casts `is_active:boolean, expires_at:datetime, last_clicked_at:datetime, clicks_count:integer`; `$appends = ['short_url']`; `getShortUrlAttribute(): string` = `config('shortlinks.base_url').'/'.$slug`; `clicks(): HasMany`; `isLive(): bool` (active and (`expires_at` null or future)); `scopeSearch(Builder, ?string)` over slug/title/destination_url.
  - `ShortLinkClick` — no `updated_at` (`const UPDATED_AT = null`), `clicked_at` cast datetime, `is_bot` boolean, `belongsTo ShortLink`.
  - Columns exactly as spec §Data model; index `(short_link_id, clicked_at)`; FK `cascadeOnDelete`.
  - `StoreShortLinkRequest` rules: `destination_url` required|url:http,https|max:2048; `slug` nullable|regex `/^[a-z0-9-]{1,64}$/`|unique:short_links,slug (lowercase the input in `prepareForValidation`); `title` nullable|max:255; `expires_at` nullable|date|after:now; `is_active` sometimes|boolean. `authorize()` returns true (route middleware gates).
  - `UpdateShortLinkRequest`: same but every field `sometimes`, slug unique ignoring the route's link (`$this->route('shortLink')`).
  - `CreateShortLink::execute(array $data): ShortLink` and `CreateShortLink::randomSlug(): string`.

- [ ] **Step 1: Write the failing tests**

```php
test('creates a link with a custom slug, lowercased', function () {
    $link = app(CreateShortLink::class)->execute(['destination_url' => 'https://example.com', 'slug' => 'My-Link']);
    expect($link->slug)->toBe('my-link')->and($link->is_active)->toBeTrue();
});

test('generates a 6 char unambiguous slug when none is given', function () {
    $link = app(CreateShortLink::class)->execute(['destination_url' => 'https://example.com']);
    expect($link->slug)->toMatch('/^[abcdefghijkmnpqrstuvwxyz23456789]{6}$/');
});

test('short_url uses the configured base url', function () {
    config(['shortlinks.base_url' => 'https://fariz.dev/s']);
    expect(ShortLink::factory()->create(['slug' => 'abc'])->short_url)->toBe('https://fariz.dev/s/abc');
});

test('destination must be http or https', function (string $url) {
    $v = Validator::make(['destination_url' => $url], (new StoreShortLinkRequest)->rules());
    expect($v->fails())->toBeTrue();
})->with(['javascript:alert(1)', 'ftp://example.com/x', 'not a url']);

test('slug must be unique and match the allowed pattern', function () {
    ShortLink::factory()->create(['slug' => 'taken']);
    foreach (['taken', 'has space', 'UPPER_', str_repeat('a', 65)] as $slug) {
        expect(Validator::make(['destination_url' => 'https://x.test', 'slug' => strtolower($slug)], (new StoreShortLinkRequest)->rules())->fails())->toBeTrue();
    }
});

test('deleting a link deletes its clicks', function () {
    $link = ShortLink::factory()->create();
    $link->clicks()->create(['clicked_at' => now(), 'is_bot' => false, 'visitor_hash' => 'h', 'device_type' => 'desktop']);
    $link->delete();
    expect(ShortLinkClick::count())->toBe(0);
});
```

- [ ] **Step 2: Run — expect FAIL** (`./mayo artisan test --filter CreateShortLinkTest`, classes not found)
- [ ] **Step 3: Implement** migration, models, factory (`slug` random 6, `destination_url` `fake()->url()`), config, `.env.example`, requests, `CreateShortLink` (lowercase given slug; else loop `randomSlug()` until unused).
- [ ] **Step 4: Run — expect PASS**
- [ ] **Step 5: Commit** `feat(links): short link model, config and create action`

---

### Task 2: Visitor context parsing

**Files:**
- Create: `app/Support/ShortLink/VisitorContext.php`
- Test: `tests/Unit/ShortLink/VisitorContextTest.php`

**Interfaces:**
- Produces: `VisitorContext::fromRequest(Request $request): VisitorContext` (readonly props) with
  `bool $isBot`, `string $deviceType` (`desktop|mobile|tablet|bot|unknown`), `?string $browser`
  (`Chrome|Safari|Firefox|Edge|Opera|Samsung Internet|Other`), `?string $os`
  (`Windows|macOS|iOS|Android|Linux|ChromeOS|Other`), `?string $country`, `?string $referrerHost`
  (lowercased, leading `www.` stripped), `?string $referrerUrl` (≤2048 chars), `?string $queryString`,
  `string $visitorHash`. Empty UA ⇒ bot. Bot regex must at least match: `bot|crawl|spider|slurp|facebookexternalhit|WhatsApp|TelegramBot|Discordbot|Slackbot|Twitterbot|LinkedInBot|Embedly|HeadlessChrome|curl|wget|python-requests|Go-http-client|okhttp|preview`. Edge must be checked before Chrome, Chrome before Safari; iPad ⇒ tablet, `Mobile|iPhone|Android.*Mobile` ⇒ mobile.

- [ ] **Step 1: Write the failing tests**

```php
it('parses a desktop chrome visit', function () {
    $c = VisitorContext::fromRequest(Request::create('/s/a', 'GET', server: [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36',
        'HTTP_CF_CONNECTING_IP' => '203.0.113.9', 'HTTP_CF_IPCOUNTRY' => 'ID',
        'HTTP_REFERER' => 'https://www.Twitter.com/x/status/1',
    ]));
    expect($c)->isBot->toBeFalse()->deviceType->toBe('desktop')->browser->toBe('Chrome')
        ->os->toBe('Windows')->country->toBe('ID')->referrerHost->toBe('twitter.com');
});

it('flags preview bots and empty user agents', function (string $ua) {
    $c = VisitorContext::fromRequest(Request::create('/s/a', server: ['HTTP_USER_AGENT' => $ua]));
    expect($c->isBot)->toBeTrue()->and($c->deviceType)->toBe('bot');
})->with(['WhatsApp/2.23.20.0 A', 'TelegramBot (like TwitterBot)', 'facebookexternalhit/1.1', 'curl/8.4.0', '']);

it('detects iphone safari and ipad', function () {
    $iphone = VisitorContext::fromRequest(Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1']));
    $ipad = VisitorContext::fromRequest(Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1']));
    expect([$iphone->deviceType, $iphone->browser, $iphone->os])->toBe(['mobile', 'Safari', 'iOS'])
        ->and($ipad->deviceType)->toBe('tablet');
});

it('drops unknown country codes and never exposes the raw ip', function () {
    $c = VisitorContext::fromRequest(Request::create('/', server: ['HTTP_CF_IPCOUNTRY' => 'XX', 'HTTP_CF_CONNECTING_IP' => '198.51.100.7', 'HTTP_USER_AGENT' => 'Mozilla/5.0']));
    expect($c->country)->toBeNull()
        ->and($c->visitorHash)->toHaveLength(32)->not->toContain('198.51.100.7');
});

it('falls back to request ip when cloudflare header is missing', function () {
    $a = VisitorContext::fromRequest(Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_USER_AGENT' => 'X']));
    $b = VisitorContext::fromRequest(Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.2', 'HTTP_USER_AGENT' => 'X']));
    expect($a->visitorHash)->not->toBe($b->visitorHash);
});
```

- [ ] **Step 2: Run — expect FAIL** (`./mayo artisan test --filter VisitorContextTest`)
- [ ] **Step 3: Implement** `VisitorContext` per the interface.
- [ ] **Step 4: Run — expect PASS**
- [ ] **Step 5: Commit** `feat(links): parse visitor context from request`

---

### Task 3: Public redirect

**Files:**
- Create: `app/Actions/ShortLink/ResolveShortLink.php`, `RecordShortLinkClick.php`, `BuildDestinationUrl.php`
- Create: `app/Http/Controllers/ShortLinkRedirectController.php` (invokable)
- Create: `app/Http/Routes/EdgeShortLinkRoute.php`
- Modify: `config/routes.php` — add group `'edge' => ['middleware' => [], 'prefix' => '']` and `'edge' => [EdgeShortLinkRoute::class]`
- Test: `tests/Feature/ShortLink/RedirectTest.php`

**Interfaces:**
- Consumes: `ShortLink::isLive()`, `VisitorContext::fromRequest()` (Tasks 1–2).
- Produces:
  - `ResolveShortLink::execute(string $slug): ?ShortLink` — lowercases, returns null unless `isLive()`.
  - `RecordShortLinkClick::execute(ShortLink $link, VisitorContext $ctx): void` — inserts click with `clicked_at = now()`; if `! $ctx->isBot`, increments `clicks_count` and sets `last_clicked_at`.
  - `BuildDestinationUrl::execute(string $destination, array $incomingQuery): string` — use `Illuminate\Support\Uri::of($destination)->withQuery($incomingQuery)`; return destination unchanged when `$incomingQuery` is empty.
  - Route `GET /s/{slug}` named `shortlinks.redirect`, `where('slug', '[A-Za-z0-9-]{1,64}')`.
  - Controller: resolve or `abort(404)`; record inside `try { … } catch (\Throwable $e) { Log::warning(...) }`; `redirect()->away($url, 302)->header('Cache-Control', 'no-store, max-age=0')`.

- [ ] **Step 1: Write the failing tests**

```php
test('redirects with 302 and no-store', function () {
    ShortLink::factory()->create(['slug' => 'abc', 'destination_url' => 'https://example.com/page']);
    $this->get('/s/abc')->assertStatus(302)->assertRedirect('https://example.com/page')
        ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
});

test('slug lookup is case-insensitive', function () {
    ShortLink::factory()->create(['slug' => 'mylink', 'destination_url' => 'https://example.com']);
    $this->get('/s/MyLink')->assertRedirect('https://example.com');
});

test('missing, inactive and expired links return 404', function () {
    ShortLink::factory()->create(['slug' => 'off', 'is_active' => false]);
    ShortLink::factory()->create(['slug' => 'old', 'expires_at' => now()->subMinute()]);
    foreach (['nope', 'off', 'old'] as $s) { $this->get("/s/{$s}")->assertNotFound(); }
    expect(ShortLinkClick::count())->toBe(0);
});

test('incoming query merges into destination and keeps fragment', function () {
    ShortLink::factory()->create(['slug' => 'q', 'destination_url' => 'https://example.com/a?ref=x&utm_source=old#top']);
    $this->get('/s/q?utm_source=wa')->assertRedirect('https://example.com/a?ref=x&utm_source=wa#top');
    expect(ShortLinkClick::first()->query_string)->toBe('utm_source=wa');
});

test('human click is recorded and counted', function () {
    $link = ShortLink::factory()->create(['slug' => 'h']);
    $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15', 'CF-IPCountry' => 'SG'])->get('/s/h');
    $link->refresh();
    expect($link->clicks_count)->toBe(1)->and($link->last_clicked_at)->not->toBeNull()
        ->and(ShortLinkClick::first())->country->toBe('SG')->is_bot->toBeFalse();
});

test('preview bots are redirected but not counted', function () {
    $link = ShortLink::factory()->create(['slug' => 'b', 'destination_url' => 'https://example.com']);
    $this->withHeaders(['User-Agent' => 'WhatsApp/2.23.20.0 A'])->get('/s/b')->assertRedirect('https://example.com');
    expect($link->refresh()->clicks_count)->toBe(0)->and(ShortLinkClick::first()->is_bot)->toBeTrue();
});

test('a recording failure still redirects', function () {
    ShortLink::factory()->create(['slug' => 'f', 'destination_url' => 'https://example.com']);
    $this->mock(RecordShortLinkClick::class)->shouldReceive('execute')->andThrow(new RuntimeException('db locked'));
    $this->get('/s/f')->assertRedirect('https://example.com');
});

test('the redirect does not start a session', function () {
    ShortLink::factory()->create(['slug' => 'ns']);
    $this->get('/s/ns')->assertCookieMissing(config('session.cookie'));
});
```

(If Symfony normalises the `Cache-Control` value differently, assert it contains `no-store` instead of the exact string.)

- [ ] **Step 2: Run — expect FAIL** (`./mayo artisan test --filter RedirectTest`)
- [ ] **Step 3: Implement** the three actions, controller, route class and `edge` group.
- [ ] **Step 4: Run — expect PASS**
- [ ] **Step 5: Commit** `feat(links): public /s/{slug} redirect with click recording`

---

### Task 4: Stats aggregation

**Files:**
- Create: `app/Actions/ShortLink/GetShortLinkStats.php`
- Test: `tests/Feature/ShortLink/StatsTest.php`

**Interfaces:**
- Produces: `GetShortLinkStats::execute(ShortLink $link, string $range = '30d', bool $includeBots = false): array` with `$range` ∈ `7d|30d|90d|all` (anything else ⇒ `30d`). Returns:
  ```
  ['range' => string, 'timezone' => string,
   'totals' => ['clicks' => int, 'unique_visitors' => int, 'bot_clicks' => int],
   'daily' => list<['date' => 'Y-m-d', 'clicks' => int]>,   // every local day in range, zero-filled, oldest first
   'referrers' | 'countries' | 'devices' | 'browsers' | 'os' => list<['label' => string, 'count' => int]>]  // desc, top 10
  ```
  Window: N local days ending today in `config('shortlinks.timezone')`; `all` starts at the link's `created_at` local date. Query clicks in the UTC window, group in PHP after `->setTimezone($tz)`. Null referrer ⇒ label `Direct`; null country/browser/os ⇒ `Unknown`. `totals.clicks`/`unique_visitors` exclude bots unless `$includeBots`; `bot_clicks` always counts bots.

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(fn () => config(['shortlinks.timezone' => 'Asia/Jakarta']));

test('daily series groups by configured timezone', function () {
    $this->travelTo(Carbon::parse('2026-11-26 05:00', 'UTC')); // 12:00 WIB
    $link = ShortLink::factory()->create(['created_at' => now()->subDays(10)]);
    clickAt($link, '2026-11-24 16:30'); // 23:30 WIB on the 24th
    clickAt($link, '2026-11-24 17:30'); // 00:30 WIB on the 25th
    $daily = collect(app(GetShortLinkStats::class)->execute($link, '7d')['daily'])->pluck('clicks', 'date');
    expect($daily)->toHaveCount(7)->and($daily['2026-11-24'])->toBe(1)->and($daily['2026-11-25'])->toBe(1)
        ->and($daily->keys()->last())->toBe('2026-11-26');
});

test('totals exclude bots and count unique visitors', function () {
    $link = ShortLink::factory()->create();
    clickAt($link, now(), ['visitor_hash' => 'a']);
    clickAt($link, now(), ['visitor_hash' => 'a']);
    clickAt($link, now(), ['visitor_hash' => 'b']);
    clickAt($link, now(), ['visitor_hash' => 'z', 'is_bot' => true, 'device_type' => 'bot']);
    expect(app(GetShortLinkStats::class)->execute($link)['totals'])
        ->toBe(['clicks' => 3, 'unique_visitors' => 2, 'bot_clicks' => 1]);
});

test('breakdowns are ranked and label nulls', function () {
    $link = ShortLink::factory()->create();
    clickAt($link, now(), ['referrer_host' => 'twitter.com']);
    clickAt($link, now(), ['referrer_host' => 'twitter.com']);
    clickAt($link, now());
    expect(app(GetShortLinkStats::class)->execute($link)['referrers'])
        ->toBe([['label' => 'twitter.com', 'count' => 2], ['label' => 'Direct', 'count' => 1]]);
});

test('clicks outside the range are ignored and bad ranges fall back to 30d', function () {
    $link = ShortLink::factory()->create(['created_at' => now()->subDays(100)]);
    clickAt($link, now()->subDays(40));
    $stats = app(GetShortLinkStats::class)->execute($link, 'bogus');
    expect($stats['range'])->toBe('30d')->and($stats['totals']['clicks'])->toBe(0)
        ->and(app(GetShortLinkStats::class)->execute($link, 'all')['totals']['clicks'])->toBe(1);
});
```

`clickAt(ShortLink $link, $at, array $overrides = [])` is a file-local helper that creates a non-bot desktop click with a random `visitor_hash`.

- [ ] **Step 2: Run — expect FAIL** (`./mayo artisan test --filter StatsTest`)
- [ ] **Step 3: Implement** `GetShortLinkStats`.
- [ ] **Step 4: Run — expect PASS**
- [ ] **Step 5: Commit** `feat(links): per-link click stats grouped by local day`

---

### Task 5: Management actions + API

**Files:**
- Create: `app/Actions/ShortLink/UpdateShortLink.php`, `DeleteShortLink.php`, `ToggleShortLink.php`
- Create: `app/Http/Controllers/Api/ShortLinkController.php`
- Create: `app/Http/Routes/ApiShortLinkRoute.php`; Modify: `config/routes.php` (`api` array)
- Test: `tests/Feature/ShortLink/ShortLinkApiTest.php`

**Interfaces:**
- Consumes: `CreateShortLink`, `GetShortLinkStats`, Store/Update requests (Tasks 1, 4).
- Produces:
  - `UpdateShortLink::execute(ShortLink $link, array $data): ShortLink` (lowercases `slug` if present), `DeleteShortLink::execute(ShortLink $link): void`, `ToggleShortLink::execute(ShortLink $link): ShortLink`.
  - Routes (prefix `links`, middleware `['auth.orApiKey', IsAdmin::class]`, binding param `{shortLink}` by id):
    `GET /api/links` `api.links.index` (paginate 20, `?search=`, latest first, response `{data, meta}` via `paginate()` JSON),
    `POST /api/links` `api.links.store` (201), `GET /api/links/{shortLink}` `api.links.show`,
    `PUT|PATCH /api/links/{shortLink}` `api.links.update`, `DELETE /api/links/{shortLink}` `api.links.destroy` (204),
    `PATCH /api/links/{shortLink}/toggle` `api.links.toggle`,
    `GET /api/links/{shortLink}/stats?range=` `api.links.stats`.
  - Link JSON includes `short_url`.

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(fn () => $this->admin = User::factory()->create(['is_admin' => true]));

test('admin can create, list, update, toggle and delete links', function () {
    $id = actingAs($this->admin)->postJson(route('api.links.store'), ['destination_url' => 'https://example.com', 'slug' => 'cv'])
        ->assertCreated()->assertJsonPath('slug', 'cv')->assertJsonStructure(['short_url'])->json('id');
    actingAs($this->admin)->getJson(route('api.links.index', ['search' => 'cv']))->assertOk()->assertJsonCount(1, 'data');
    actingAs($this->admin)->patchJson(route('api.links.update', $id), ['title' => 'My CV'])->assertOk()->assertJsonPath('title', 'My CV');
    actingAs($this->admin)->patchJson(route('api.links.toggle', $id))->assertOk()->assertJsonPath('is_active', false);
    actingAs($this->admin)->deleteJson(route('api.links.destroy', $id))->assertNoContent();
    expect(ShortLink::count())->toBe(0);
});

test('stats endpoint returns the stats shape', function () {
    $link = ShortLink::factory()->create();
    actingAs($this->admin)->getJson(route('api.links.stats', [$link, 'range' => '7d']))
        ->assertOk()->assertJsonPath('range', '7d')->assertJsonCount(7, 'daily')
        ->assertJsonStructure(['totals' => ['clicks', 'unique_visitors', 'bot_clicks'], 'referrers', 'countries', 'devices', 'browsers', 'os']);
});

test('non-admin users and their api keys are forbidden', function () {
    $user = User::factory()->create(['is_admin' => false]);
    actingAs($user)->getJson(route('api.links.index'))->assertForbidden();
    $key = ApiKey::factory()->for($user)->create(); // or the project's existing way to issue a key
    $this->withToken($key->plain_key ?? $key->key)->getJson(route('api.links.index'))->assertForbidden();
});

test('guests get 401', function () {
    $this->getJson(route('api.links.index'))->assertUnauthorized();
});

test('updating to a slug that is already taken fails validation', function () {
    ShortLink::factory()->create(['slug' => 'taken']);
    $link = ShortLink::factory()->create(['slug' => 'mine']);
    actingAs($this->admin)->patchJson(route('api.links.update', $link), ['slug' => 'TAKEN'])->assertJsonValidationErrors('slug');
    actingAs($this->admin)->patchJson(route('api.links.update', $link), ['slug' => 'mine'])->assertOk();
});
```

(Check `app/Models/ApiKey.php` for how a key is created/hashed — there is no ApiKey factory today; create the key the way `ApiKey::findByKey` expects, in a test helper, rather than adding a factory if that is simpler.)

- [ ] **Step 2: Run — expect FAIL** (`./mayo artisan test --filter ShortLinkApiTest`)
- [ ] **Step 3: Implement** actions, controller, route class, config registration.
- [ ] **Step 4: Run — expect PASS**
- [ ] **Step 5: Commit** `feat(links): owner-only links API`

---

### Task 6: `/links` web page

**Files:**
- Create: `app/Http/Controllers/Web/ShortLinkController.php`, `app/Http/Routes/WebShortLinkRoute.php`; Modify: `config/routes.php` (`web` array)
- Create: `resources/js/pages/links/index.vue`, `resources/js/components/links/ShortLinkFormModal.vue` (plus any small presentational pieces under `components/links/`)
- Modify: `resources/js/config/nav.ts` — `{ id: 'links', title: 'Links', href: links.index().url, icon: Link2 }` in **Tools**, and `{ id: 'new-link', title: 'New short link', href: links.index({ query: { new: 1 } }).url, icon: Plus }` in **New** (dock + command palette read from here)
- Regenerate Wayfinder: `./mayo artisan wayfinder:generate --with-form`
- Test: `tests/Feature/ShortLink/ShortLinkWebTest.php`

**Interfaces:**
- Consumes: all ShortLink actions + `GetShortLinkStats` + requests.
- Produces routes (prefix `links`, middleware `['auth', IsAdmin::class]`):
  `GET /links` `links.index` — Inertia `links/index` with props
  `links` (all, latest first, filtered by `?search=`; each with `id, slug, title, destination_url, short_url, is_active, expires_at, clicks_count, last_clicked_at`),
  `selected` (link for `?link={id}`, else first link, else null), `stats` (`GetShortLinkStats` for `selected` and `?range=`, else null),
  `filters` (`search`, `range`), `shortBase` (`config('shortlinks.base_url')`);
  `POST /links` `links.store`, `PUT /links/{shortLink}` `links.update`, `PATCH /links/{shortLink}/toggle` `links.toggle`, `DELETE /links/{shortLink}` `links.destroy` — each redirects to `links.index` (store/update with `link` = that id) with a flash message like `TagController`.

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(function () {
    $this->withoutVite();
    actingAs(User::factory()->create(['is_admin' => true]));
});

test('index shows links with the selected link stats', function () {
    $old = ShortLink::factory()->create(['created_at' => now()->subDay()]);
    $new = ShortLink::factory()->create();
    $this->get(route('links.index', ['link' => $old->id, 'range' => '7d']))
        ->assertInertia(fn (Assert $p) => $p->component('links/index')
            ->has('links', 2)->where('links.0.id', $new->id)
            ->where('selected.id', $old->id)->where('stats.range', '7d')->has('stats.daily', 7));
});

test('store creates a link and selects it', function () {
    $this->post(route('links.store'), ['destination_url' => 'https://example.com', 'slug' => 'hi'])
        ->assertRedirect(route('links.index', ['link' => ShortLink::firstWhere('slug', 'hi')->id]));
});

test('toggle and destroy work from the page', function () {
    $link = ShortLink::factory()->create();
    $this->patch(route('links.toggle', $link))->assertRedirect();
    expect($link->refresh()->is_active)->toBeFalse();
    $this->delete(route('links.destroy', $link))->assertRedirect(route('links.index'));
    expect(ShortLink::count())->toBe(0);
});

test('non-admins cannot open the page', function () {
    actingAs(User::factory()->create(['is_admin' => false]))->get(route('links.index'))->assertForbidden();
});
```

- [ ] **Step 2: Run — expect FAIL** (`./mayo artisan test --filter ShortLinkWebTest`)
- [ ] **Step 3: Implement** controller + route class, register, regenerate Wayfinder.
- [ ] **Step 4: Run — expect PASS**
- [ ] **Step 5: Build the page** with the `frontend-design` skill on the Fariz DS components (`components/ds/*`, `FluidAppLayout`, `Modal`, `SearchField`, `FilterTabs`, `EmptyState`). Layout per spec: two panes like the notebook — list (slug, title, destination host, clicks, live/off/expired state, search) on the left; selected link's analytics on the right (range tabs 7d/30d/90d/all, totals, daily bar chart in the hand-rolled style of `Dashboard.vue`, ranked bars for referrers/countries/devices/browsers/OS, "bots excluded · N bot hits" note). Create/edit in `ShortLinkFormModal` (open on `?new=1`); copy button writes `short_url` to the clipboard; toggle + delete (via `useConfirm`) in the detail header. On mobile the list and detail stack, selecting a link shows detail with a back control.
- [ ] **Step 6: Verify visually** — run the app, screenshot `/links` empty, with data, the modal, light + dark, desktop + mobile width; fix what looks off. Run `npm run lint` and the TS type check; both clean.
- [ ] **Step 7: Commit** `feat(links): /links manager with analytics`

---

### Task 7: Docs, edge rule, full gate

**Files:**
- Modify: `CLAUDE.md`, `ARCHITECTURE.md`, `AGENTS.md` (routes list, models, Shortlinks feature section, `edge` route group)
- Create: `docs/shortlinks-cloudflare.md` — exact Redirect Rule: zone `fariz.dev`; expression `(http.host eq "fariz.dev" and starts_with(http.request.uri.path, "/s/"))`; dynamic, status 302, URL `concat("https://soul.fariz.dev", http.request.uri.path)`, preserve query string ✓. Plus a curl check: `curl -sI https://fariz.dev/s/<slug>` ⇒ `302` with `location: https://soul.fariz.dev/s/<slug>`.

- [ ] **Step 1:** Write the docs.
- [ ] **Step 2:** Run `composer test` — expect Pint clean and all tests PASS. Run `npm run lint`, the TS check and `npm run build` — expect success.
- [ ] **Step 3: Commit** `docs(links): shortlink feature and Cloudflare rule`
- [ ] **Step 4:** Hand the Cloudflare rule to the owner to apply (manual, outside the repo).
