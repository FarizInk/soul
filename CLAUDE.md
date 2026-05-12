# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Laravel 12 + Vue 3 application using Inertia.js v2. The app is a personal content management system ("soul") with Notes, Tags, and Spotify integration.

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

Controllers are thin - they delegate to Actions. Follow this pattern when adding new features.

### Controllers
- `app/Http/Controllers/Api/` - JSON API endpoints
- `app/Http/Controllers/Web/` - Inertia page controllers
- Routes defined in `routes/api.php` and `routes/web.php`

### Polymorphic Relations
- **Tags**: Many-to-many polymorphic via `TaggableRelation` pivot
- **Files**: One-to-many polymorphic (`related_type`, `related_id`)
- Models using ULID strings as primary keys (not auto-incrementing)

### Frontend
- **Inertia.js v2** with Vue 3 + TypeScript
- **Wayfinder** generates type-safe route functions at `resources/js/routes.ts`
- Import routes: `import { route } from '@/routes'`
- Pages in `resources/js/pages/` mirror Laravel routes
- Components use shadcn-vue style (Reka UI primitives in `resources/js/components/ui/`)

### Styling
- **Tailwind CSS v4** with Vite plugin
- `class-variance-authority` for component variants
- `tailwind-merge` for conditional classes
- `clsx` for utilities

### Auth
- Laravel Fortify (headless) - no built-in UI
- Sanctum for API tokens
- 2FA/TOTP support
- Middleware: `auth`, `auth:sanctum`, `IsAdmin`, `OptionalAuth`

### Spotify Integration
- OAuth flow with token refresh via `SpotifyService`
- SSE streaming endpoint: `GET /api/spotify/stream` (public)
- Tokens stored in `metadata` table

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
