# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Soul** is a Laravel 12 + Vue 3 personal platform using Inertia.js v2. It serves as:

1. **Hub Backend API** — central backend serving multiple external applications via REST API + API keys
2. **Admin Panel** — Filament v3 admin dashboard at `/filament` for monitoring and personal management
3. **Personal Web App** — Inertia.js web interface with Notes, Finance, Drawings, Tags, Backups, and more

The philosophy: one Laravel instance for all personal needs — no need to deploy separate Laravel apps for each use case.

### Connected Applications

| Application | Type | URL | Description |
|---|---|---|---|
| **farizink.github.io** | Svelte 5 frontend | fariz.dev | Personal portfolio website, consumes Soul API for Notes, Finance, Files, Spotify activity |

API consumers authenticate via API keys (`auth.orApiKey` middleware) or Sanctum tokens.

## Development Commands

### Backend (PHP/Laravel)
- `composer dev` - Start development server with Vite, queue worker, and logs in parallel
- `composer test` - Run Pint linting and Pest tests
- `composer lint` - Run Laravel Pint code formatter
- `./mayo artisan <command>` - Run artisan commands (Docker-aware wrapper script)

### Frontend (Node/Vue)
- `npm run dev` - Start Vite dev server (port 5172)
- `npm run build` - Build for production
- `npm run build:ssr` - Build with SSR
- `npm run lint` - Run ESLint
- `npm run format` - Run Prettier

### Testing
- Tests use **Pest 4** (not PHPUnit)
- Run single test: `./mayo artisan test --filter <testName>`
- Test file: `phpunit.xml` - uses SQLite in-memory for testing

### Docker
- Development: `docker-compose.yml`
- Production: `docker-compose.prod.yml`
- The `mayo` script automatically detects environment from `.env` APP_ENV

## Architecture

### Actions Pattern
Business logic is organized in `app/Actions/` by domain:
- `app/Actions/Note/` - Note CRUD operations, soft deletes, file helpers
- `app/Actions/Tag/` - Tag CRUD operations
- `app/Actions/Finance/` - Transaction CRUD, summaries, recalculation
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
- Routes defined in `routes/api.php` and `routes/web.php`

### Models
- `User`, `Role` - Authentication and authorization
- `Note` - Content notes with soft deletes, AI summarization
- `Tag`, `TaggableRelation` - Polymorphic tagging system
- `Transaction` - Personal finance tracking (income/expenses)
- `File` - Polymorphic file attachments
- `Drawing` - Excalidraw whiteboard drawings (public/private)
- `Metadata` - Key-value store (Spotify tokens, settings)
- `ApiKey` - API key management for external consumers

All models use ULID strings as primary keys (not auto-incrementing).

### Polymorphic Relations
- **Tags**: Many-to-many polymorphic via `TaggableRelation` pivot
- **Files**: One-to-many polymorphic (`related_type`, `related_id`)

### API Authentication
- **Session auth** — for web interface (Fortify)
- **API keys** — for external apps (`auth.orApiKey` middleware)
- **Sanctum tokens** — for API token auth
- **OptionalAuth** — public endpoints that grant extra access when authenticated
- Middleware: `auth`, `auth:sanctum`, `IsAdmin`, `OptionalAuth`, `auth.orApiKey`

### Frontend
- **Inertia.js v2** with Vue 3 + TypeScript
- **Wayfinder** generates type-safe route functions at `resources/js/routes.ts`
- Import routes: `import { route } from '@/routes'`
- Pages in `resources/js/pages/` mirror Laravel routes:
  - `Home.vue`, `Dashboard.vue`, `Welcome.vue`, `Spotify.vue`
  - `notes/`, `finance/`, `tags/`, `settings/`
  - `api-keys/`, `auth/`, `backups/`
  - `temp-upload/`, `file-share/`, `summarizer/`
- Components use shadcn-vue style (Reka UI primitives in `resources/js/components/ui/`)

### Styling
- **Tailwind CSS v4** with Vite plugin
- `class-variance-authority` for component variants
- `tailwind-merge` for conditional classes
- `clsx` for utilities

### Key Features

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
- Summary aggregation and recalculation endpoints
- Both API (`/api/finance/*`) and web interface (`/finance`)

#### AI Summarizer
- Web interface at `/summarizer`
- Note summarization with regeneration support

#### Backup System
- Database and file backup management
- S3 backup storage with separate config (AWS_BACKUP_* env vars)
- Download and restore capabilities

#### Temp Upload / File Sharing
- Public file uploads with 24h expiry
- Shortlink generation for easy sharing
- Public file share page at `/files/{code}`

### Filament Admin Panel
- **Filament v3** admin panel at `/filament`
- Access restricted to admin users only (`is_admin = true`)
- User model implements `FilamentUser` interface with `canAccessPanel()` method
- Resources in `app/Filament/Resources/`:
  - UserResource, NoteResource, TagResource, TransactionResource, FileResource, MetadataResource, ApiKeyResource
- Widgets in `app/Filament/Widgets/`:
  - StatsOverview (dashboard stats), RecentNotes, RecentTransactions
- Panel provider: `app/Providers/AdminPanelProvider.php`
- After modifying Filament resources: `php artisan filament:upgrade`

## File Storage
- S3 via Flysystem AWS S3 adapter
- Presigned URLs generated in `FileHelper::attachPresignedUrls()`
- Separate backup S3 configuration (AWS_BACKUP_* env vars)

## Documentation

- **ARCHITECTURE.md** — Full system architecture: diagrams, database schema, auth flow, middleware stack, API route groups, Docker infrastructure, file storage flow
- **DESIGN.md** — UI/UX design system: shadcn-vue component library, color tokens, button variants, layout patterns, dark mode conventions
- **AGENTS.md** — Agent-friendly instructions (Codex, Copilot, Cursor): quick reference, architecture summary, conventions checklist
