# AGENTS.md

This file provides guidance for AI agents (Codex, Copilot, Cursor, etc.) working with this codebase.

## Rules

- Do NOT `git commit` or `git push` unless explicitly asked to.
- Only do what is explicitly asked. Do not bundle unrelated changes together.
- When asked to modify one thing, modify only that thing.

## What is Soul?

Soul is a **personal platform** built on Laravel 12 that serves three roles:

1. **Hub Backend API** — REST API consumed by external applications (currently: farizink.github.io portfolio)
2. **Admin Panel** — Filament v3 dashboard at `/filament` for monitoring and management
3. **Personal Web App** — Full Inertia.js web interface with Notes, Finance, Drawings, Tags, Backups, Summarizer

One Laravel instance handles all personal backend needs — no separate deployments per app.

## Quick Reference

### Run Commands
```bash
composer dev              # Dev server + Vite + queue + logs
composer test             # Pint + Pest
composer lint             # Laravel Pint formatter
./mayo artisan <cmd>      # Docker-aware artisan wrapper
npm run dev               # Vite dev server (port 5172)
npm run build             # Production build
npm run lint              # ESLint
npm run format            # Prettier
```

### Test Commands
```bash
composer test                              # All tests
./mayo artisan test --filter <testName>    # Single test
```

Tests use **Pest 4** (not PHPUnit). SQLite in-memory.

### Docker
- Dev: `docker-compose.yml`
- Prod: `docker-compose.prod.yml`
- `mayo` script auto-detects environment from `.env` APP_ENV

## Architecture Summary

### Actions Pattern (IMPORTANT)
All business logic lives in `app/Actions/` organized by domain. Controllers are thin wrappers.

```
app/Actions/
├── Backup/       # Backup management
├── Finance/      # Transaction CRUD, summaries, recalculation
├── Fortify/      # Authentication customizations
├── Note/         # Note CRUD, soft deletes, file helpers, summarization
├── ShortLink/    # Personal short links: CRUD, redirect resolve, click recording, stats
├── Tag/          # Tag CRUD
└── TempUpload/   # Temporary file uploads (24h expiry)
```

**When adding features**: Create an Action class → inject into Controller → keep Controller thin.

### API Routes (`routes/api.php`)

| Group | Auth | Endpoints |
|---|---|---|
| Health | Public | `GET /api/health` |
| Auth | Public | `POST /api/login` |
| Spotify | Public | `GET /api/spotify/token`, `GET /api/spotify/stream` (SSE) |
| Temp Upload | Public | `POST /api/temp-upload/upload`, shortlinks |
| Notes (read) | OptionalAuth | `GET /api/notes`, `GET /api/notes/{id}` |
| Notes (write) | auth.orApiKey | CRUD, restore, permanent delete, regenerate summarize |
| Finance | auth.orApiKey | CRUD, summary, recalculate |
| Tags | auth.orApiKey | Full apiResource |
| Files | auth.orApiKey | Upload, show, delete |
| Drawings | auth.orApiKey | CRUD + toggle public |
| Short links | auth.orApiKey + IsAdmin | `/api/links` CRUD, `PATCH /api/links/{id}/toggle`, `GET /api/links/{id}/stats?range=7d\|30d\|90d\|all` |
| Short link redirect | Public, `edge` group (no middleware) | `GET /s/{slug}` → 302 + click recorded |
| Auth (user) | auth.orApiKey | `POST /api/logout`, `GET /api/me` |

### Models (`app/Models/`)

All models use **ULID strings** as primary keys.

- `User`, `Role` — Auth with `is_admin` flag
- `Note` — Content with soft deletes, AI summarization
- `Tag`, `TaggableRelation` — Polymorphic many-to-many tagging
- `Transaction` — Finance (income/expenses) with soft deletes
- `File` — Polymorphic file attachments
- `Drawing` — Excalidraw whiteboard (public/private)
- `Metadata` — Key-value store (Spotify tokens, settings)
- `ApiKey` — API key management for external consumers
- `ShortLink`, `ShortLinkClick` — Personal short links and their per-visit analytics

### Polymorphic Relations
- **Tags**: Many-to-many via `TaggableRelation` pivot
- **Files**: One-to-many via `related_type` + `related_id`

### Frontend (Inertia.js v2 + Vue 3 + TypeScript)
- Pages: `resources/js/pages/` — mirrors Laravel routes
- Components: `resources/js/components/ui/` — shadcn-vue (Reka UI)
- Routes: Wayfinder generates `resources/js/routes.ts` — `import { route } from '@/routes'`
- Styling: Tailwind CSS v4, class-variance-authority, tailwind-merge, clsx

### Auth Stack
- **Laravel Fortify** (headless) — session auth for web
- **Sanctum** — API token auth
- **API Keys** — `auth.orApiKey` middleware for external consumers
- **OptionalAuth** — public endpoints with optional extra access
- **IsAdmin** — admin-only routes
- 2FA/TOTP supported

### Filament Admin Panel
- URL: `/filament`
- Access: `is_admin = true` users only
- Resources: User, Note, Tag, Transaction, File, Metadata, ApiKey
- Widgets: StatsOverview, RecentNotes, RecentTransactions
- Provider: `app/Providers/AdminPanelProvider.php`
- After modifying: `php artisan filament:upgrade`

### File Storage
- S3 via Flysystem AWS S3 adapter
- Presigned URLs via `FileHelper::attachPresignedUrls()`
- Separate backup S3 config: `AWS_BACKUP_*` env vars

## Connected Applications

### farizink.github.io (fariz.dev)
- **Stack**: Svelte 5 + TypeScript + Tailwind CSS 4
- **Type**: Personal portfolio + 34 developer tools
- **Consumes**: Notes API, Finance API, Files API, Spotify API, Auth API
- **Short links**: `fariz.dev/s/*` is forwarded to Soul's `/s/*` by a Cloudflare Redirect Rule (`docs/shortlinks-cloudflare.md`); `/api/links` is available for a future management UI there
- **Location**: `farizink.github.io/` (sibling directory)

## Key Conventions

1. **ULID primary keys** — never auto-incrementing IDs
2. **Actions Pattern** — business logic in `app/Actions/`, thin controllers
3. **Polymorphic relations** — tags and files use polymorphic pivots
4. **Soft deletes** — Notes and Transactions support trash/restore
5. **API-first** — all features have API endpoints for external consumers
6. **Pest 4** — tests use Pest, not PHPUnit

## Documentation

- **CLAUDE.md** — Claude Code instructions: full feature list, detailed architecture, auth stack, Filament admin config
- **ARCHITECTURE.md** — System diagrams, database schema, middleware flow, API auth flow, Docker infrastructure
- **DESIGN.md** — shadcn-vue component library, color tokens, layout patterns, component inventory
