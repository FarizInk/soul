# Lenis + transitions.dev — farizink (Phase 1) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add Lenis smooth-scrolling + View Transitions page transitions + transitions.dev modal/panel/card motion to `farizink.github.io` (Svelte 5 SPA), as the proving ground before Soul.

**Architecture:** A small per-app "motion layer": `lib/lenis.ts` (Lenis singleton, RAF loop, reference-counted stop/start), `lib/motion.ts` (reduced-motion guard + `withViewTransition` helper + Svelte transition recipes), and `lib/motion.css` (`.tv-card`, page-transition `::view-transition-*` keyframes, reduced-motion overrides). These plug into the existing custom router (`navigate`/`popstate`), `Modal.svelte`, the Navigation drawer, `ScrollToTop.svelte`, and `NoteCard.svelte`. The custom router owns its DOM swap, so `document.startViewTransition(cb)` wraps it cleanly (true old→new transition, not just a reveal).

**Tech Stack:** Svelte 5 (runes), TypeScript, Vite 7, Tailwind 4, `lenis` (npm). No test runner exists in this project; verification is `svelte-check` + `build` + `lint` + manual smoke (this is visual/behavioral work — fabricating CSS unit tests would be theater).

**CRITICAL — read-only git:** `farizink.github.io` has a **read-only git policy** (see its `CLAUDE.md`). **Do NOT run `git commit`/`git add`/`git push` in this repo.** Leave all changes for the user to commit. (The Soul repo, planned separately, is the only place the agent commits.)

**Working directory for all paths below:** `farizink.github.io/` (i.e. `/home/tungau/projects/fariz/soul/farizink.github.io/`).

---

## File Structure

**Create:**
- `src/lib/lenis.ts` — Lenis singleton: `initLenis`, `destroyLenis`, `getLenis`, `lenisScrollTo`, reference-counted `stopLenis`/`startLenis`. Client-only.
- `src/lib/motion.ts` — `prefersReducedMotion()`, `motionAllowed()`, `withViewTransition(swap)`, Svelte transition fns `tvModal`, `tvPanel`.
- `src/lib/motion.css` — `.tv-card`, `.tv-page { view-transition-name: page }`, page `::view-transition-old/new(page)` keyframes, reduced-motion overrides.

**Modify:**
- `package.json` — add `lenis` dependency.
- `src/main.ts` — import `lib/motion.css` after `app.css`.
- `src/App.svelte` — init/destroy Lenis on mount.
- `src/lib/router.ts` — wrap `navigate` + `popstate` in `withViewTransition`.
- `src/lib/Router.svelte` — wrap route output in `<div class="tv-page">`.
- `src/components/ScrollToTop.svelte` — drive from Lenis scroll event; `lenis.scrollTo(0)`.
- `src/components/Modal.svelte` — `stopLenis`/`startLenis` on open/close; swap `modernScale` → `tvModal`.
- `src/components/Navigation.svelte` — drawer `transition:fly` → `tvPanel`; `stopLenis`/`startLenis` on drawer open/close.
- `src/components/CommandPalette.svelte` — `stopLenis`/`startLenis` on open/close.
- `src/components/NoteCard.svelte` — add `.tv-card` (verify against existing `.card-hover`).

---

## Task 1: Add the `lenis` dependency

**Files:**
- Modify: `package.json`

- [ ] **Step 1: Install lenis**

Run (from `farizink.github.io/`):
```bash
npm install lenis
```
Expected: `lenis` added to `dependencies` in `package.json`. (If the project is managed with bun instead — `bun.lockb` is present — use `bun add lenis`; either is fine, just match the lockfile you normally update.)

- [ ] **Step 2: Verify it resolves**

Run:
```bash
node -e "import('lenis').then(m => console.log(typeof m.default))"
```
Expected: prints `function` (the `Lenis` class default export).

- [ ] **Step 3: Do NOT commit** (farizink read-only git policy).

---

## Task 2: Create `src/lib/motion.ts`

**Files:**
- Create: `src/lib/motion.ts`

- [ ] **Step 1: Write the file**

```ts
import { tick } from 'svelte';
import type { TransitionConfig } from 'svelte/transition';

/* ------------------------------------------------------------------ */
/* Reduced-motion guard (decision A: always-on, except reduced-motion) */
/* ------------------------------------------------------------------ */

let reducedMotion = false;
if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
  const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
  reducedMotion = mq.matches;
  // keep the flag live if the user changes their OS setting mid-session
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

/* ------------------------------------------------------------------ */
/* View Transitions helper                                             */
/* ------------------------------------------------------------------ */

type ViewTransitionDoc = Document & {
  startViewTransition?: (cb: () => Promise<void> | void) => {
    finished: Promise<void>;
  };
};

/**
 * Run a DOM-mutating callback inside a same-document View Transition when
 * the browser supports it and motion is allowed. The callback is awaited
 * (after a Svelte `tick()`) so the browser snapshots the NEW route DOM,
 * not the old one. Falls back to a direct swap otherwise.
 */
export function withViewTransition(swap: () => void | Promise<void>): void {
  const doc = document as ViewTransitionDoc;
  const canVT =
    typeof document !== 'undefined' &&
    typeof doc.startViewTransition === 'function' &&
    motionAllowed();

  if (!canVT) {
    void swap();
    return;
  }

  doc.startViewTransition(async () => {
    swap();
    await tick(); // let Svelte flush the new route's DOM before the snapshot
  });
}

/* ------------------------------------------------------------------ */
/* transitions.dev motion recipes (Svelte transition functions)        */
/* ------------------------------------------------------------------ */

// Snappy ease-out-back (transitions.dev-style "modal/panel" feel).
const tvEase = (t: number): number => {
  const c1 = 1.70158;
  const c3 = c1 + 1;
  return 1 + c3 * Math.pow(t - 1, 3) + c1 * Math.pow(t - 1, 2);
};

/** Modal: scale 0.96→1 + rise 8px + fade. Replaces the old `modernScale`. */
export function tvModal(
  _node: HTMLElement,
  { duration = 220 }: { duration?: number } = {},
): TransitionConfig {
  return {
    duration,
    easing: tvEase,
    css: (t: number) =>
      `opacity: ${t}; transform: scale(${0.96 + 0.04 * t}) translateY(${(1 - t) * 8}px);`,
  };
}

/** Panel / side sheet: slide in from the edge (default +320px = right edge) + fade. */
export function tvPanel(
  _node: HTMLElement,
  { duration = 260, x = 320 }: { duration?: number; x?: number } = {},
): TransitionConfig {
  return {
    duration,
    easing: tvEase,
    css: (t: number) => `opacity: ${t}; transform: translateX(${(1 - t) * x}px);`,
  };
}
```

- [ ] **Step 2: Type-check**

Run:
```bash
npm run check
```
Expected: PASS (no errors in `src/lib/motion.ts`). If `svelte/transition` `TransitionConfig` import errors, ensure `svelte` is resolvable (it is — it's in devDependencies).

- [ ] **Step 3: Do NOT commit.**

---

## Task 3: Create `src/lib/lenis.ts`

**Files:**
- Create: `src/lib/lenis.ts`

- [ ] **Step 1: Write the file**

```ts
import Lenis from 'lenis';
import { motionAllowed } from './motion';

let lenisInstance: Lenis | null = null;
let rafId: number | null = null;
// Reference count so nested overlays (modal + drawer) resume only when all close.
let stopDepth = 0;

/**
 * Create the global Lenis instance + start its RAF loop. Client-only.
 * No-op when the user prefers reduced motion (decision A).
 */
export function initLenis(): Lenis | null {
  if (typeof window === 'undefined') return null;
  if (lenisInstance) return lenisInstance;
  if (!motionAllowed()) return null; // reduced-motion → native scroll

  lenisInstance = new Lenis({
    lerp: 0.1,
    smoothWheel: true,
    // Touch left to native momentum scroll (Lenis default does not smooth touch).
  });

  const raf = (time: number): void => {
    lenisInstance?.raf(time);
    rafId = requestAnimationFrame(raf);
  };
  rafId = requestAnimationFrame(raf);

  return lenisInstance;
}

export function destroyLenis(): void {
  if (rafId !== null) {
    cancelAnimationFrame(rafId);
    rafId = null;
  }
  lenisInstance?.destroy();
  lenisInstance = null;
  stopDepth = 0;
}

export function getLenis(): Lenis | null {
  return lenisInstance;
}

export function lenisScrollTo(
  target: number | string | HTMLElement,
  opts?: Record<string, unknown>,
): void {
  lenisInstance?.scrollTo(target, opts);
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
npm run check
```
Expected: PASS. (`lenis` ships its own types; `import Lenis from 'lenis'` resolves to the class.)

- [ ] **Step 3: Do NOT commit.**

---

## Task 4: Create `src/lib/motion.css` and import it

**Files:**
- Create: `src/lib/motion.css`
- Modify: `src/main.ts`

- [ ] **Step 1: Write `src/lib/motion.css`**

```css
/* transitions.dev vocabulary for farizink. Imported after app.css. */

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

/* Card: snappy hover lift + shadow */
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

- [ ] **Step 2: Import it in `src/main.ts`**

Current `src/main.ts`:
```ts
import './app.css';
import { mount } from 'svelte';
import App from './App.svelte';
```

Change the import block to add the motion stylesheet **after** `app.css`:
```ts
import './app.css';
import './lib/motion.css';
import { mount } from 'svelte';
import App from './App.svelte';
```

- [ ] **Step 3: Verify build**

Run:
```bash
npm run build
```
Expected: build succeeds, no CSS/import errors.

- [ ] **Step 4: Do NOT commit.**

---

## Task 5: Init/destroy Lenis in `src/App.svelte`

**Files:**
- Modify: `src/App.svelte`

- [ ] **Step 1: Add imports**

In the `<script lang="ts">` block, add to the existing imports:
```ts
import { initLenis, destroyLenis } from './lib/lenis';
```

- [ ] **Step 2: Init in the router `onMount`, destroy on cleanup**

The second `onMount` in `App.svelte` currently reads:
```ts
onMount(() => {
  createRouter(routes);

  // Subscribe to router changes to track current path
  const unsubscribe = router.subscribe(routerState => {
    currentPath = routerState.currentPath;
  });

  return () => {
    unsubscribe();
  };
});
```

Replace it with (adds `initLenis()` at start and `destroyLenis()` in cleanup):
```ts
onMount(() => {
  initLenis();
  createRouter(routes);

  // Subscribe to router changes to track current path
  const unsubscribe = router.subscribe(routerState => {
    currentPath = routerState.currentPath;
  });

  return () => {
    unsubscribe();
    destroyLenis();
  };
});
```

- [ ] **Step 3: Type-check**

Run:
```bash
npm run check
```
Expected: PASS.

- [ ] **Step 4: Do NOT commit.**

---

## Task 6: View-Transition page navigation in `src/lib/router.ts`

**Files:**
- Modify: `src/lib/router.ts`

- [ ] **Step 1: Add imports**

At the top of `src/lib/router.ts`, add:
```ts
import { withViewTransition } from './motion';
import { getLenis } from './lenis';
```

- [ ] **Step 2: Wrap `navigate()` in a view transition + reset scroll to top**

Spec §6: reset scroll to top on forward navigation (so the new page starts at the top). We do it inside the swap, immediately, so the View Transition's NEW snapshot is captured at the top. (`popstate` is left alone in Step 3 so back/forward keeps browser scroll restoration.)

Current `navigate`:
```ts
// Navigate to a new path
export function navigate(path: string) {
  if (path !== getCurrentPath()) {
    window.history.pushState({}, '', path);
    handleLocationChange();
  }
}
```

Replace with:
```ts
// Reset scroll to the top of the new page (immediate — no animation).
function resetScroll(): void {
  const lenis = getLenis();
  if (lenis) {
    lenis.scrollTo(0, { immediate: true });
  } else {
    window.scrollTo(0, 0);
  }
}

// Navigate to a new path
export function navigate(path: string) {
  if (path === getCurrentPath()) return;

  const swap = () => {
    window.history.pushState({}, '', path);
    handleLocationChange();
    resetScroll();
  };

  withViewTransition(swap);
}
```

- [ ] **Step 3: Wrap `popstate` (back/forward) too**

Add a new `handlePopState` function just above `createRouter` (or anywhere at module scope after `handleLocationChange` is defined):
```ts
// Back/forward navigation — also wrapped in a view transition
function handlePopState() {
  withViewTransition(handleLocationChange);
}
```

Then in `createRouter`, change the popstate listener from:
```ts
  // Listen for browser navigation
  window.addEventListener('popstate', handleLocationChange);
```
to:
```ts
  // Listen for browser navigation
  window.addEventListener('popstate', handlePopState);
```

And update `destroyRouter` accordingly:
```ts
// Clean up function
export function destroyRouter() {
  window.removeEventListener('popstate', handlePopState);
}
```

> **Note:** The initial-load call to `handleLocationChange()` inside `createRouter` stays a direct call (no transition on first paint).

- [ ] **Step 4: Type-check**

Run:
```bash
npm run check
```
Expected: PASS.

- [ ] **Step 5: Do NOT commit.**

---

## Task 7: Scope the page transition in `src/lib/Router.svelte`

**Files:**
- Modify: `src/lib/Router.svelte`

- [ ] **Step 1: Wrap the route output in a `.tv-page` div**

Current template (lines ~23–96) begins:
```svelte
{#if routerState.currentRoute}
  {@const Component = routerState.currentRoute.component}
  <Component params={routerState.params} />
{:else}
  <div class="flex flex-col items-center justify-center min-h-[70vh] text-center px-4">
    ...
  </div>
{/if}
```

Wrap the whole `{#if}` output in a `<div class="tv-page">`:
```svelte
<div class="tv-page">
  {#if routerState.currentRoute}
    {@const Component = routerState.currentRoute.component}
    <Component params={routerState.params} />
  {:else}
    <div class="flex flex-col items-center justify-center min-h-[70vh] text-center px-4">
      ...404 content unchanged...
    </div>
  {/if}
</div>
```

(Only the wrapping `<div class="tv-page">` … `</div>` is added; the inner content is unchanged. `.tv-page { view-transition-name: page }` was defined in Task 4.)

- [ ] **Step 2: Type-check + build**

Run:
```bash
npm run check && npm run build
```
Expected: both PASS.

- [ ] **Step 3: Smoke-test the page transition**

Run `npm run dev`, open the site, click between Home ↔ Notes ↔ Tools. Expected: each navigation crossfades with a subtle rise (the `tv-page-out`/`tv-page-in` keyframes). Back/forward buttons should also transition. Fixed nav/footer should NOT flicker.

- [ ] **Step 4: Do NOT commit.**

---

## Task 8: Drive `ScrollToTop` from Lenis

**Files:**
- Modify: `src/components/ScrollToTop.svelte`

- [ ] **Step 1: Replace the whole `<script>` block**

Current script:
```ts
<script lang="ts">
  import { onMount } from 'svelte';
  import { ChevronUp } from '@lucide/svelte';

  let showScrollTop = $state(false);

  function scrollToTop() {
    window.scrollTo({
      top: 0,
      behavior: 'smooth'
    });
  }

  function handleScroll() {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
    showScrollTop = scrollTop > 300;
  }

  onMount(() => {
    window.addEventListener('scroll', handleScroll);

    return () => {
      window.removeEventListener('scroll', handleScroll);
    };
  });
</script>
```

Replace with:
```ts
<script lang="ts">
  import { onMount } from 'svelte';
  import { ChevronUp } from '@lucide/svelte';
  import { getLenis } from '../lib/lenis';

  let showScrollTop = $state(false);

  function scrollToTop() {
    const lenis = getLenis();
    if (lenis) {
      lenis.scrollTo(0, { duration: 0.8 });
    } else {
      // reduced-motion fallback (no Lenis instance)
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  function onScroll(scrollTop: number) {
    showScrollTop = scrollTop > 300;
  }

  onMount(() => {
    const lenis = getLenis();
    if (lenis) {
      // Lenis drives window scroll, so read its position from its 'scroll' event.
      lenis.on('scroll', (e: { scroll: number }) => onScroll(e.scroll));
      onScroll(lenis.scroll);
    } else {
      const handler = () =>
        onScroll(window.pageYOffset || document.documentElement.scrollTop);
      window.addEventListener('scroll', handler, { passive: true });
      handler();
      return () => window.removeEventListener('scroll', handler);
    }
  });
</script>
```

(The `<button>` markup in the template is unchanged.)

- [ ] **Step 2: Type-check**

Run:
```bash
npm run check
```
Expected: PASS. (If `lenis.on('scroll', …)` typing complains, cast the callback arg as shown — the inline `{ scroll: number }` type should satisfy it; if not, change to `(e: Lenis) => onScroll(e.scroll)` with `import type Lenis from 'lenis'`.)

- [ ] **Step 3: Smoke-test**

`npm run dev`: scroll down a long page → the scroll-to-top button appears → click → page glides to top via Lenis (not the instant native smooth-scroll). Confirm under reduced-motion (DevTools → Rendering → "Emulate CSS prefers-reduced-motion: reduce") the button still works via native scroll.

- [ ] **Step 4: Do NOT commit.**

---

## Task 9: Modal motion + Lenis scroll-lock (`src/components/Modal.svelte`)

**Files:**
- Modify: `src/components/Modal.svelte`

- [ ] **Step 1: Update imports**

Current imports:
```ts
import { fade } from 'svelte/transition';
import { X } from '@lucide/svelte';
import type { Snippet } from 'svelte';
import { preventBodyScroll, restoreBodyScroll, isTopmostModal, getModalZIndex, getOpenModalCount } from '../lib/modalScroll';
```

Add two imports:
```ts
import { fade } from 'svelte/transition';
import { X } from '@lucide/svelte';
import type { Snippet } from 'svelte';
import { preventBodyScroll, restoreBodyScroll, isTopmostModal, getModalZIndex, getOpenModalCount } from '../lib/modalScroll';
import { stopLenis, startLenis } from '../lib/lenis';
import { tvModal } from '../lib/motion';
```

- [ ] **Step 2: Delete the local `modernScale` function**

Remove this entire function (it is replaced by `tvModal`):
```ts
function modernScale(_node: HTMLElement, { duration = 200 }: { duration?: number } = {}) {
  return {
    duration,
    easing: (t: number) => t * (2 - t),
    css: (t: number) => {
      const scale = 0.92 + t * 0.08;
      const opacity = t;
      return `
        opacity: ${opacity};
        transform: scale(${scale}) translateY(${10 * (1 - t)}px);
      `;
    }
  };
}
```

- [ ] **Step 3: Swap the transition on the modal panel**

In the template, change:
```svelte
    <div
      class="relative w-full {maxW} bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-h-[90vh] overflow-hidden flex flex-col"
      transition:modernScale
    >
```
to:
```svelte
    <div
      class="relative w-full {maxW} bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-h-[90vh] overflow-hidden flex flex-col"
      transition:tvModal
    >
```

- [ ] **Step 4: Stop/start Lenis on open/close**

In the open `$effect`, add `stopLenis()` after `preventBodyScroll()` and `startLenis()` in the cleanup. Current:
```ts
  $effect(() => {
    if (isOpen) {
      modalOpenedAt = Date.now();
      currentModalId = preventBodyScroll();
      window.addEventListener('keydown', handleKeydown);
      return () => {
        window.removeEventListener('keydown', handleKeydown);
        restoreBodyScroll(currentModalId);
        currentModalId = '';
      };
    }
  });
```
Change to:
```ts
  $effect(() => {
    if (isOpen) {
      modalOpenedAt = Date.now();
      currentModalId = preventBodyScroll();
      stopLenis();
      window.addEventListener('keydown', handleKeydown);
      return () => {
        window.removeEventListener('keydown', handleKeydown);
        restoreBodyScroll(currentModalId);
        startLenis();
        currentModalId = '';
      };
    }
  });
```

- [ ] **Step 5: Type-check**

Run:
```bash
npm run check
```
Expected: PASS.

- [ ] **Step 6: Smoke-test**

`npm run dev`: open any modal that uses `<Modal>` (e.g. API Server Status from the nav drawer, or a note detail). Expected: modal scales+rises in (`tvModal`); background does NOT scroll while open; closing restores scroll. Open two nested modals → close one → background still locked; close both → unlocked (reference-counted).

- [ ] **Step 7: Do NOT commit.**

---

## Task 10: Navigation drawer — panel transition + scroll-lock (`src/components/Navigation.svelte`)

**Files:**
- Modify: `src/components/Navigation.svelte`

- [ ] **Step 1: Update imports**

Current transition import:
```ts
import { fly, fade } from 'svelte/transition';
```
Change to (drop `fly`, keep `fade`; add `tvPanel` and Lenis helpers):
```ts
import { fade } from 'svelte/transition';
import { tvPanel } from '../lib/motion';
import { stopLenis, startLenis } from '../lib/lenis';
```
(If ESLint flags `fly` as unused after removal, removing it from the import fixes that — that's the intent.)

- [ ] **Step 2: Swap the drawer's `transition:fly` for `transition:tvPanel`**

Current sidebar:
```svelte
{#if drawerOpen}
  <div
    transition:fly={{ x: 320, duration: 300, opacity: 0 }}
    class="fixed top-0 right-0 h-full w-80 max-w-[90vw] bg-white dark:bg-gray-900 z-50 flex flex-col shadow-2xl"
  >
```
Change the transition directive to:
```svelte
{#if drawerOpen}
  <div
    transition:tvPanel
    class="fixed top-0 right-0 h-full w-80 max-w-[90vw] bg-white dark:bg-gray-900 z-50 flex flex-col shadow-2xl"
  >
```
(The backdrop keeps its `transition:fade`.)

- [ ] **Step 3: Stop/start Lenis on drawer open/close**

Add a new `$effect` anywhere inside the `<script>` (e.g. right after the existing `$effect`/`onMount` setup). It must reference `drawerOpen` so Svelte re-runs it on changes:
```ts
$effect(() => {
  if (!drawerOpen) return;
  stopLenis();
  return () => startLenis();
});
```

- [ ] **Step 4: Type-check + lint**

Run:
```bash
npm run check && npm run lint
```
Expected: both PASS (no unused-import error for `fly`).

- [ ] **Step 5: Smoke-test**

`npm run dev`: single-click the menu button → drawer slides in from the right with the snappy ease (`tvPanel`); background does not scroll; close → background scrolls again.

- [ ] **Step 6: Do NOT commit.**

---

## Task 11: CommandPalette scroll-lock (`src/components/CommandPalette.svelte`)

**Files:**
- Modify: `src/components/CommandPalette.svelte`

(CommandPalette already animates via its own `animate-scale-in` CSS class — leave that. This task only adds Lenis scroll-lock so the page behind doesn't scroll while the palette is open.)

- [ ] **Step 1: Add imports**

In the `<script>` imports, add:
```ts
import { stopLenis, startLenis } from '../lib/lenis';
```

- [ ] **Step 2: Add a scroll-lock `$effect`**

Add anywhere in the `<script>` (it reads `isOpen`):
```ts
$effect(() => {
  if (!isOpen) return;
  stopLenis();
  return () => startLenis();
});
```

- [ ] **Step 3: Type-check**

Run:
```bash
npm run check
```
Expected: PASS.

- [ ] **Step 4: Smoke-test**

`npm run dev`: double-click the menu button (or Ctrl/Cmd+K) to open the palette; background does not scroll; close → scroll restored.

- [ ] **Step 5: Do NOT commit.**

---

## Task 12: Card motion on `NoteCard` (`src/components/NoteCard.svelte`)

**Files:**
- Modify: `src/components/NoteCard.svelte`
- Reference: `src/app.css` (existing `.card` / `.card-hover`)

- [ ] **Step 1: Inspect the existing card hover styling**

Run:
```bash
grep -n "\.card-hover\|\.card\b" src/app.css | head -20
```
Read the `.card-hover` rule. If it already applies a `transform`/`translateY` on hover, note it — you'll consolidate in Step 3 so the two rules don't fight.

- [ ] **Step 2: Add the `.tv-card` class to the root element**

The NoteCard root `<div>` currently starts:
```svelte
<div
  class="card card-hover !p-6 group relative overflow-hidden cursor-pointer {!note.is_public
    ? '...'
    : ''}"
```
Add `tv-card` to the class list:
```svelte
<div
  class="card card-hover tv-card !p-6 group relative overflow-hidden cursor-pointer {!note.is_public
    ? '...'
    : ''}"
```

- [ ] **Step 3: Consolidate hover (avoid double-transform)**

If Step 1 showed `.card-hover` already does a `transform: translateY(...)` on hover, **remove that hover transform from `.card-hover` in `src/app.css`** so `.tv-card:hover` is the single source of the lift (leave the rest of `.card-hover` — shadows, colors — intact). If `.card-hover` does not transform, skip this step — `.tv-card` alone handles the lift.

- [ ] **Step 4: Type-check + build + lint**

Run:
```bash
npm run check && npm run build && npm run lint
```
Expected: all PASS.

- [ ] **Step 5: Smoke-test**

`npm run dev`: on the Notes page, hover a note card → it lifts smoothly with the snappy easing. Reduced-motion (DevTools emulation) → no lift.

- [ ] **Step 6: Do NOT commit.**

---

## Final verification (whole app)

- [ ] **Step 1: Full type-check + build + lint**

Run:
```bash
npm run check && npm run build && npm run lint
```
Expected: all PASS.

- [ ] **Step 2: Manual smoke checklist** (`npm run dev`)

- Scroll a long page → smooth (Lenis) inertia.
- Scroll-to-top button → glides to top.
- Home → Notes → Tools → back/forward → page crossfade transition; fixed nav/footer don't flicker.
- Open a `<Modal>` (e.g. API status) → `tvModal` enter; background scroll-locked; close → restored.
- Open nav drawer → `tvPanel` slide-in; scroll-locked; close → restored.
- Open CommandPalette (Ctrl/Cmd+K) → scroll-locked; close → restored.
- Hover a NoteCard → smooth lift.
- DevTools → Rendering → "prefers-reduced-motion: reduce" → **all** motion stops (native scroll, no VT, no lift).

- [ ] **Step 3: Hand the changes to the user to commit**

Do NOT run git in this repo (read-only policy). Tell the user: "farizink changes are ready to review and commit."
