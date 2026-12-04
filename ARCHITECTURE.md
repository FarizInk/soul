# ARCHITECTURE.md

System architecture for Soul — a personal platform serving as hub backend API, admin panel, and personal web app.

## High-Level Overview

```
┌─────────────────────────────────────────────────────────┐
│                       Soul (Laravel)                     │
│                                                         │
│  ┌──────────┐  ┌──────────────┐  ┌───────────────────┐  │
│  │ REST API  │  │ Inertia Web  │  │ Filament Admin    │  │
│  │ /api/*    │  │ (Vue 3 + TS) │  │ /filament         │  │
│  └─────┬────┘  └──────┬───────┘  └────────┬──────────┘  │
│        │              │                    │             │
│        └──────────────┼────────────────────┘             │
│                       ▼                                  │
│              ┌─────────────────┐                         │
│              │   Controllers   │                         │
│              └────────┬────────┘                         │
│                       ▼                                  │
│              ┌─────────────────┐                         │
│              │    Actions      │  ← Business Logic       │
│              └────────┬────────┘                         │
│                       ▼                                  │
│  ┌──────────┐  ┌─────────────┐  ┌────────────────────┐  │
│  │  Models   │  │  Services   │  │    Helpers          │  │
│  │  (ULID)   │  │             │  │                    │  │
│  └─────┬────┘  └──────┬──────┘  └────────────────────┘  │
│        │               │                                 │
│        ▼               ▼                                 │
│  ┌──────────┐  ┌──────────────┐                          │
│  │  MySQL   │  │  S3 Storage  │                          │
│  └──────────┘  └──────────────┘                          │
└─────────────────────────────────────────────────────────┘
         ▲              ▲
         │              │
┌────────┴──┐    ┌──────┴──────────┐
│  External │    │  External Apps  │
│  Services │    │  (fariz.dev)    │
│  (Spotify,│    │  Svelte 5 SPA   │
│ 9router)  │    │  GitHub Pages   │
└───────────┘    └─────────────────┘
```

## Tech Stack

| Layer | Technology | Version |
|---|---|---|
| Backend | Laravel Framework | ^13.0 |
| Frontend (Web) | Vue 3 + TypeScript + Inertia.js v2 | — |
| Frontend (Admin) | Filament | ^5.0 |
| Database | MySQL | 8.0 |
| Cache/Queue | Laravel Cache/Queue | — |
| File Storage | AWS S3 (Flysystem) | ^3.31 |
| Auth | Laravel Fortify + Sanctum | ^1.30 / ^4.3 |
| Performance | Laravel Octane | ^2.13 |
| API Docs | Scribe | ^5.10 |
| Backup | Spatie Laravel Backup | ^10.0 |
| Testing | Pest | ^4.3 |
| Containerization | Docker (Sail-compatible) | — |

## Directory Structure

```
soul/
├── app/
│   ├── Actions/                    # Business logic by domain
│   │   ├── Backup/                 #   Create, Restore, Delete, List, AutoBackupSetting
│   │   ├── Finance/                #   CRUD Transactions, Summary, Recalculate
│   │   ├── Fortify/                #   CreateNewUser, ResetUserPassword
│   │   ├── Note/                   #   CRUD, Soft Deletes, CheckLink, RegenerateSummarize
│   │   ├── Tag/                    #   CRUD Tags
│   │   └── TempUpload/             #   Upload, Shortlink, CleanupExpired, FileHelper
│   ├── Filament/                   # Admin panel
│   │   ├── Resources/              #   User, Note, Tag, Transaction, File, Metadata, ApiKey
│   │   └── Widgets/                #   StatsOverview, RecentNotes, RecentTransactions
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/                # JSON API endpoints
│   │   │   │   ├── AuthController
│   │   │   │   ├── NoteController
│   │   │   │   ├── FinanceController
│   │   │   │   ├── TagController
│   │   │   │   ├── FileController
│   │   │   │   ├── DrawingController
│   │   │   │   ├── SpotifyController
│   │   │   │   ├── TempUploadController
│   │   │   │   └── HealthController
│   │   │   ├── Web/                # Inertia page controllers
│   │   │   │   ├── NoteController
│   │   │   │   ├── FinanceController
│   │   │   │   ├── TagController
│   │   │   │   ├── DrawingController
│   │   │   │   ├── ApiKeyController
│   │   │   │   ├── BackupController
│   │   │   │   ├── TempUploadController
│   │   │   │   ├── FileShareController
│   │   │   │   ├── DashboardController
│   │   │   │   └── SummarizerController
│   │   │   ├── SpotifyController   # Web OAuth flow
│   │   │   └── Controller
│   │   └── Middleware/
│   │       ├── HandleAppearance
│   │       ├── HandleInertiaRequests
│   │       ├── AuthOrApiKey
│   │       ├── IsAdmin
│   │       └── OptionalAuth
│   ├── Models/                     # Eloquent models (ULID primary keys)
│   │   ├── User, Role
│   │   ├── Note, Tag, TaggableRelation
│   │   ├── Transaction
│   │   ├── File, Drawing
│   │   ├── Metadata
│   │   └── ApiKey
│   ├── Providers/
│   │   ├── AppServiceProvider
│   │   ├── AdminPanelProvider      # Filament panel config
│   │   └── FortifyServiceProvider  # Auth customization
│   └── Services/
│       ├── SpotifyService          # Spotify OAuth + API + auto-refresh
│       └── SummarizerService       # AI summarization via 9router gateway
├── routes/
│   ├── api.php                     # API endpoints (JSON)
│   ├── web.php                     # Web routes (Inertia)
│   └── settings.php                # Settings routes
├── resources/
│   ├── js/                         # Vue 3 frontend
│   │   ├── pages/                  # Inertia pages (mirrors web routes)
│   │   ├── components/ui/          # shadcn-vue components (Reka UI)
│   │   └── routes.ts               # Wayfinder-generated route functions
│   └── css/
│       └── app.css                 # Tailwind CSS v4 + @theme tokens
├── database/migrations/            # Schema definitions
├── docker-compose.yml              # Dev environment
├── docker-compose.prod.yml         # Production environment
└── mayo                            # Docker-aware artisan wrapper
```

## Database Schema

### Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `users` | User accounts | ULID id, email, password, two_factor_secret, is_admin |
| `roles` | User roles | ULID id, name |
| `notes` | Content notes | ULID id, title, content, link, summarize, is_public, soft deletes |
| `tags` | Taxonomy tags | ULID id, name, slug |
| `taggable_relations` | Polymorphic pivot | tag_id, taggable_id, taggable_type |
| `transactions` | Finance records | ULID id, type (income/expense), amount, description, category, soft deletes |
| `files` | File attachments | ULID id, path, mime_type, size, related_type, related_id |
| `drawings` | Excalidraw drawings | ULID id, title, data (JSON), is_public |
| `metadata` | Key-value store | key, value (Spotify tokens, settings) |
| `short_links` | Personal short links | uuid id, slug (unique, lowercase), destination_url, title, is_active, expires_at, clicks_count, last_clicked_at |
| `short_link_clicks` | One row per visit | uuid id, short_link_id (cascade), clicked_at, referrer_host/url, country, device_type, browser, os, is_bot, visitor_hash (no raw IP), query_string |
| `api_keys` | API authentication | ULID id, name, key_hash, abilities, last_used_at |
| `personal_access_tokens` | Sanctum tokens | tokenable_type, tokenable_id, token, abilities |
| `cache` | Application cache | key, value, expiration |
| `jobs` | Queue jobs | queue, payload, attempts |

### Key Design Decisions
- **ULID strings** as primary keys (not auto-incrementing integers) — sortable, unique across tables
- **Soft deletes** on Notes and Transactions — trash/restore pattern
- **Polymorphic relations** for tags (`taggable_relations`) and files (`related_type` + `related_id`)
- **Metadata table** as flexible key-value store — avoids schema changes for simple settings

## Authentication & Authorization

### Auth Methods

```
┌──────────────────────────────────────────────────────┐
│                    Request                            │
└──────────────────────┬───────────────────────────────┘
                       │
              ┌────────▼────────┐
              │  Which guard?    │
              └───┬─────────┬───┘
                  │         │
         ┌────────▼──┐  ┌───▼──────────┐
         │  Session   │  │  API Key /   │
         │  (Fortify) │  │  Sanctum     │
         └────┬──────┘  └───┬──────────┘
              │              │
              └──────┬───────┘
                     ▼
              ┌─────────────┐
              │ Authenticated│
              └──────┬──────┘
                     │
              ┌──────▼──────┐
              │  Is Admin?   │
              │ is_admin=true│
              └─────────────┘
```

### Middleware Stack

| Middleware | Purpose | Applied To |
|---|---|---|
| `auth` | Require session authentication | Web routes (Inertia pages) |
| `auth.sanctum` | Require Sanctum token | API token endpoints |
| `auth.orApiKey` | Session OR API key/Sanctum token | Protected API endpoints |
| `auth.optional` | Optional auth (guests allowed, extra access if authenticated) | Public note listing |
| `IsAdmin` | Require admin user | Spotify admin, Temp Upload admin |
| `HandleAppearance` | Theme/appearance persistence | All web requests |
| `HandleInertiaRequests` | Inertia.js SSR middleware | All web requests |

### Fortify Configuration
- Headless authentication (no built-in UI)
- Custom actions in `app/Actions/Fortify/`
- 2FA/TOTP support
- Password confirmation timeout: 3 hours

## Actions Pattern

The core architectural pattern. Controllers are thin delegates; Actions contain all business logic.

```
Controller (thin)
  │
  ├── Validates request
  ├── Calls Action
  │     │
  │     ├── Business logic
  │     ├── Model queries
  │     ├── Service calls
  │     └── Returns result
  │
  └── Returns response (JSON or Inertia redirect)
```

### Action Inventory

**Note** (`app/Actions/Note/`):
- `CreateNote`, `UpdateNote`, `GetNotes`, `GetNote`
- `DeleteNote`, `RestoreNote`, `PermanentlyDeleteNote`
- `CheckLink`, `RegenerateNoteSummarize`

**Finance** (`app/Actions/Finance/`):
- `CreateTransaction`, `UpdateTransaction`, `GetTransactions`
- `DeleteTransaction`, `RestoreTransaction`
- `GetSummary`, `RecalculateFinanceSummary`

**Tag** (`app/Actions/Tag/`):
- `CreateTag`, `UpdateTag`, `DeleteTag`
- `GetTag`, `GetTags`

**Backup** (`app/Actions/Backup/`):
- `CreateBackup`, `RestoreBackup`, `DeleteBackup`
- `ListBackups`, `AutoBackupSetting`

**ShortLink** (`app/Actions/ShortLink/`):
- `CreateShortLink`, `UpdateShortLink`, `ToggleShortLink`, `DeleteShortLink`
- `ResolveShortLink`, `RecordShortLinkClick`, `BuildDestinationUrl`, `GetShortLinkStats`
- Visitor parsing (UA, bot flag, Cloudflare IP/country, hashed visitor) lives in `app/Support/ShortLink/VisitorContext.php`

**TempUpload** (`app/Actions/TempUpload/`):
- `UploadFile`, `CreateShortlink`, `GetShortlink`
- `CleanupExpired`, `FileHelper`

## Services

### SpotifyService
- OAuth 2.0 flow with automatic token refresh
- Fetches currently playing track from Spotify API
- SSE streaming for real-time updates (`GET /api/spotify/stream`)
- Tokens stored in `metadata` table
- Market: Indonesia (ID)

### SummarizerService
- AI-powered content summarization via **9router gateway** (self-hosted LLM router)
- URL content extraction: Jina Reader called directly (keyless), falling back to a direct HTML fetch; 9router web fetch only when `NINEROUTER_FETCH_MODEL` is set
- Summaries generated by the 9router LLM (`NINEROUTER_LLM_MODEL`, default `ollama/glm-5.3-flash`) with `stream: false` — streamed Ollama requests fail and trip 9router's provider cooldown
- Handles large content with chunking
- Integrated with Notes for link summarization
- Regeneratable summaries

## API Architecture

### Route Groups

```
/api
├── [Public]
│   ├── GET  /health                     # Health check
│   ├── POST /login                      # Authentication
│   ├── GET  /spotify/token              # Spotify access token
│   └── /temp-upload/*                   # File sharing (24h expiry)
│
├── [OptionalAuth]  ← guests OK, auth = more access
│   ├── GET  /notes                      # List notes (public visible)
│   └── GET  /notes/{note}              # View note (public or owned)
│
└── [auth.orApiKey]  ← session OR API key required
    ├── POST /logout                     # Logout
    ├── GET  /me                         # Current user
    ├── /notes/*                         # Full CRUD + restore + summarize
    ├── /finance/*                       # CRUD + summary + recalculate
    ├── /tags/*                          # Full apiResource
    ├── /files/*                         # Upload, show, delete
    ├── /drawings/*                      # CRUD + toggle public
    └── /links/*                         # Short links CRUD + toggle + stats (admin only)
```

The public short link redirect `GET /s/{slug}` is **not** under `/api`: it lives in the `edge` YALR group (`config/routes.php`), which has no middleware at all so anonymous visitors never get a session, cookie or CSRF token. It answers 302 with `Cache-Control: no-store` and records the click. `fariz.dev/s/*` reaches it through a Cloudflare Redirect Rule — see `docs/shortlinks-cloudflare.md`.

### External App Authentication Flow
```
External App (fariz.dev)
  │
  ├── 1. POST /api/login (email + password)
  │     └── Returns Bearer token
  │
  ├── 2. Store token in localStorage
  │
  ├── 3. Subsequent requests:
  │     Authorization: Bearer <token>
  │     └── OR: X-API-Key: <api_key>
  │
  └── 4. 401/403 → auto-logout, redirect to login
```

## Docker Infrastructure

### Development (`docker-compose.yml`)

| Service | Image | Purpose |
|---|---|---|
| `app` | PHP 8.2 + Xdebug | Laravel application |
| `mysql` | MySQL 8.0 | Database with persistent storage |

- Timezone: Asia/Jakarta
- `mayo` script auto-detects environment from `.env` APP_ENV
- Volume mounts for hot-reload development

### Production (`docker-compose.prod.yml`)
- Optimized for production deployment
- Laravel Octane for high-performance serving

## File Storage

```
┌────────────────┐     ┌────────────────────┐
│  Upload Request │────▶│  FileController     │
│  (API or Web)   │     │  / TempUpload       │
└────────────────┘     └─────────┬──────────┘
                                 │
                                 ▼
                       ┌────────────────────┐
                       │  S3 (Flysystem)    │
                       │  AWS S3 Adapter    │
                       └─────────┬──────────┘
                                 │
                    ┌────────────┼────────────┐
                    ▼            ▼            ▼
              ┌──────────┐ ┌──────────┐ ┌──────────┐
              │  Files    │ │ Backups  │ │ Temp     │
              │  (polymorphic)│ (AWS_BACKUP_*)│ (24h expiry)│
              └──────────┘ └──────────┘ └──────────┘
                                 │
                                 ▼
                       ┌────────────────────┐
                       │  Presigned URLs    │
                       │  FileHelper::      │
                       │  attachPresigned   │
                       └────────────────────┘
```

- **Main storage**: S3 via Flysystem
- **Backup storage**: Separate S3 config (`AWS_BACKUP_*` env vars)
- **Presigned URLs**: Generated by `FileHelper::attachPresignedUrls()` for secure file access
- **Temp uploads**: 24-hour expiry with automatic cleanup

## Frontend Architecture (Inertia.js)

### Request Flow

```
Browser Request
  │
  ├── First load → Full HTML + Vue app bootstrap
  │
  └── Subsequent → Inertia XHR → JSON props → Vue re-render
```

### Page → Route Mapping

| Inertia Page | Web Route | Feature |
|---|---|---|
| `Home.vue` | `/` | Landing page (public) |
| `Dashboard.vue` | `/dashboard` | Dashboard overview |
| `notes/*.vue` | `/notes/*` | Notes CRUD |
| `finance/*.vue` | `/finance/*` | Finance tracker |
| `tags/*.vue` | `/tags/*` | Tags CRUD |
| `backups/*` | `/backups/*` | Backup management |
| `api-keys/*` | `/api-keys/*` | API key management |
| `settings/*` | `/settings/*` | App settings |
| `links/index.vue` | `/links` | Short links + click analytics (admin) |
| `temp-upload/*` | `/temp-upload/*` | Temp file uploads |
| `file-share/*` | `/files/{code}` | Public file sharing |
| `summarizer/*` | `/summarizer/*` | AI Summarizer |
| `excalidraw/*` | `/excalidraw/*` | Whiteboard drawings |
| `Spotify.vue` | `/spotify` | Spotify OAuth |

### Component Library
- **shadcn-vue** (22 component families): Button, Card, Dialog, Sheet, Input, Select, Dropdown Menu, Navigation Menu, Alert, Badge, Avatar, Breadcrumb, Checkbox, Switch, Separator, Label, Tooltip, Skeleton, Spinner, Collapsible, Input OTP, Sidebar
- **Reka UI** primitives for accessibility
- **Tailwind CSS v4** with `@theme inline` tokens
- **CVA** (`class-variance-authority`) for variant-based styling
- **`cn()` utility** (`clsx` + `tailwind-merge`) for class composition
