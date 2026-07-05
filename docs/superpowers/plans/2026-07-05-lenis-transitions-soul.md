# Lenis + transitions.dev — Soul (Phase 2) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add Lenis smooth-scrolling + View Transitions page transitions + reduced-motion handling to the Soul app (Laravel 12 + Vue 3 + Inertia.js), and fix a pre-existing modal scroll-lock gap. Soul already has `tw-animate-css`, so modal/dropdown/sheet enter-exit motion already exists — this plan adds only the *missing* pieces.

**Architecture:** Two milestones. **Milestone 0** upgrades Inertia v2→v3 (gated — must be green before any motion code). **Milestone 1** adds a small motion layer: `lib/motion.ts` (reduced-motion guard), `composables/useLenis.ts` (Lenis attached to the app's **inner scroll div** — *not* the window, via `[data-scroll-root]`), and `css/motion.css` (`.tv-page`, `.tv-card`, page-transition keyframes). Inertia v3's native View Transitions are enabled globally; reka `Dialog`/`Sheet` watch their `open` prop to `stopLenis`/`startLenis` (which also fixes the fact that reka's body scroll-lock is a no-op here because the app scrolls an inner div, not the body).

**Tech Stack:** Laravel 12, Inertia.js v3 (`@inertiajs/vue3@^3` + `inertiajs/inertia-laravel:^3`), Vue 3, reka-ui, Tailwind 4, `lenis`. Verification = `npm run build`, `npm run build:ssr`, `composer test` (Pest), plus a manual smoke (this is visual/runtime work — no JS unit-test runner exists; Pest covers backend).

**Git:** Unlike farizink, Soul is **read-write git**. Commit at each milestone gate. Branch: `feat/lenis-transitions-dev` (already holds the spec + farizink plan).

**Environment:** Composer/npm run on the host. Artisan/PHP run via the Docker wrapper `./mayo artisan <cmd>` (per `CLAUDE.md`). If Docker is not running, the runtime/artisan steps (vendor:publish, view:clear, composer test, smoke) must be run by the user — flag this rather than guessing.

**Decision A (from spec):** Motion is **always-on**, gated ONLY by `prefers-reduced-motion`. Do NOT gate on the existing `usePerformanceMode`/`perf-mode` toggle (leave it for its current purpose).

---

## File Structure

**Milestone 0 — modify:**
- `package.json` — `@inertiajs/vue3` → `^3`, add `axios` (direct dep; 3 pages import it and currently get it transitively from Inertia v2).
- `composer.json` — `inertiajs/inertia-laravel` → `^3`.
- `config/inertia.php` — republish (v3 restructures `testing`→`pages`); re-apply `ssr` settings.
- `resources/views/app.blade.php` — `<title inertia>` → `<title data-inertia>`.

**Milestone 1 — create:**
- `resources/js/lib/motion.ts` — `prefersReducedMotion()`, `motionAllowed()`.
- `resources/js/composables/useLenis.ts` — Lenis singleton on `[data-scroll-root]`, RAF loop, reference-counted `stopLenis`/`startLenis`, Inertia `navigate` scroll-reset.
- `resources/css/motion.css` — `.tv-page`, `.tv-card`, `::view-transition-old/new(page)` keyframes, reduced-motion overrides.

**Milestone 1 — modify:**
- `resources/js/app.ts` — import `motion.css`; import `motionAllowed`; add `visitOptions` (global VT).
- `resources/js/components/AppSidebar.vue` — `data-scroll-root` on the scroll div; call `useLenis()`.
- `resources/js/layouts/app/AppSidebarLayout.vue` — `tv-page` on the content wrapper.
- `resources/js/components/ui/dialog/Dialog.vue` — `watch(open)` → stop/start Lenis.
- `resources/js/components/ui/sheet/Sheet.vue` — `watch(open)` → stop/start Lenis.
- `resources/js/pages/notes/index.vue`, `resources/js/pages/finance/index.vue`, `resources/js/pages/Dashboard.vue` — add `tv-card` to cards.

---

# Milestone 0 — Inertia v2 → v3 upgrade (GATED PREREQUISITE)

> **Do not start Milestone 1 until Milestone 0's gate (Task 0.5) passes.**

Soul has NO `router.on(...)` calls, NO `router.cancel()`, NO `Inertia::lazy()` — so those v3 breaking changes don't apply. The only required code changes are: the dependency bumps, the config republish, and ONE Blade attribute. `axios` must be added as a direct dependency (it's imported by `pages/{tags,finance,backups}/index.vue` but only exists today as a transitive dep of Inertia v2, which v3 removes).

## Task 0.1: Upgrade JS dependencies

**Files:** Modify `package.json`

- [ ] **Step 1: Install Inertia v3 + add axios as a direct dep**

Run (from repo root `/home/tungau/projects/fariz/soul`):
```bash
npm install @inertiajs/vue3@^3 axios
```
Expected: `@inertiajs/vue3` moves to `^3.x` in `dependencies`; `axios` added to `dependencies`. (If the registry is unreachable, report BLOCKED with the error.)

- [ ] **Step 2: Verify the frontend still type-checks/builds against v3**

Run:
```bash
npm run build
```
Expected: build may reveal v3 type/shape changes. If it fails on `app.ts`/`ssr.ts` (e.g. `createInertiaApp` options, `createServer` cluster option), NOTE the errors but do not fix yet — Task 0.5 covers verification; only fix here if it's an obvious import-path change. Record the actual output.

- [ ] **Step 3: Commit**

```bash
git add package.json package-lock.json
git commit -m "chore(deps): upgrade @inertiajs/vue3 to v3, add axios as direct dep"
```

## Task 0.2: Upgrade the Laravel Inertia adapter

**Files:** Modify `composer.json`

- [ ] **Step 1: Require Inertia v3**

Run:
```bash
composer require inertiajs/inertia-laravel:^3.0
```
Expected: resolves and installs. Laravel 12 + PHP 8.2+ satisfy v3 requirements. If composer reports a PHP/version conflict, report BLOCKED with the error.

- [ ] **Step 2: Commit**

```bash
git add composer.json composer.lock
git commit -m "chore(deps): upgrade inertiajs/inertia-laravel to v3"
```

## Task 0.3: Republish Inertia config + re-apply customisations

**Files:** Modify `config/inertia.php`

v3 restructures the config: the `testing` block's `page_paths`/`page_extensions` move under a new `pages` key; `testing` keeps only `ensure_pages_exist`. Republishing overwrites the file, so the existing `ssr.enabled`/`ssr.url` customisations must be re-applied.

- [ ] **Step 1: Republish the config (Docker)**

Run:
```bash
./mayo artisan vendor:publish --provider="Inertia\ServiceProvider" --force
```
Expected: `config/inertia.php` rewritten to the v3 structure. (If Docker isn't running, report BLOCKED — the user must run this.)

- [ ] **Step 2: Re-apply the SSR settings**

Open `config/inertia.php`. Ensure the `ssr` block matches the previous custom values (the republished default may differ):
```php
    'ssr' => [
        'enabled' => true,
        'url' => 'http://127.0.0.1:13714',
    ],
```

- [ ] **Step 3: Confirm `pages.paths` includes the pages dir**

In the same file, the new `pages` block should contain:
```php
    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [resource_path('js/pages')],
        'extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],
```
(If the republish already produced this, leave it. The key requirement: `paths` includes `resource_path('js/pages')`.)

- [ ] **Step 4: Clear cached views (Blade `@inertia` output changed in v3)**

Run:
```bash
./mayo artisan view:clear
```

- [ ] **Step 5: Commit**

```bash
git add config/inertia.php
git commit -m "chore(inertia): republish v3 config, restore ssr settings"
```

## Task 0.4: Blade — `inertia` attribute → `data-inertia`

**Files:** Modify `resources/views/app.blade.php:33`

- [ ] **Step 1: Rename the attribute**

Change line 33 from:
```blade
        <title inertia>{{ config('app.name', 'Laravel') }}</title>
```
to:
```blade
        <title data-inertia>{{ config('app.name', 'Laravel') }}</title>
```
(This is the only `inertia>` attribute in the codebase — verified by grep.)

- [ ] **Step 2: Commit**

```bash
git add resources/views/app.blade.php
git commit -m "fix(blade): rename inertia attr to data-inertia for Inertia v3"
```

## Task 0.5: GATE — verify Milestone 0 before any motion work

**This is the hard gate. Milestone 1 must not start until ALL of these pass.**

- [ ] **Step 1: Frontend build + SSR build**

Run:
```bash
npm run build && npm run build:ssr
```
Expected: BOTH succeed. If `ssr.ts` fails on the `{ cluster: true }` option or `createServer` shape (v3 changed SSR), fix `resources/js/ssr.ts` per the v3 `@inertiajs/vue3/server` API (the `createServer(pageResolver, options?)` signature; `cluster` may have moved or been removed — consult the installed types). Re-run until green.

- [ ] **Step 2: Backend tests**

Run:
```bash
composer test
```
Expected: Pest tests pass (Pint lint + Pest). If Docker is needed and unavailable, run `./mayo artisan test` instead, or report that the user must run it.

- [ ] **Step 3: Manual smoke (requires the stack running — `composer dev` or Docker)**

With the app running:
- Home/Dashboard loads without errors (check the browser console + Laravel log).
- Login flow works.
- Navigate between pages (Notes, Finance, Tags).
- Open the **finance create/edit modal**, submit a transaction — it should still save (this exercises `axios` + `router.reload`).
- If anything is broken, FIX it before Milestone 1. If it's an env issue (Docker not running), hand to the user to smoke and confirm.

- [ ] **Step 4: Commit any Milestone-0 fixups**, then proceed to Milestone 1.

---

# Milestone 1 — Motion (Lenis + View Transitions + scroll-lock + reduced-motion)

## Task 1.1: Create `resources/js/lib/motion.ts`

**Files:** Create `resources/js/lib/motion.ts`

- [ ] **Step 1: Write the file**

```ts
/* Reduced-motion guard. Decision A: motion is always-on except for reduced-motion. */

let reducedMotion = false;
if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
  const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
  reducedMotion = mq.matches;
  mq.addEventListener('change', (e) => {
    reducedMotion = e.matches;
  });
}

export function prefersReducedMotion(): boolean {
  return reducedMotion;
}

/** True when Lenis + View Transitions should run. */
export function motionAllowed(): boolean {
  return !reducedMotion;
}
```

- [ ] **Step 2: Type-check**

Run:
```bash
npm run build
```
Expected: builds with no errors from this file.

- [ ] **Step 3: Commit**

```bash
git add resources/js/lib/motion.ts
git commit -m "feat(motion): add reduced-motion guard"
```

## Task 1.2: Create `resources/js/composables/useLenis.ts`

**Files:** Create `resources/js/composables/useLenis.ts`

Lenis attaches to the app's **inner scroll div** (marked `data-scroll-root` in Task 1.4) — NOT the window, because Soul's layout scrolls `<div class="flex-1 overflow-auto">` inside a `flex h-screen` shell.

The Inertia `navigate` event fires only on real navigations (not partial reloads like the finance modal's `router.reload`), so resetting scroll there won't jar the user mid-form.

- [ ] **Step 1: Write the file**

```ts
import { onMounted, onUnmounted } from 'vue';
import Lenis from 'lenis';
import { router } from '@inertiajs/vue3';
import { motionAllowed } from '@/lib/motion';

let lenisInstance: Lenis | null = null;
let rafId: number | null = null;
// Reference count so nested overlays (dialog + sheet) resume only when all close.
let stopDepth = 0;

function raf(time: number): void {
  lenisInstance?.raf(time);
  rafId = requestAnimationFrame(raf);
}

/**
 * Initialise Lenis on the app scroll root ([data-scroll-root]). Call once from
 * the persistent layout component (AppSidebar). Client-only; no-op under
 * reduced-motion (Decision A).
 */
export function useLenis(): void {
  onMounted(() => {
    if (typeof window === 'undefined') return;
    if (lenisInstance) return;
    if (!motionAllowed()) return;

    const root = document.querySelector<HTMLElement>('[data-scroll-root]');
    if (!root) return;

    lenisInstance = new Lenis({
      wrapper: root,
      content: root,
      lerp: 0.1,
      smoothWheel: true,
    });
    rafId = requestAnimationFrame(raf);
  });

  onUnmounted(() => {
    if (rafId !== null) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
    lenisInstance?.destroy();
    lenisInstance = null;
    stopDepth = 0;
  });
}

// Reset scroll to top on real Inertia navigations (registered once at import).
if (typeof window !== 'undefined') {
  router.on('navigate', () => {
    lenisInstance?.scrollTo(0, { immediate: true });
  });
}

export function getLenis(): Lenis | null {
  return lenisInstance;
}

/** Pause background scrolling while an overlay is open. Safe to nest. */
export function stopLenis(): void {
  if (!lenisInstance) return;
  stopDepth += 1;
  lenisInstance.stop();
}

/** Resume background scrolling when the last overlay closes. Safe to nest. */
export function startLenis(): void {
  if (!lenisInstance) return;
  stopDepth = Math.max(0, stopDepth - 1);
  if (stopDepth === 0) lenisInstance.start();
}
```

- [ ] **Step 2: Type-check**

Run:
```bash
npm run build
```
Expected: builds clean. (If `router.on('navigate', ...)` or the `Lenis` `wrapper`/`content` types complain, adjust the cast but keep behavior. `navigate` is a valid Inertia event that fires only on real navigations — keep it, do NOT switch to `success`.)

- [ ] **Step 3: Commit**

```bash
git add resources/js/composables/useLenis.ts
git commit -m "feat(motion): add useLenis composable (scroll-root scoped)"
```

## Task 1.3: Create `resources/css/motion.css` + import it

**Files:** Create `resources/css/motion.css`; Modify `resources/js/app.ts`

- [ ] **Step 1: Write `resources/css/motion.css`**

```css
/* transitions.dev vocabulary for Soul. Imported after app.css. */

/* Page content snapshot target (View Transitions API) */
.tv-page {
  view-transition-name: page;
}

/* Page transition: old view exits up/fade, new view enters from below/fade */
::view-transition-old(page) {
  animation: tv-page-out 0.18s ease-in both;
}
::view-transition-new(page) {
  animation: tv-page-in 0.26s ease-out both;
}
@keyframes tv-page-out {
  to {
    opacity: 0;
    transform: translateY(-8px);
  }
}
@keyframes tv-page-in {
  from {
    opacity: 0;
    transform: translateY(12px);
  }
}

/* Card: snappy hover lift */
.tv-card {
  transition:
    transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
    box-shadow 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}
.tv-card:hover {
  transform: translateY(-4px);
}

/* Decision A: reduced-motion users get no motion at all */
@media (prefers-reduced-motion: reduce) {
  ::view-transition-old(page),
  ::view-transition-new(page) {
    animation: none;
  }
  .tv-card {
    transition: none;
  }
  .tv-card:hover {
    transform: none;
  }
}
```

- [ ] **Step 2: Import it in `resources/js/app.ts`**

`app.ts` currently begins:
```ts
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import '../css/app.css';
```
Add the motion stylesheet import **after** `app.css`:
```ts
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import '../css/app.css';
import '../css/motion.css';
```

- [ ] **Step 3: Verify build**

Run:
```bash
npm run build
```
Expected: succeeds.

- [ ] **Step 4: Commit**

```bash
git add resources/css/motion.css resources/js/app.ts
git commit -m "feat(motion): add motion.css vocabulary"
```

## Task 1.4: Wire Lenis to the scroll root — `resources/js/components/AppSidebar.vue`

**Files:** Modify `resources/js/components/AppSidebar.vue`

- [ ] **Step 1: Mark the scroll div**

At line 516, change:
```html
            <div class="flex-1 overflow-auto">
                <slot />
            </div>
```
to:
```html
            <div class="flex-1 overflow-auto" data-scroll-root>
                <slot />
            </div>
```

- [ ] **Step 2: Call `useLenis()` in the script setup**

In the `<script setup lang="ts">` block, add this import alongside the existing imports:
```ts
import { useLenis } from '@/composables/useLenis';
```
And call it (place near the other top-level setup statements, after the imports/composables are declared):
```ts
useLenis();
```

- [ ] **Step 3: Type-check**

Run:
```bash
npm run build
```
Expected: builds clean.

- [ ] **Step 4: Commit**

```bash
git add resources/js/components/AppSidebar.vue
git commit -m "feat(motion): attach Lenis to the app scroll root"
```

## Task 1.5: Enable Inertia v3 View Transitions globally — `resources/js/app.ts`

**Files:** Modify `resources/js/app.ts`

Inertia v3 supports a global `visitOptions` callback on `createInertiaApp` that runs before every visit. Set `viewTransition: true` there, gated on `motionAllowed()`.

- [ ] **Step 1: Import `motionAllowed`**

In `app.ts`, add:
```ts
import { motionAllowed } from '@/lib/motion';
```

- [ ] **Step 2: Add `visitOptions` to `createInertiaApp`**

The current call ends:
```ts
    progress: {
        color: '#4B5563',
    },
});
```
Add `visitOptions` after `progress`:
```ts
    progress: {
        color: '#4B5563',
    },
    visitOptions: () => ({
        viewTransition: motionAllowed(),
    }),
});
```

> **If `vue-tsc`/build errors on the `visitOptions` shape:** v3's exact `visitOptions` signature is briefly documented. The goal is to set `viewTransition: true` for every visit when motion is allowed. If the top-level `visitOptions` callback form above doesn't match the installed v3 types, consult `node_modules/@inertiajs/vue3/dist` types / the v3 "View Transitions" doc and use the documented form (e.g. it may live under a `defaults` key, or accept the visit context as an arg). Keep `viewTransition: motionAllowed()` as the payload. Do NOT remove the gate.

- [ ] **Step 3: Verify build**

Run:
```bash
npm run build
```
Expected: builds clean (this validates the `visitOptions` shape against the real v3 types).

- [ ] **Step 4: Commit**

```bash
git add resources/js/app.ts
git commit -m "feat(motion): enable Inertia v3 view transitions globally"
```

## Task 1.6: Scope the page transition — `resources/js/layouts/app/AppSidebarLayout.vue`

**Files:** Modify `resources/js/layouts/app/AppSidebarLayout.vue:19`

Assign `view-transition-name: page` to the **page content wrapper** (not the sticky header, not the sidebar) so the page morphs while the chrome stays put.

- [ ] **Step 1: Add the `tv-page` class**

Change line 19 from:
```vue
            <div class="mx-auto max-w-6xl p-6 sm:p-8">
```
to:
```vue
            <div class="tv-page mx-auto max-w-6xl p-6 sm:p-8">
```

- [ ] **Step 2: Verify build**

Run:
```bash
npm run build
```
Expected: builds clean.

- [ ] **Step 3: Commit**

```bash
git add resources/js/layouts/app/AppSidebarLayout.vue
git commit -m "feat(motion): scope view transition to page content"
```

## Task 1.7: Dialog/Sheet scroll-lock — `Dialog.vue` + `Sheet.vue`

**Files:** Modify `resources/js/components/ui/dialog/Dialog.vue`, `resources/js/components/ui/sheet/Sheet.vue`

reka-ui locks `document.body`, but Soul scrolls an inner div — so the lock is currently a no-op and the background scrolls behind open dialogs. Watching `open` and calling `stopLenis`/`startLenis` fixes this (Lenis controls the scroll div). Both `Dialog.vue` and `Sheet.vue` forward `open` from `DialogRootProps`, so the same edit applies to both. This covers every Dialog consumer (finance modal, tags, backups, DeleteUser, TwoFactor) and the mobile sidebar Sheet.

- [ ] **Step 1: Edit `Dialog.vue`**

Current script:
```ts
<script setup lang="ts">
import type { DialogRootEmits, DialogRootProps } from "reka-ui"
import { DialogRoot, useForwardPropsEmits } from "reka-ui"

const props = defineProps<DialogRootProps>()
const emits = defineEmits<DialogRootEmits>()

const forwarded = useForwardPropsEmits(props, emits)
</script>
```
Add the `watch` import, the Lenis import, and the watcher:
```ts
<script setup lang="ts">
import type { DialogRootEmits, DialogRootProps } from "reka-ui"
import { watch } from "vue"
import { DialogRoot, useForwardPropsEmits } from "reka-ui"
import { startLenis, stopLenis } from "@/composables/useLenis"

const props = defineProps<DialogRootProps>()
const emits = defineEmits<DialogRootEmits>()

const forwarded = useForwardPropsEmits(props, emits)

watch(
  () => props.open,
  (open) => {
    if (open) stopLenis();
    else startLenis();
  },
)
</script>
```

- [ ] **Step 2: Edit `Sheet.vue` identically**

Current script is the same shape (with `SheetRoot`-style forwarding — actually it also uses `DialogRoot`). Apply the SAME change — add `import { watch } from "vue"`, `import { startLenis, stopLenis } from "@/composables/useLenis"`, and the identical `watch(() => props.open, ...)`. (Sheet.vue wraps `DialogRoot` and forwards `open` the same way.)

- [ ] **Step 3: Type-check**

Run:
```bash
npm run build
```
Expected: builds clean.

- [ ] **Step 4: Commit**

```bash
git add resources/js/components/ui/dialog/Dialog.vue resources/js/components/ui/sheet/Sheet.vue
git commit -m "feat(motion): lock background scroll when dialog/sheet open"
```

## Task 1.8: Card hover-lift — notes / finance / dashboard

**Files:** Modify `resources/js/pages/notes/index.vue`, `resources/js/pages/finance/index.vue`, `resources/js/pages/Dashboard.vue`

Add the `tv-card` class to the card elements. (`.card-themed` already provides bg/border; `tv-card` adds the lift + smooth easing. The existing `transition-all duration-300` on some of these is fine — `tv-card` adds the `transform` it needs.)

- [ ] **Step 1: Notes cards** — `resources/js/pages/notes/index.vue`

Each note `<Link>` (around line 274) has `class="group card-themed hover:bg-themed-hover ... rounded-xl p-5 transition-all duration-300"`. Add `tv-card` right after `card-themed`:
```
class="group card-themed tv-card hover:bg-themed-hover ... rounded-xl p-5 transition-all duration-300"
```

- [ ] **Step 2: Finance rows + KPI tiles** — `resources/js/pages/finance/index.vue`

- Transaction rows (around line 245): `class="card-themed group flex items-center justify-between ... rounded-xl p-5"` → add `tv-card` after `card-themed`.
- The three KPI tiles (around line 206): each is `card-themed rounded-xl p-6 ...` → add `tv-card` after `card-themed`.

- [ ] **Step 3: Dashboard KPI cards** — `resources/js/pages/Dashboard.vue`

The Balance/Income/Expense tiles (around line 177): `card-themed rounded-xl p-5` (or `p-6`) → add `tv-card` after `card-themed`. (Apply to the top summary tiles; no need to touch every dashboard card — the headline KPIs are enough for this round.)

- [ ] **Step 4: Verify build**

Run:
```bash
npm run build
```
Expected: builds clean.

- [ ] **Step 5: Commit**

```bash
git add resources/js/pages/notes/index.vue resources/js/pages/finance/index.vue resources/js/pages/Dashboard.vue
git commit -m "feat(motion): add card hover-lift to notes, finance, dashboard"
```

## Task 1.9: GATE — verify Milestone 1

- [ ] **Step 1: Frontend + SSR build**

Run:
```bash
npm run build && npm run build:ssr
```
Expected: both succeed.

- [ ] **Step 2: Manual smoke (stack running)**

- Pages scroll with smooth inertia (Lenis on the inner div). Wheel-scroll the main content → smooth.
- Navigate Notes → Finance → Dashboard: page content crossfades with a subtle rise (View Transition); **sidebar and sticky header do NOT flicker/move**.
- Scroll down Notes, click a note → new page: scroll resets to top.
- Open the **finance create modal**: background does NOT scroll (scroll-lock works now); close it → scrolling resumes.
- Open the **mobile sidebar** (narrow viewport): background locked; close → resumes.
- **Submit a finance transaction**: page does NOT jump to top (the `router.reload` is a partial reload, not a navigation — `navigate` doesn't fire).
- Hover a notes card / finance row / dashboard tile → smooth lift.
- DevTools → Rendering → "Emulate prefers-reduced-motion: reduce" → reload → **all** motion stops (native scroll, no VT, no lift), and the app still works.

- [ ] **Step 3: Hand off for review**

If anything is off (especially Lenis-on-inner-div feel, or the `visitOptions` shape), note it. Otherwise the branch `feat/lenis-transitions-dev` is ready for review/merge.

---

## Final verification (whole feature)

- [ ] **Step 1:** `npm run build && npm run build:ssr && composer test` all green.
- [ ] **Step 2:** Both smoke checklists pass (Milestone 0 gate + Milestone 1 gate).
- [ ] **Step 3:** `git log --oneline` shows clean, well-scoped commits on `feat/lenis-transitions-dev`.
- [ ] **Step 4:** Use superpowers:finishing-a-development-branch to merge/PR.

## Known risks / verification-dependent items (flagged in tasks)
- **Lenis on a custom scroll div (`wrapper: root`)** — non-default config; must be confirmed visually (Task 1.9). If scroll feels wrong, try `content: root.firstElementChild`.
- **Inertia `visitOptions` shape** — briefly documented; type-check validates (Task 1.5).
- **`ssr.ts` `{ cluster: true }`** under v3 — build:ssr validates (Task 0.5).
- **`router.on('navigate', ...)`** — fires only on real navigations; smoke verifies finance-modal submit doesn't reset scroll (Task 1.9).
