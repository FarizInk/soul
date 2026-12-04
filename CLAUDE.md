# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Soul** is a Laravel 13 + Vue 3 personal platform using Inertia.js 3. It serves as:

1. **Hub Backend API** — central backend serving multiple external applications via REST API + API keys
2. **Admin Panel** — Filament 5 admin dashboard at `/filament` for monitoring and personal management
3. **Personal Web App** — Inertia.js 3 web interface with Notes, Finance, Drawings, Tags, Backups, and more

The philosophy: one Laravel instance for all personal needs — no need to deploy separate Laravel apps for each use case.

The database is a single **SQLite** file (`database/database.sqlite`) — there is no MySQL/external database server to run or configure (see the Database section below).

### Connected Applications

| Application | Type | URL | Description |
|---|---|---|---|
| **farizink.github.io** | Svelte 5 frontend | fariz.dev | Personal portfolio website, consumes Soul API for Notes, Finance, Files, Spotify activity; `fariz.dev/s/*` short links are forwarded to Soul by Cloudflare |

API consumers authenticate via API keys (`auth.orApiKey` middleware) or Sanctum tokens.

## Development Commands

### Backend (PHP/Laravel)
- `composer dev` - Start development server with Vite, queue worker, and logs in parallel
- `composer dev:ssr` - Same as `dev` but also builds and runs the Inertia SSR server
- `composer test` - Clear config, run Pint linting (test mode), and Pest tests
- `composer lint` - Run Laravel Pint code formatter (`pint --parallel`)
- `./mayo artisan <command>` - Run artisan commands (Docker-aware wrapper script)

### Frontend (Node/Vue)
- `npm run dev` - Start Vite dev server (port 5172)
- `npm run build` - Build for production
- `npm run build:ssr` - Build with SSR (`vite build && vite build --ssr`)
- `npm run lint` - Run ESLint with auto-fix
- `npm run format` - Run Prettier on `resources/`

### Testing
- Tests use **Pest 4** (not PHPUnit), running on PHPUnit 12
- Run single test: `./mayo artisan test --filter <testName>`
- Test file: `phpunit.xml` - tests run on SQLite `:memory:` (same SQLite driver that production uses)

### Docker
- Development: `docker-compose.yml`
- Production: `docker-compose.prod.yml`
- Only one service/container runs: `soul-app-1` (Octane Swoole + supervisord-managed queue worker + scheduler). There is no MySQL container — the database is the SQLite file.
- Production bind-mounts `./database:/var/www/database` so the SQLite file persists across deploys (dev mounts the whole source tree, so the file lives in the repo's `database/` directory).
- First deploy auto-bootstraps: `.docker/start-container` creates `database/database.sqlite` and runs `migrate --force` + `db:seed --force` when the file is missing or empty, then starts supervisord.
- The `mayo` script automatically detects environment from `.env` APP_ENV
- A supervisord-managed `queue-worker` runs inside `soul-app-1` for queued jobs (host `queue:listen` from `composer dev` does not apply to the Docker container); jobs live in the SQLite-backed `jobs` table

## Routing (Dentro YALR Class-Based Routes)

Routes are **not** defined in `routes/web.php` or `routes/api.php`. This project uses the
**Dentro YALR** package (`dentro/yalr`) for class-based routing.

- Each route group lives in its own class under `app/Http/Routes/*.php`, extending `Dentro\Yalr\BaseRoute` and implementing `register(): void`.
- All route classes are registered declaratively in **`config/routes.php`** under the `web` and `api` arrays.
- Group middleware/prefixes are configured in the `groups` section of `config/routes.php` (`web` → `web` middleware, `api` → `api` middleware + `/api` prefix, `edge` → no middleware, no prefix — for stateless public endpoints like the `/s/{slug}` short link redirect).
- To add a route: create (or edit) a `*Route` class in `app/Http/Routes/`, then add its FQCN to the correct group array in `config/routes.php`.
- After changing routes, regenerate Wayfinder typings for the frontend (see Frontend section).

Existing route classes include: `WebHomeRoute`, `WebNoteRoute`, `WebFinanceRoute`, `WebTagRoute`, `WebBackupRoute`, `WebSpotifyRoute`, `WebSummarizerRoute`, `WebSettingsRoute`, `WebDrawingRoute`, `WebDashboardRoute`, `WebFileShareRoute`, `WebTempUploadRoute`, `WebShortLinkRoute`, and their `Api*` counterparts (`ApiAuthRoute`, `ApiNoteRoute`, `ApiFinanceRoute`, `ApiTagRoute`, `ApiFileRoute`, `ApiDrawingRoute`, `ApiSpotifyRoute`, `ApiTempUploadRoute`, `ApiHealthRoute`, `ApiShortLinkRoute`), plus `EdgeShortLinkRoute` in the `edge` group.

## Architecture

### Actions Pattern
Business logic is organized in `app/Actions/` by domain:
- `app/Actions/Note/` - Note CRUD operations, soft deletes, pinning, file helpers, summarize/regenerate
- `app/Actions/Tag/` - Tag CRUD operations
- `app/Actions/Finance/` - Transaction CRUD, summaries, recalculation
- `app/Actions/ShortLink/` - Personal short links: CRUD, redirect resolve, click recording, stats
- `app/Actions/TempUpload/` - Temporary file uploads with 24h expiry
- `app/Actions/Backup/` - Database/file backup management
- `app/Actions/Fortify/` - Authentication (Fortify customizations)

Controllers are thin — they delegate to Actions. Follow this pattern when adding new features.

### Controllers
- `app/Http/Controllers/Api/` - JSON API endpoints (consumed by external apps)
  - `AuthController` - Login/logout/me
  - `NoteController` - Notes CRUD with optional auth for public notes
  - `FinanceController` - Transactions, summaries, recalculation
  - `TagController` - Tag CRUD
  - `FileController` - File upload/management
  - `DrawingController` - Excalidraw drawings CRUD + toggle public
  - `SpotifyController` - Token retrieval (public)
  - `TempUploadController` - Public temp file uploads + shortlinks
  - `HealthController` - Public health check
- `app/Http/Controllers/Web/` - Inertia page controllers
- Routes are registered via YALR classes in `app/Http/Routes/` (see Routing section above)

### Models
- `User`, `Role` - Authentication and authorization
- `Note` - Content notes with soft deletes, pinning, AI summarization
- `Tag`, `TaggableRelation` - Polymorphic tagging system
- `Transaction` - Personal finance tracking (income/expenses)
- `File` - Polymorphic file attachments
- `Drawing` - Excalidraw whiteboard drawings (public/private)
- `Metadata` - Key-value store (Spotify tokens, settings)
- `ApiKey` - API key management for external consumers
- `ShortLink`, `ShortLinkClick` - Personal short links and per-visit click analytics

All models use ULID strings as primary keys (not auto-incrementing). All data lives in the single SQLite database file (see the Database section below).

### Database
- Single **SQLite** database at `database/database.sqlite` — no MySQL server. The `mysql` connection block in `config/database.php` is kept only as a legacy reference (marked legacy in `.env.example`).
- Tuned in `config/database.php` (sqlite connection): WAL journal mode, `busy_timeout` 5000 ms, `synchronous` NORMAL — safe for the concurrent access from Octane + queue worker + scheduler.
- Open a shell on the DB: `./mayo sqlite` (`./mayo mysql` is a deprecated alias that just points here).
- Queue, cache, and sessions use the `database` driver — i.e. the SQLite `jobs`/`cache`/`sessions` tables.
- First deploy auto-migrates + seeds via `.docker/start-container` (see Docker section).
- Backups: `spatie/laravel-backup --only-db` auto-detects SQLite (dumps a `.sql` under `db-dumps/` in the backup zip). `./mayo db:restore` imports SQLite dumps **and legacy MySQL `.sql` dumps** — the `db:restore` command (`app/Console/Commands/RestoreDatabase.php`) transforms the latter (strips `ENGINE=`/`AUTO_INCREMENT`/`UNSIGNED`/`COMMENT`/`ON UPDATE CURRENT_TIMESTAMP`/`KEY` lines, maps types) before importing via PDO; pass `--skip-runtime-tables` to skip the sessions/cache/jobs/events tables.

### Polymorphic Relations
- **Tags**: Many-to-many polymorphic via `TaggableRelation` pivot
- **Files**: One-to-many polymorphic (`related_type`, `related_id`)

### API Authentication
- **Session auth** — for web interface (Fortify)
- **API keys** — for external apps (`auth.orApiKey` middleware)
- **Sanctum tokens** — for API token auth
- **OptionalAuth** — public endpoints that grant extra access when authenticated
- Middleware: `auth`, `auth:sanctum`, `IsAdmin`, `OptionalAuth`, `auth.orApiKey`
- The Filament admin panel is restricted to admin users (`is_admin = true`); the `User` model implements `FilamentUser` with `canAccessPanel()`.

### Frontend
- **Inertia.js 3** (`@inertiajs/vue3`) with Vue 3 + TypeScript
- The public home page is rendered by the `Index` Inertia page (served by `WebHomeRoute` at `/`, without the `Authenticate` middleware).
- **Wayfinder** generates type-safe route functions at `resources/js/routes.ts`
- Import routes: `import { route } from '@/routes'`
- After changing backend routes, regenerate Wayfinder typings.
- Pages in `resources/js/pages/` mirror Laravel routes:
  - `Index.vue` (public home), `Dashboard.vue`, `Welcome.vue`, `Spotify.vue`
  - `notes/`, `finance/`, `tags/`, `settings/`
  - `api-keys/`, `auth/`, `backups/`
  - `temp-upload/`, `file-share/`, `summarizer/`
- Components use shadcn-vue style (Reka UI primitives in `resources/js/components/ui/`)

### Styling
- **Tailwind CSS v4** with the Vite plugin (`@tailwindcss/vite`)
- `class-variance-authority` for component variants
- `tailwind-merge` for conditional classes
- `clsx` for utilities
- `tw-animate-css` for animations

### Key Features

#### Notes Module
- Notes support soft deletes, pinning, and AI summarization.
- Link summarization is queued (jobs are stored in the SQLite-backed `jobs` table): `Web\NoteController` dispatches `App\Jobs\SummarizeLinkJob`, which calls `App\Services\SummarizerService`. Page text comes from Jina Reader (called directly, keyless) with a direct HTML-fetch fallback (9router web fetch only if `NINEROUTER_FETCH_MODEL` is set — its Ollama fetch 502s); the summary comes from the 9router LLM (`NINEROUTER_LLM_MODEL`, default `ollama/glm-5.3-flash`), always sent with `stream: false` because streamed Ollama requests fail and put 9router's whole Ollama provider into cooldown.
- A queue worker (supervisord-managed in Docker, or `composer dev`'s `queue:listen` on host) must be running for summarization jobs to process.
- Auto-summarize applies to public notes only; private notes require a manual trigger.
- Summarization status can be polled via `App\Actions\Note\GetNoteSummarizeStatus`.

#### Spotify Integration
- OAuth flow with token refresh via `SpotifyService`
- SSE streaming endpoint: `GET /api/spotify/stream` (public)
- Token endpoint: `GET /api/spotify/token` (public)
- Tokens stored in `metadata` table

#### Excalidraw Whiteboard
- Drawing CRUD with public/private toggle
- API: `apiResource('drawings')` + `PATCH drawings/{id}/toggle-public`
- Web routes under `/excalidraw`

#### Finance Tracker
- Income/expense transactions with soft deletes
- Summary aggregation and recalculation endpoints (queued via `RecalculateFinanceSummaryJob`)
- Both API (`/api/finance/*`) and web interface (`/finance`)

#### AI Summarizer
- Web interface at `/summarizer`
- Note summarization with regeneration support

#### Backup System
- Database and file backup management (`spatie/laravel-backup`)
- S3 backup storage with separate config (AWS_BACKUP_* env vars)
- Download and restore capabilities

#### Short Links
- Owner-only (admin) URL shortener; anyone can open a link. Manage at `/links` (paste a URL in the composer for a random slug, or use the modal for slug/title/expiry) or via `/api/links` (`auth.orApiKey` + `IsAdmin`).
- Public redirect `GET /s/{slug}` in the middleware-free `edge` route group: case-insensitive slug, 302 + `Cache-Control: no-store`, incoming query string merged into the destination, 404 when missing/off/expired.
- Every visit writes a `short_link_clicks` row (referrer, country from `CF-IPCountry`, device/browser/OS, bot flag, hashed visitor — no raw IP). `clicks_count` counts humans only. Stats group days in `SHORTLINK_TIMEZONE` (default `Asia/Jakarta`).
- Shared as `SHORTLINK_BASE_URL/{slug}` (`https://fariz.dev/s` in production); a Cloudflare Redirect Rule forwards `fariz.dev/s/*` to Soul — see `docs/shortlinks-cloudflare.md`.
- Unrelated to the temp-upload "shortlinks" below, which are file bundles in the `metadata` table.

#### Temp Upload / File Sharing
- Public file uploads with 24h expiry
- Shortlink generation for easy sharing
- Public file share page at `/files/{code}`

### Filament Admin Panel
- **Filament 5** admin panel at `/filament`
- Access restricted to admin users only (`is_admin = true`)
- User model implements `FilamentUser` interface with `canAccessPanel()` method
- Resources in `app/Filament/Resources/`:
  - UserResource, NoteResource, TagResource, TransactionResource, FileResource, MetadataResource, ApiKeyResource
- Widgets in `app/Filament/Widgets/`:
  - StatsOverview (dashboard stats), RecentNotes, RecentTransactions
- Panel provider: `app/Providers/AdminPanelProvider.php`
- After modifying Filament resources: `php artisan filament:upgrade`

## File Storage
- S3 via Flysystem AWS S3 adapter (`league/flysystem-aws-s3-v3`)
- Presigned URLs generated in `FileHelper::attachPresignedUrls()`
- Separate backup S3 configuration (AWS_BACKUP_* env vars)

## Documentation

- **ARCHITECTURE.md** — Full system architecture: diagrams, database schema, auth flow, middleware stack, API route groups, Docker infrastructure, file storage flow
- **DESIGN.md** — UI/UX design system: shadcn-vue component library, color tokens, button variants, layout patterns, dark mode conventions
- **AGENTS.md** — Agent-friendly instructions (Codex, Copilot, Cursor): quick reference, architecture summary, conventions checklist
