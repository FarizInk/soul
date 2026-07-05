# Design: Lenis + transitions.dev across Soul & farizink

- **Date:** 2026-07-04
- **Status:** Approved (brainstormed)
- **Owner:** fariz
- **Affects:** `soul` (Laravel 12 + Vue 3 + Inertia.js) and `farizink.github.io` (Svelte 5 SPA)

## 1. Goals

Adopt two things across **both** frontends:

1. **Lenis** — smooth inerti scrolling (`lenis` npm package, core class).
2. **transitions.dev** — Jakub Antalik's collection of reusable CSS transition patterns (cards, modals, dropdowns, panels, page transitions), built on the **View Transitions API**. It is a *pattern collection*, not a runtime library.

Both apps should feel polished and consistent: smooth scroll everywhere, animated route changes, and tasteful enter/exit motion on the core UI primitives.

## 2. Key decisions

| Decision | Choice | Notes |
|---|---|---|
| Scope | **Full adoption** | Lenis + page transitions + card/modal/dropdown/panel patterns in both apps. |
| Activation / gating | **Always-on, except reduced-motion** | Only `prefers-reduced-motion: reduce` falls back to native behavior. Not gated on Soul's `fancy` perf-mode; not disabled on touch. |
| Sequencing | **farizink first → Soul** | farizink is the proving ground (custom router, no SSR, static site); Soul reuses the same CSS vocabulary. |
| Soul page transitions | **Upgrade Inertia v2 → v3** | v3 ships native View Transitions. Avoids fragile manual VT hooks on v2. |
| farizink page transitions | **True View Transitions** | The custom router owns the DOM swap, so `document.startViewTransition(cb)` wraps it cleanly. |

## 3. Shared foundation (same shape in each app)

Each app gets a small, self-contained "motion layer". The CSS class vocabulary is identical across apps so the two feel consistent.

### 3.1 Reduced-motion guard
- A `prefersReducedMotion()` helper: query `matchMedia('(prefers-reduced-motion: reduce)')` once at init, and re-query on its `change` event.
- When reduced: **skip Lenis init** (native scroll) and **skip `document.startViewTransition`** (direct swap).
- CSS belt-and-braces: `@media (prefers-reduced-motion: reduce) { ::view-transition-group(*), ::view-transition-old(*), ::view-transition-new(*) { animation: none !important; } }`.

### 3.2 transitions.dev CSS vocabulary
- One CSS module per app: `src/lib/motion.css` (farizink) / `resources/css/motion.css` (Soul), imported after the main stylesheet.
- Defines utility classes: `.tv-card`, `.tv-modal`, `.tv-dropdown`, `.tv-panel` (enter/exit keyframes) and the page-transition `::view-transition-old(root|page)` / `::view-transition-new(root|page)` keyframes (crossfade + subtle rise/clip).
- These are the single source of truth for the motion look; components opt in by adding a class.

### 3.3 Lenis singleton
- Core `lenis` package only — **no React/Vue wrapper dependency**. Full control, SSR-safe.
- farizink: `src/lib/lenis.ts` — exports `lenis` (lazy singleton), `initLenis()`, `destroyLenis()`, and convenience `scrollTo()`, `stop()`, `start()`.
- Soul: `resources/js/composables/useLenis.ts` — same surface as a Vue composable, client-only init.
- Default config: `{ lerp: 0.1, smoothWheel: true }` (native touch scroll left as-is by Lenis default). RAF loop via `requestAnimationFrame`.

## 4. Phase 1 — farizink (Svelte 5)

### 4.1 Lenis
- `App.svelte` `onMount`: `initLenis()` (guard reduced-motion). Start RAF loop. `onDestroy`: `destroyLenis()`.
- `ScrollToTop.svelte`: replace `window.scrollTo({ behavior: 'smooth' })` with `lenis.scrollTo(0)`; drive `showScrollTop` from Lenis's `scroll` event instead of the native `scroll` listener.

### 4.2 Modal / scroll-lock interplay
- `components/Modal.svelte`: in the open `$effect`, call `lenis.stop()`; in cleanup, `lenis.start()` — **alongside** the existing `preventBodyScroll()`/`restoreBodyScroll()` body-lock. Nested-modal stack logic in `lib/modalScroll.ts` stays unchanged; Lenis stop/start is idempotent across the stack (guard so the *first* open stops and the *last* close starts).

### 4.3 Page transitions (true VT)
- `lib/router.ts` `navigate()`: when `document.startViewTransition` exists and motion is allowed, wrap `pushState + handleLocationChange` inside `document.startViewTransition(cb)`; otherwise call directly. `popstate` (back/forward) uses the same wrapper.
- The VT callback must resolve only **after** Svelte has flushed the new route's DOM (so the browser snapshots the new state, not the old one) — `cb` returns a promise that awaits Svelte's `tick()`. This is the one correctness subtlety for true VT here; the plan will pin the exact flush handling.
- `Router.svelte`: the page container gets `view-transition-name: page` so the transition is scoped to page content (not the fixed nav/footer/chrome).

### 4.4 Pattern application
- **Modal**: `Modal.svelte` is the single chokepoint (Login, Note, NoteDetail, Tag, DeletedNotes, NotesFilter all render through it) — apply `.tv-modal`.
- **Card**: `NoteCard.svelte` + tool/Home cards — `.tv-card` (hover lift + list enter stagger).
- **Dropdown**: `CommandPalette.svelte` + nav menus — `.tv-dropdown` (scale-from-origin).
- **Panel**: any side sheet / detail-as-panel — `.tv-panel` (slide-in).
- Tool pages (34) are touched only via the shared `ToolLayout.svelte` wrapper, not individually.

## 5. Phase 2 — Soul (Vue 3 + Inertia)

### 5.1 Milestone 0 — Inertia v2 → v3 upgrade (gated prerequisite)
Must be verified working **before** any motion code is added.

Steps:
- `npm install @inertiajs/vue3@^3` (current latest 3.6.0).
- `composer require inertiajs/inertia-laravel:^3.0`.
- Republish config: `php artisan vendor:publish --provider="Inertia\ServiceProvider" --force`; re-apply any local customizations (the `testing` block is restructured into `pages`).
- `php artisan view:clear` (`@inertia` Blade output changed).

Grep-fix items (verify each via repo search before assuming none apply):
- Event renames: `router.on('invalid'` → `'httpException'`; `router.on('exception'` → `'networkError'`.
- `router.cancel()` → `router.cancelAll()`.
- Blade root template: `inertia>` attribute → `data-inertia>` (e.g. `<title inertia>`).
- PHP `Inertia::lazy(...)` → `Inertia::optional(...)`.
- Confirm `progress: { color }` config in `app.ts` still valid in v3 (it is — only the named `hideProgress`/`revealProgress` *exports* were removed).
- Confirm `ssr.ts` / `build:ssr` still boot; adopt the optional `@inertiajs/vite` plugin only if it simplifies SSR (not required).

**Verify gate:** app boots, login/auth works, a CRUD form (finance transaction modal) submits, navigation works, SSR renders. Only then proceed to Milestone 1.

### 5.2 Milestone 1 — motion
- **Lenis**: `useLenis` composable, init in `app.ts` `setup()` client-only. On `router.on('navigate')` → `lenis.scrollTo(0, { immediate: true })` to reset scroll.
- **Modals**: reka-ui / headlessui Dialog open/close hooks call `lenis.stop()` / `lenis.start()` (coordinate with their own scroll-lock).
- **Page transitions**: enable Inertia v3 native View Transitions; scope with `view-transition-name: page` on the main content slot in `layouts/app/AppSidebarLayout.vue` (the `max-w-6xl` slot), **not** the fixed sidebar/header chrome.
- **Pattern application**:
  - **Card**: note cards, finance transaction rows, dashboard stat cards → `.tv-card`.
  - **Modal**: finance transaction create/edit modal + reka Dialogs → `.tv-modal`.
  - **Dropdown**: reka DropdownMenus (sidebar, row action menus) → `.tv-dropdown`.
  - **Panel**: reka Sheets / Dialogs used as side panels → `.tv-panel`.

## 6. Lenis interplay rules (both apps)

- **Window only**: Lenis wraps the window by default; inner `overflow-y-auto` containers (modal bodies, code blocks, Excalidraw) keep native scroll. Do not enable Lenis on inner containers.
- **Overlays**: `lenis.stop()` on any modal/panel/sheet open; `lenis.start()` on close. Idempotent across nested overlays.
- **Navigation**: reset to top on route change (farizink: in the VT callback; Soul: `navigate` event).
- **SSR**: all motion init guarded to client-only (`typeof window !== 'undefined'` / `onMounted`).
- **Reduced motion**: no Lenis, no VT — direct swap, native scroll.

## 7. Risks & verification

| Risk | Mitigation |
|---|---|
| Inertia v3 upgrade breaks the working app | Isolated as Milestone 0 with its own verify-gate before any motion code. |
| VT flicker on fixed/sticky chrome (sidebar, nav) | Scope `view-transition-name` to main content only, never the chrome. |
| Lenis + scroll-locked overlays fights the existing body-lock | Lenis `stop/start` layered on top of body-lock; idempotent. |
| Motion init runs during SSR | All init client-guarded. |
| Bundle / type regressions | `npm run build`, `svelte-check` / `vue-tsc`, and lint must pass per app. |

Per-app manual smoke: navigate several routes, open/close a modal, scroll + scroll-to-top, toggle dark mode, exercise a CRUD form.

## 8. Out of scope (YAGNI)

- Shared-element / "hero" morphs (card → editor). v3 makes this easy later; not now.
- Disabling Lenis on touch (chose always-on A; revisit only if it feels off).
- Editing the 34 farizink tool internals beyond `ToolLayout.svelte`.
- Adopting `@inertiajs/vite` plugin unless it clearly simplifies SSR.

## 9. References

- Lenis: https://github.com/darkroomengineering/lenis
- transitions.dev: https://transitions.dev / https://github.com/Jakubantalik/transitions.dev
- Inertia v3 upgrade guide: https://inertiajs.com/docs/v3/getting-started/upgrade-guide
- Inertia v3 View Transitions: https://inertiajs.com/docs/v3/the-basics/view-transitions
- View Transitions API (MDN): https://developer.mozilla.org/en-US/docs/Web/API/View_Transition_API
