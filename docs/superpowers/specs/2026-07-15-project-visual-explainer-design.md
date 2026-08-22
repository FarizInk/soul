# Soul Project Documentation and Visual Explainer Design

## Goal

Refresh the project-facing Claude instructions and create a visual explainer based on the actual repository state, without relying on the existing `CLAUDE.md` as a source of truth.

The deliverables are:

1. An updated `CLAUDE.md` that reflects the current architecture and conventions.
2. A new `docs/PROJECT_EXPLAINER.md` that explains the project visually with Mermaid diagrams and concise narrative.

## Source of Truth

Use source code and supporting docs other than `CLAUDE.md` as the basis for changes:

- `composer.json` and `package.json` for stack and commands.
- `config/routes.php` and `app/Http/Routes/*.php` for the routing model.
- `bootstrap/app.php` and providers for middleware/application bootstrapping.
- `app/Actions`, `app/Http/Controllers`, `app/Models`, `app/Services`, and `app/Jobs` for backend architecture.
- `resources/js/pages`, `resources/js/layouts`, components, and generated route directories for frontend architecture.
- `database/migrations` and tests for domain behavior.
- Existing non-CLAUDE documentation (`ARCHITECTURE.md`, `DESIGN.md`, `AGENTS.md`) only as secondary context, verified against source where possible.

## Key Corrections to Make

The refreshed documentation should explicitly correct stale assumptions:

- The project currently declares Laravel Framework `^13.0`, not Laravel 12.
- Filament is declared as `^5.0`, not v3.
- Inertia Laravel is declared as `^3.0`; the frontend remains Vue 3 + TypeScript.
- Routing is centralized through Dentro YALR class-based routes in `app/Http/Routes/*.php`, wired by `config/routes.php`.
- `routes/web.php` and `routes/api.php` exist but should not be presented as the primary route-editing location.
- The public home route renders `Index`, not `Home`.
- Notes include recent behavior such as pinning, link summarization status, manual summarization for private notes, and queued public-note summarization.
- Summarization depends on the `SummarizeLinkJob` queue path and `SummarizerService` using the 9router gateway.

## `CLAUDE.md` Structure

Update `CLAUDE.md` into an agent-friendly guide with these sections:

1. Project overview.
2. Current stack and package versions.
3. Development, linting, build, and test commands.
4. Routing architecture and the YALR rule.
5. Backend architecture: Actions, Controllers, Services, Jobs, Middleware, Models.
6. Domain modules: Notes, Tags, Finance, Files, Drawings, Spotify, Summarizer, Backups, Temp Upload, API Keys.
7. Authentication and authorization: Fortify/session auth, Sanctum, API keys, optional auth, admin access.
8. Frontend architecture: Inertia, Vue pages, layouts, Wayfinder/generated routes, UI components, Tailwind v4.
9. Storage, queues, and external services.
10. Testing and verification expectations.
11. Agent conventions and gotchas.

The file should stay practical: enough detail for agents to work safely, but not a full architecture essay.

## Visual Explainer Structure

Create `docs/PROJECT_EXPLAINER.md` as a visual companion suitable for Claude Code visual explainer workflows. It should include Mermaid diagrams plus short explanations:

1. High-level architecture: external apps, API, Inertia app, Filament, Actions, Models, MySQL/S3, external services.
2. Request flow: browser/API request through routes, middleware, controller, action, model/service, response.
3. Routing flow: YALR config → route classes → controllers → generated frontend route helpers.
4. Authentication flow: public, optional auth, session, Sanctum/API key, admin.
5. Domain map: core modules and where their code lives.
6. Data relationship sketch: users, notes, tags, files, transactions, drawings, metadata, API keys.
7. Feature-change guide: where to edit when adding backend, frontend, API, tests, or docs changes.

## Constraints

- Do not rely on `CLAUDE.md` as a fact source while updating it.
- Keep documentation aligned with the current code, not aspirational architecture.
- Avoid unrelated refactors or source-code changes.
- Do not commit unless explicitly requested by the user; repository instructions forbid commits without explicit request.

## Verification

After editing:

- Check the generated documentation for stale references to Laravel 12, Filament v3, primary `routes/web.php`/`routes/api.php` routing, or `Home.vue` as the home page.
- Confirm Mermaid code blocks are syntactically coherent enough for standard Mermaid renderers.
- Review `CLAUDE.md` and `docs/PROJECT_EXPLAINER.md` for contradictions with the inspected source files.

## Out of Scope

- Changing application source behavior.
- Updating dependencies.
- Generating screenshots or browser-hosted interactive pages unless a concrete visual-explainer command becomes available.
- Committing changes without explicit user instruction.
