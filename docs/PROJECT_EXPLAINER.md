# Soul — Project Visual Explainer

This document is the visual companion to `CLAUDE.md`. It explains the Soul
platform through Mermaid diagrams plus short narrative, so contributors and
agents can orient themselves quickly before touching code.

Soul is a single Laravel 13 application that doubles as:

1. A **Hub Backend API** consumed by external apps (notably the
   `farizink.github.io` Svelte frontend at `fariz.dev`).
2. A **Filament v5 admin panel** at `/filament` for monitoring and personal
   management.
3. A **personal web app** built with Inertia.js v3 + Vue 3 + TypeScript for
   Notes, Finance, Drawings, Tags, Backups, and more.

> Stack note: the project declares `laravel/framework ^13.0`,
> `filament/filament ^5.0`, and `inertiajs/inertia-laravel ^3.0`. Earlier
> docs that mention Laravel 12 / Filament v3 / Inertia v2 are stale.

---

## 1. High-Level System Architecture

Soul is one Laravel process serving three surfaces. External apps talk to the
JSON API, admins use Filament, and the owner uses the Inertia web app. Business
logic lives in Action classes, with Services and Jobs handling integrations and
background work.

```mermaid
graph TD
    subgraph Clients["Clients"]
        Ext["farizink.github.io<br/>Svelte 5 frontend<br/>(fariz.dev)"]
        Browser["Personal Browser<br/>(Inertia web app)"]
        Admin["Admin Browser<br/>(Filament panel)"]
    end

    subgraph Laravel["Soul — Laravel 13 Application"]
        Routing["Routing Layer<br/>YALR class routes<br/>config/routes.php"]
        MW["Middleware Stack<br/>auth, auth.optional,<br/>auth.orApiKey, IsAdmin (class)"]
        Controllers["Controllers<br/>Api/ and Web/"]
        Actions["Actions<br/>Note, Tag, Finance,<br/>Backup, TempUpload, Fortify"]
        Services["Services<br/>SpotifyService,<br/>SummarizerService"]
        Jobs["Jobs / Queue<br/>SummarizeLinkJob,<br/>RecalculateFinanceSummaryJob"]
        Models["Models<br/>Eloquent ORM"]
        Filament["Filament v5 Panel<br/>/filament"]
    end

    subgraph Storage["Storage & External"]
        DB[("MySQL / SQLite<br/>database")]
        S3[("S3<br/>files + backups")]
        Spotify["Spotify Web API"]
        Router9["9router Gateway<br/>(AI summarization)"]
    end

    Ext -->|API key / Sanctum| Routing
    Browser -->|Session| Routing
    Admin -->|Session + is_admin| Filament

    Routing --> MW
    MW --> Controllers
    Filament --> Models
    Controllers --> Actions
    Actions --> Models
    Actions --> Services
    Actions --> Jobs
    Services --> Router9
    Services --> Spotify
    Models --> DB
    Jobs --> Services
    Actions --> S3
    Filament --> Actions
```

**Reading the diagram**

- Every request — API, web, or admin — enters through the same YALR routing
  layer and middleware stack before reaching a controller or Filament.
- Controllers stay thin and delegate to Action classes grouped by domain under
  `app/Actions/`.
- Cross-cutting integrations (Spotify, AI summarization) live in
  `app/Services/` and are driven by queued jobs in `app/Jobs/`.
- Persistent state flows through Eloquent models backed by MySQL in production
  and SQLite in tests. Domain models (Note, Tag, Transaction, File, Metadata,
  Drawing) use ULID/UUID string keys; User, ApiKey, and the TaggableRelation
  pivot use auto-incrementing integer keys.

---

## 2. Request Lifecycle Flow

This sequence shows what happens for a typical authenticated request, e.g. the
external frontend fetching notes via `GET /api/notes` with a bearer token.

```mermaid
sequenceDiagram
    autonumber
    participant Client as Client (App/Browser)
    participant Route as Router (YALR)
    participant MW as Middleware
    participant Ctrl as Controller
    participant Act as Action
    participant Model as Model / Service
    participant DB as Database
    participant Queue as Queue Worker

    Client->>Route: HTTP request + bearer token
    Route->>Route: Match BaseRoute class<br/>(app/Http/Routes)
    Route->>MW: Dispatch through middleware stack
    MW->>MW: Resolve auth (session / Sanctum / API key)
    alt Unauthenticated on protected route
        MW-->>Client: 401 JSON error
    end
    MW->>Ctrl: Pass authenticated request
    Ctrl->>Act: Delegate to domain Action
    Act->>Model: Query or mutate via Model / Service
    Model->>DB: SQL read / write
    DB-->>Model: Rows affected / returned
    opt Background work needed
        Act->>Queue: Dispatch Job (e.g. SummarizeLinkJob)
        Queue-->>Act: Job accepted
    end
    Model-->>Act: Domain result
    Act-->>Ctrl: DTO / array / Model
    Ctrl-->>Client: JSON response (API)<br/>or Inertia payload (Web)
```

**Key points**

- Routing is class-based via Dentro YALR. Each `BaseRoute` subclass in
  `app/Http/Routes/` calls `$this->router->...` inside `register()` to define
  its endpoints; `config/routes.php` wires the classes into the `web` and
  `api` groups.
- Middleware resolves identity once: session cookie for the web app, Sanctum
  token or `sk_live_` API key for API consumers.
- Controllers never touch the database directly — they hand off to Actions,
  which own the business rules and model interactions.
- Long-running work (AI summarization, finance summary recalculation) is pushed
  to the queue so the HTTP response returns immediately.

---

## 3. Routing Configuration Flow

Soul uses **Dentro YALR** (Yet Another Laravel Router) for class-based route
registration. The canonical place to add or edit routes is
`app/Http/Routes/*.php`, not `routes/web.php` or `routes/api.php`.

```mermaid
graph TD
    Boot["Laravel Boot<br/>bootstrap/app.php"]
    Config["config/routes.php<br/>web + api groups"]
    WebGroup["web group<br/>middleware: web"]
    ApiGroup["api group<br/>middleware: api<br/>prefix: /api"]

    subgraph WebRoutes["app/Http/Routes (web)"]
        WHome["WebHomeRoute<br/>GET /"]
        WNote["WebNoteRoute<br/>/notes/*"]
        WFin["WebFinanceRoute<br/>/finance"]
        WTag["WebTagRoute<br/>/tags"]
        WDraw["WebDrawingRoute<br/>/excalidraw"]
        WBack["WebBackupRoute<br/>/backups"]
        WSum["WebSummarizerRoute<br/>/summarizer"]
        WSet["WebSettingsRoute<br/>/settings"]
        WDash["WebDashboardRoute<br/>/dashboard"]
        WOther["WebSpotifyRoute<br/>WebTempUploadRoute<br/>WebFileShareRoute"]
        ADraw["ApiDrawingRoute<br/>/api/drawings/*<br/>(registered in web group)"]
    end

    subgraph ApiRoutes["app/Http/Routes (api)"]
        AHealth["ApiHealthRoute<br/>GET /api/up"]
        AAuth["ApiAuthRoute<br/>/api/auth/*"]
        ANote["ApiNoteRoute<br/>/api/notes/*"]
        AFin["ApiFinanceRoute<br/>/api/finance/*"]
        ATag["ApiTagRoute<br/>/api/tags/*"]
        AFile["ApiFileRoute<br/>/api/files/*"]
        ASpot["ApiSpotifyRoute<br/>/api/spotify/*"]
        ATmp["ApiTempUploadRoute<br/>/api/temp-uploads"]
    end

    Ctrls["Controllers<br/>app/Http/Controllers/Api & Web"]
    Way["Wayfinder<br/>resources/js/routes.ts<br/>(generated HMR)"]
    Pages["Vue Pages<br/>resources/js/pages"]

    Boot --> Config
    Config --> WebGroup
    Config --> ApiGroup
    WebGroup --> WebRoutes
    ApiGroup --> ApiRoutes
    WebRoutes --> Ctrls
    ApiRoutes --> Ctrls
    WebRoutes -.->|named routes| Way
    Way --> Pages
```

**Editing rules**

- Add a route by editing (or creating) the relevant `BaseRoute` subclass in
  `app/Http/Routes/`. Register new route classes in `config/routes.php` under
  the `web` or `api` array. Note that a route class's name does not dictate its
  group: `ApiDrawingRoute` is registered under the `web` group (it shares the
  `web` middleware stack with the other web routes even though it serves
  `/api/drawings/*`), so always confirm placement in `config/routes.php`.
- Public endpoints use `auth.optional` (grants extra access when a token is
  present). Protected endpoints use `auth.orApiKey` (requires session, Sanctum
  token, or API key). Admin-only routes additionally use the `IsAdmin`
  middleware or rely on Filament's `canAccessPanel()`.
- Named routes are picked up by **Wayfinder**, which regenerates
  `resources/js/routes.ts` via Vite HMR so the Vue pages can call type-safe
  route helpers.

---

## 4. Authentication Flowchart

Soul supports several identity mechanisms depending on the surface. The
middleware picks the right one per route group.

```mermaid
flowchart TD
    Req(["Incoming Request"])
    CheckSession{"Session cookie<br/>valid?"}
    HasBearer{"Bearer token<br/>present?"}

    subgraph TokenResolve["Resolve bearer token"]
        Sanctum{"Sanctum<br/>PersonalAccessToken<br/>valid?"}
        ApiKey{"ApiKey<br/>sk_live_...<br/>found & not revoked?"}
    end

    Protected{"Route protected?"}
    Optional{"Route uses auth.optional?"}
    Admin{"Admin / Filament route?"}
    IsAdmin{"user.is_admin == true?"}

    GuestContinue(["Continue as guest"])
    AuthUser(["Authenticated user"])
    Deny(["401 Unauthorized"])
    Forbid(["403 Forbidden"])
    FilamentOK(["Filament panel access"])

    Req --> CheckSession
    CheckSession -->|yes| AuthUser
    CheckSession -->|no| HasBearer
    HasBearer -->|no| Protected
    HasBearer -->|yes| TokenResolve
    TokenResolve --> Sanctum
    Sanctum -->|yes| AuthUser
    Sanctum -->|no| ApiKey
    ApiKey -->|yes| AuthUser
    ApiKey -->|no| Protected

    Protected -->|auth / auth.orApiKey| Deny
    Protected -->|public endpoint| Optional
    Optional -->|yes| GuestContinue
    Optional -->|no| Admin
    Admin -->|yes| IsAdmin
    IsAdmin -->|yes| FilamentOK
    IsAdmin -->|no| Forbid
```

**How the middleware maps to this flow**

- `auth` — Laravel's default session guard; redirects or 401s if no session.
- `auth.optional` (`OptionalAuth`) — attempts Sanctum/API-key resolution only
  if a bearer token is present, otherwise lets the request through as a guest.
  Used by public Note/Spotify endpoints to grant extra access to authenticated
  consumers.
- `auth.orApiKey` (`AuthOrApiKey`) — requires a session, Sanctum token, or
  valid `sk_live_` API key; returns 401 otherwise. Used by protected API
  endpoints.
- `IsAdmin` — checks `user.is_admin`; returns 403 for non-admins. Filament
  additionally enforces `User::canAccessPanel()`, which returns `$is_admin`.
- API keys are SHA-256 hashed at rest; `ApiKey::findByKey()` hashes the
  incoming plaintext before lookup and ignores revoked keys.

---

## 5. Database / Data Relations ERD

Domain models (`Note`, `Tag`, `Transaction`, `File`, `Metadata`, `Drawing`)
use ULID/UUID string primary keys. `User` and `ApiKey` use auto-incrementing
integer keys, and `TaggableRelation` is an auto-incrementing integer pivot.
`Note`, `Tag`, and `Transaction` use soft deletes.

```mermaid
classDiagram
    class User {
        +bigint id
        +string name
        +string email
        +string password
        +bool is_admin
        +string role ("admin" | "user")
        +datetime email_verified_at
        +datetime two_factor_confirmed_at
    }

    class Note {
        +string id
        +string name
        +string link
        +text link_summarize
        +text description
        +bool is_public
        +bool is_favorite
        +bool is_pinned
        +datetime deleted_at
    }

    class Transaction {
        +string id
        +string type
        +bigint amount
        +string description
        +datetime transaction_date
        +datetime deleted_at
    }

    class Tag {
        +string id
        +string tag
        +string name
        +string color
        +datetime deleted_at
    }

    class TaggableRelation {
        +int id
        +string tag_id
        +string related_type
        +string related_id
        +datetime created_at
    }

    class File {
        +string id
        +string original_name
        +string filename
        +string mime_type
        +int size
        +string s3_key
        +string related_type
        +string related_id
        +json metadata
    }

    class Drawing {
        +uuid id
        +bigint user_id
        +string title
        +json data
        +string thumbnail
        +bool is_public
    }

    class Metadata {
        +string id
        +string name
        +json data
    }

    class ApiKey {
        +bigint id
        +bigint user_id
        +string name
        +string key
        +string key_prefix
        +datetime last_used_at
        +datetime revoked_at
    }

    User "1" --> "0..*" ApiKey : owns
    User "1" --> "0..*" Drawing : creates

    Note "1" --> "0..*" TaggableRelation : related_id / related_type=note
    Transaction "1" --> "0..*" TaggableRelation : related_id / related_type=transaction
    Tag "1" --> "0..*" TaggableRelation : tag_id

    Note "1" --> "0..*" File : related_type=note
    Metadata "1" --> "0..*" File : related_type=metadata
```

**Relationship notes**

- **Polymorphic tagging** — `TaggableRelation` is the pivot. `related_type`
  discriminates the owner (`note`, `transaction`, etc.) and `related_id`
  points at the owner's string key. `Tag::notes()` and
  `Tag::transactions()` filter on `related_type` so a single pivot table
  serves every taggable model.
- **Polymorphic files** — `File` attaches to any owner via `related_type` /
  `related_id`. `Note::files()` scopes to `related_type = 'note'`; `File::note()`
  and `File::metadataRecord()` provide the inverse helpers.
- **Metadata** is a generic key-value store (the `data` JSON column) used for
  Spotify tokens and app settings; `Metadata::createOrUpdate()` is the helper
  to upsert by name.
- **API keys** are stored as a SHA-256 hash of the plaintext `sk_live_...`
  value; the plaintext is only shown once at creation time.

---

## 6. Feature Change Checklist

When adding or changing a feature, use this checklist to make sure every layer
is updated consistently.

| Change type | Where to edit | Notes |
|---|---|---|
| **New API endpoint** | `app/Http/Routes/Api*Route.php` (or a new `BaseRoute` subclass registered in `config/routes.php`) → `app/Http/Controllers/Api/*Controller.php` → `app/Actions/<Domain>/` | Pick `auth.optional`, `auth.orApiKey`, or `auth` per the visibility rules in section 4. Keep controllers thin. |
| **New web page** | `app/Http/Routes/Web*Route.php` → `app/Http/Controllers/Web/*Controller.php` → `resources/js/pages/**.vue` | Render Inertia from the controller; Wayfinder regenerates route helpers automatically via Vite HMR. The public home page renders `Index`, not `Home`. |
| **New domain model** | `app/Models/*.php` + `database/migrations/*` + optional `app/Filament/Resources/*` | Use a string ULID/UUID primary key (`$incrementing = false`, `$keyType = 'string'`). Add `HasFactory` + factory for tests. |
| **New taggable entity** | Add the model, then add a `related_type` filter helper on `Tag` (e.g. `Tag::events()`) and a `tags()` relation on the model using `taggable_relations`. | Reuse `TaggableRelation`; do not create a second pivot. |
| **New file attachment** | Attach via `File::create([... 'related_type' => '<model>', 'related_id' => $id])` and add a scoped relation on the owner. | Presigned S3 URLs come from `FileHelper::attachPresignedUrls()`. |
| **Background work** | Create a Job in `app/Jobs/` and dispatch it from an Action. Ensure the `soul-app-1` queue worker (supervisord) is running in production. | `composer dev` runs a host queue listener for local dev only. |
| **External integration** | Add a Service in `app/Services/` and call it from an Action or Job. | Spotify and 9router summarization already follow this pattern. |
| **Admin panel CRUD** | Add or update a resource in `app/Filament/Resources/` and run `php artisan filament:upgrade`. | Panel access is gated by `User::canAccessPanel()` returning `$is_admin`. |
| **Frontend route helper** | Named routes flow into `resources/js/routes.ts` via Wayfinder. Import with `import { route } from '@/routes'`. | Do not hand-write URLs in Vue pages. |
| **Tests** | `tests/Feature/` and `tests/Unit/` using Pest 4. Run `composer test` (Pint lint + Pest) or `./mayo artisan test --filter <Name>`. | Test DB is SQLite in-memory via `phpunit.xml`. |
| **Stale-doc check** | After editing, grep for "Laravel 12", "Filament v3", "Inertia v2", `routes/web.php`, `routes/api.php`, or `Home.vue` as primary references — these are stale. | Correct values: Laravel 13, Filament 5, Inertia 3, YALR routes, `Index.vue`. |
