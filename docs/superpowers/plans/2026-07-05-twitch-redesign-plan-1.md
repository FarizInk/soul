# Soul × Twitch Redesign — Plan 1: Foundation + Shell + Primitives

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Swap the Soul design system from "Dark Violet + Lime" (light-first, dual theme) to the Twitch dark-first visual language (Twitch Purple `#9146FF` on near-black, Inter typography, dense surfaces), at the token + shell + primitive-component layer, so every page inherits the new look automatically.

**Architecture:** This is **Plan 1 of 2**. It lays the substrate: CSS tokens (dark-only, single layer), self-hosted Inter/Inter Tight/JetBrains Mono fonts, removal of the `.dark` class machinery, the cva primitive components, and the app shell (sidebar + header + flash). After this plan, the app renders in Twitch colors with no per-page edits. Page-by-page polish (Dashboard, Notes, Finance, Tags, Settings, Auth, Spotify, etc.) + dead-code deletion is **Plan 2**, written after this lands and the substrate is reviewed.

**Tech Stack:** Laravel 12, Inertia v3, Vue 3 `<script setup>`, Tailwind v4 (CSS `@theme`, no JS config), shadcn-vue (reka-ui), class-variance-authority, Vite 7, `@fontsource-variable/*` for self-hosted fonts.

**Scope guardrails:**
- **DO NOT touch** `farizink.github.io/` (separate project), `app/Filament/` (admin panel), `resources/js/excalidraw/` + `resources/views/excalidraw/` (separate sub-app with own tokens), backend PHP.
- **DO NOT auto-commit.** Per user instruction, after each task stage the changes and pause for review. Commits happen only when the user approves.
- **Verification convention:** this codebase has no Vue unit-test harness (tests are Pest/PHP for backend). Visual/CSS tasks are verified by `npm run lint` + `npm run build` (must succeed), `grep` for orphaned references, and a manual visual check in the running app. Each task names its exact verification.

**Spec reference:** `docs/superpowers/specs/2026-07-05-twitch-redesign-design.md`

---

## File Structure (this plan)

**Modify:**
- `package.json` — add 3 fontsource deps.
- `resources/css/app.css` — full rewrite: dark-only Twitch tokens, collapse dual-theme, alias legacy `s-*`/`themed-*` classes to new tokens (kept temporarily so page markup auto-migrates).
- `resources/css/motion.css` — tune `tv-card` shadow to Twitch elevated; add `.tv-live-dot` pulse.
- `resources/views/app.blade.php` — dark-only HTML shell; drop Google Fonts `<link>`, no-flash dark script, `.dark` class logic.
- `resources/js/app.ts` — import self-hosted fonts; drop `initializeTheme()` (dark-only).
- `resources/js/components/ui/button/index.ts` — Twitch-purple cva variants.
- `resources/js/components/ui/badge/index.ts` — add `live` variant.
- `resources/js/components/ui/sidebar/index.ts` — fix `hsl(var(--sidebar-border))` bug.
- `resources/js/components/ui/card/Card.vue` — `rounded-xl` → `rounded-lg`.
- `resources/js/components/AppSidebar.vue` — Twitch DNA: purple logo, purple active accent, neutral section dots, semantic destructive.
- `resources/js/components/FlashMessage.vue` — semantic colors (success/destructive/primary), `rounded-lg`.

**Delete:**
- `resources/js/composables/useAppearance.ts` — dark-only, no theme toggle.
- `resources/js/components/AppearanceTabs.vue` — theme tabs removed (superseded by a static "Dark" note inline in Settings).

**Modify (cascade from useAppearance removal):**
- `resources/js/pages/settings/Appearance.vue` — remove `<AppearanceTabs>` + Theme block.

---

## Task 1: Add self-hosted font dependencies

**Files:**
- Modify: `package.json`

- [ ] **Step 1: Install the fontsource variable-font packages**

Run:
```bash
npm install @fontsource-variable/inter @fontsource-variable/inter-tight @fontsource-variable/jetbrains-mono
```

Expected: three packages added under `dependencies` in `package.json`. The family names they expose are `Inter Variable`, `Inter Tight Variable`, and `JetBrains Mono Variable`.

- [ ] **Step 2: Verify packages resolved**

Run:
```bash
ls node_modules/@fontsource-variable
```
Expected: directories `inter`, `inter-tight`, `jetbrains-mono` exist.

- [ ] **Step 3: Stage (no commit)**

```bash
git add package.json package-lock.json
```
Pause for review.

---

## Task 2: Rewrite `resources/css/app.css` — Twitch tokens (dark-only) + legacy aliases

This is the largest task. The file becomes the single dark-first source of truth. Legacy `s-*` / `themed-*` utility classes are redefined as thin aliases to the new tokens so existing page markup (notes/finance/tags/dashboard) renders in Twitch colors without per-page edits. Plan 2 migrates usages off these aliases and deletes them.

**Files:**
- Modify: `resources/css/app.css` (full content replacement)

- [ ] **Step 1: Replace the entire contents of `resources/css/app.css` with the following**

```css
@import 'tailwindcss';

@import 'tw-animate-css';

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';

/* Dark-first: the app is dark-native. We keep the `dark` custom-variant defined
   so legacy `dark:` utilities in shadcn components remain valid (they become
   no-ops, since :root already holds the dark tokens). No `.dark` class is ever
   applied to <html>. */
@custom-variant dark (&:is(.dark *));

@theme inline {
    --font-sans:
        'Inter Variable', 'Inter', -apple-system, system-ui, Segoe UI, Helvetica,
        Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji',
        'Segoe UI Symbol', 'Noto Color Emoji';
    --font-display:
        'Inter Tight Variable', 'Inter Tight', 'Inter Variable', 'Inter',
        -apple-system, system-ui, sans-serif;
    --font-mono:
        'JetBrains Mono Variable', 'JetBrains Mono', SFMono-Regular, Menlo,
        Monaco, Consolas, monospace;

    /* Radius scale (Twitch): sm 4 / md 6 / lg 10 / pill 9999 */
    --radius-sm: 4px;
    --radius-md: 6px;
    --radius-lg: 10px;
    --radius: 10px;

    --color-background: var(--background);
    --color-foreground: var(--foreground);

    --color-card: var(--card);
    --color-card-foreground: var(--card-foreground);

    --color-popover: var(--popover);
    --color-popover-foreground: var(--popover-foreground);

    --color-primary: var(--primary);
    --color-primary-foreground: var(--primary-foreground);
    --color-primary-hover: var(--primary-hover);
    --color-primary-pressed: var(--primary-pressed);

    --color-secondary: var(--secondary);
    --color-secondary-foreground: var(--secondary-foreground);

    --color-muted: var(--muted);
    --color-muted-foreground: var(--muted-foreground);
    --color-subdued: var(--subdued);

    --color-accent: var(--accent);
    --color-accent-foreground: var(--accent-foreground);

    --color-destructive: var(--destructive);
    --color-destructive-foreground: var(--destructive-foreground);

    --color-gold: var(--gold);
    --color-success: var(--success);
    --color-warning: var(--warning);

    --color-border: var(--border);
    --color-input: var(--input);
    --color-ring: var(--ring);

    --color-chart-1: var(--chart-1);
    --color-chart-2: var(--chart-2);
    --color-chart-3: var(--chart-3);
    --color-chart-4: var(--chart-4);
    --color-chart-5: var(--chart-5);

    --color-sidebar: var(--sidebar-background);
    --color-sidebar-foreground: var(--sidebar-foreground);
    --color-sidebar-primary: var(--sidebar-primary);
    --color-sidebar-primary-foreground: var(--sidebar-primary-foreground);
    --color-sidebar-accent: var(--sidebar-accent);
    --color-sidebar-accent-foreground: var(--sidebar-accent-foreground);
    --color-sidebar-border: var(--sidebar-border);
    --color-sidebar-ring: var(--sidebar-ring);
}

/* ============================================
   Twitch dark-first tokens — single layer (:root)
   Near-black surfaces, Twitch Purple action, scoped bright accents.
   ============================================ */
:root {
    /* Surfaces */
    --background: #0e0e10;          /* canvas */
    --foreground: #efeff1;          /* ink */
    --card: #18181b;                /* surface-1 */
    --card-foreground: #efeff1;
    --popover: #1f1f23;             /* surface-2 */
    --popover-foreground: #efeff1;
    --secondary: #1f1f23;
    --secondary-foreground: #efeff1;
    --muted: #26262c;               /* surface-3 (hover/pressed) */
    --muted-foreground: #adadb8;
    --subdued: #7d7d88;             /* disabled / tertiary */

    /* Brand action */
    --primary: #9146ff;             /* Twitch Purple */
    --primary-foreground: #ffffff;
    --primary-hover: #a970ff;
    --primary-pressed: #772ce8;

    /* Accent mirrors primary (used for hover fills / toggles) */
    --accent: #9146ff;
    --accent-foreground: #ffffff;

    /* Semantic */
    --destructive: #eb0400;         /* live / destructive */
    --destructive-foreground: #ffffff;
    --gold: #ffca28;                /* channel-points: favorites, rewards */
    --success: #00b173;
    --warning: #ffb000;

    /* Lines / focus */
    --border: #2a2a2e;              /* hairline */
    --input: #3a3a3d;               /* input outline */
    --ring: #a970ff;                /* focus ring (fixes legacy blue) */

    /* Charts */
    --chart-1: #9146ff;
    --chart-2: #ffca28;
    --chart-3: #eb0400;
    --chart-4: #00b173;
    --chart-5: #a970ff;

    /* Sidebar */
    --sidebar-background: #18181b;
    --sidebar-foreground: #efeff1;
    --sidebar-primary: #9146ff;
    --sidebar-primary-foreground: #ffffff;
    --sidebar-accent: #26262c;
    --sidebar-accent-foreground: #efeff1;
    --sidebar-border: #2a2a2e;
    --sidebar-ring: #a970ff;
    --sidebar: #18181b;
}

@layer base {
    *,
    ::after,
    ::before,
    ::backdrop,
    ::file-selector-button {
        border-color: var(--color-border, currentColor);
    }

    button:not(:disabled),
    [role='button']:not(:disabled) {
        cursor: pointer;
    }

    button:disabled {
        cursor: not-allowed;
    }

    * {
        @apply border-border outline-ring/50;
    }

    body {
        @apply bg-background text-foreground;
        font-family: var(--font-sans);
        line-height: 1.5;
    }

    h1, .text-2xl, .text-3xl, .text-4xl, .text-5xl, .text-6xl, .text-7xl {
        letter-spacing: -0.01em;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
        font-feature-settings: 'tnum' 1;
    }
}

/* ============================================
   Legacy alias layer
   The old "Sentri" system used hand-rolled `s-*` / `themed-*` classes with
   raw hex values, plus a `.dark` override for each. We are dark-only now, so
   each alias is collapsed to a single rule that references a Twitch token.
   Pages still using these classes render in the new palette automatically.
   Plan 2 migrates pages to semantic utilities and DELETES this section.
   ============================================ */

.theme-bg {
    background: var(--background);
}

/* Brand aliases */
.bg-s-primary { background-color: var(--primary); }
.text-s-primary { color: var(--foreground); }
.border-s-primary { border-color: var(--border); }

.bg-s-ink { background-color: var(--card); }
.text-s-ink { color: var(--primary-foreground); }
.border-s-ink { border-color: var(--border); }

.bg-s-on-primary { background-color: var(--primary-foreground); }
.text-s-on-primary { color: var(--primary-foreground); }

/* Lime → Twitch Purple */
.bg-s-lime { background-color: var(--primary); }
.text-s-lime { color: var(--primary); }
.border-s-lime { border-color: var(--primary); }
.bg-s-lime\/10 { background-color: rgba(145, 70, 255, 0.1); }
.bg-s-lime\/15 { background-color: rgba(145, 70, 255, 0.15); }
.bg-s-lime\/20 { background-color: rgba(145, 70, 255, 0.2); }
.ring-s-lime { --tw-ring-color: var(--primary); }
.ring-s-lime\/10 { --tw-ring-color: rgba(145, 70, 255, 0.1); }
.ring-s-lime\/30 { --tw-ring-color: rgba(145, 70, 255, 0.3); }

/* Pink → Gold */
.bg-s-pink { background-color: var(--gold); }
.text-s-pink { color: var(--gold); }

/* Violet family → Purple tints */
.bg-s-violet { background-color: var(--primary); }
.text-s-violet { color: var(--primary); }
.bg-s-violet\/10 { background-color: rgba(145, 70, 255, 0.1); }
.bg-s-violet-deep { background-color: var(--primary-pressed); }
.text-s-violet-deep { color: var(--primary-pressed); }
.bg-s-violet-mid { background-color: var(--muted); }
.text-s-violet-mid { color: var(--muted-foreground); }

.bg-s-night { background-color: var(--card); }

.border-s-hairline { border-color: var(--border); }
.border-s-cool { border-color: var(--border); }
.border-s-cloud { border-color: var(--border); }

.text-s-muted { color: var(--muted-foreground); }
.bg-s-faint { background-color: var(--muted); }
.text-s-faint { color: var(--subdued); }
.ring-s-focus { --tw-ring-color: var(--ring); }

.bg-s-press { background-color: var(--muted); }
.bg-s-press-stronger { background-color: var(--muted); }

/* Card aliases */
.card-themed {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
}
.card-dark {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
}
.card-spotlight {
    background: var(--primary-pressed);
    border-radius: var(--radius-lg);
}
.card-code {
    background: var(--background);
    border-radius: var(--radius-md);
}

/* Canvas / themed backgrounds */
.bg-s-canvas-dark { background: var(--background); }
.bg-s-canvas-light { background: var(--background); }

.bg-themed-input { background: var(--popover); }
.bg-themed-hover { background: var(--muted); }
.bg-themed-popover { background: var(--popover); }
.bg-themed-sidebar { background: var(--card); }
.bg-themed-card { background: var(--card); }

/* Text */
.text-themed-primary { color: var(--foreground); }
.text-themed-secondary { color: var(--muted-foreground); }
.text-themed-tertiary { color: var(--subdued); }
.text-themed-quaternary { color: var(--subdued); }
.hover\:text-themed-primary:hover { color: var(--foreground); }

/* Borders */
.border-themed { border-color: var(--border); }
.border-themed-input { border-color: var(--input); }

/* ============================================
   Animations
   ============================================ */

@keyframes float {
    0%, 100% { transform: translate(0, 0) scale(1); }
    25% { transform: translate(30px, -30px) scale(1.05); }
    50% { transform: translate(-20px, 20px) scale(0.95); }
    75% { transform: translate(-30px, -20px) scale(1.02); }
}

@keyframes fadeInUp {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes statusPulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(145, 70, 255, 0.4); }
    50% { box-shadow: 0 0 0 8px rgba(145, 70, 255, 0); }
}

@keyframes scaleIn {
    from { opacity: 0; transform: scale(0.5); }
    to { opacity: 1; transform: scale(1); }
}

.animate-fade-in {
    opacity: 0;
    transform: translateY(12px);
    animation: fadeInUp 0.5s ease-out forwards;
}

.animate-fade-in[style*='--delay'] {
    animation-delay: calc(var(--delay, 0s) * 1s);
}

.animate-status-pulse {
    animation: statusPulse 2s ease-in-out infinite;
}

.scale-in {
    animation: scaleIn 0.2s ease-out forwards;
}

/* ============================================
   Text / background gradients (Purple)
   ============================================ */

.text-primary-gradient {
    background: linear-gradient(to right, #a970ff, #9146ff, #772ce8);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.bg-primary-gradient {
    background: linear-gradient(to bottom right, #18181b, #0e0e10, #18181b);
}

/* ============================================
   Custom Scrollbar
   ============================================ */

.scrollbar-thin {
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.15) transparent;
}

.scrollbar-thin::-webkit-scrollbar {
    width: 6px;
}

.scrollbar-thin::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 3px;
}

.scrollbar-thin::-webkit-scrollbar-track {
    background: transparent;
}

/* ============================================
   Prose / Rich Text Content Styles (dark)
   ============================================ */

.prose {
    line-height: 1.7;
    color: var(--foreground);
}

.prose p { margin: 0 0 1em 0; line-height: 1.7; }
.prose ul, .prose ol { margin: 0.75em 0; padding-left: 1.5em; }
.prose ul { list-style-type: disc; }
.prose ol { list-style-type: decimal; }
.prose li { margin: 0.25em 0; }
.prose li p { margin-bottom: 0; }

.prose h1, .prose h2, .prose h3, .prose h4, .prose h5, .prose h6 {
    margin: 1.25em 0 0.5em 0;
    font-weight: 600;
    line-height: 1.3;
    color: var(--foreground);
}

.prose h1 { font-size: 1.875rem; }
.prose h2 { font-size: 1.5rem; }
.prose h3 { font-size: 1.25rem; }
.prose h4 { font-size: 1.125rem; }

.prose a { color: var(--primary); text-decoration: underline; }
.prose a:hover { text-decoration: none; }

.prose blockquote {
    border-left: 4px solid var(--primary);
    padding-left: 1em;
    margin: 1em 0;
    font-style: italic;
    color: var(--muted-foreground);
}

.prose code {
    background: var(--muted);
    padding: 0.15em 0.4em;
    border-radius: var(--radius-sm);
    font-size: 0.875em;
    font-family: var(--font-mono);
}

.prose pre {
    background: var(--background);
    padding: 1em;
    border-radius: var(--radius-md);
    overflow-x: auto;
    margin: 1em 0;
}

.prose pre code {
    background: none;
    padding: 0;
    border-radius: 0;
}

.prose hr { border: none; border-top: 1px solid var(--border); margin: 1.5em 0; }

.prose img { border-radius: var(--radius-lg); margin: 1em 0; max-width: 100%; }

.prose table { width: 100%; border-collapse: collapse; margin: 1em 0; }
.prose th, .prose td { border: 1px solid var(--border); padding: 0.5em 0.75em; text-align: left; }
.prose th { font-weight: 600; background: var(--muted); }

.prose-sm { font-size: 0.875rem; }
.prose-sm h1 { font-size: 1.5rem; }
.prose-sm h2 { font-size: 1.25rem; }
.prose-sm h3 { font-size: 1.125rem; }
.prose-sm h4 { font-size: 1rem; }

/* ============================================
   Performance Mode
   ============================================ */

.perf-mode .animate-fade-in {
    animation: none;
    opacity: 1;
    transform: none;
}
```

- [ ] **Step 2: Lint**

Run:
```bash
npm run lint
```
Expected: completes without errors (prettier/eslint auto-fix may reformat; acceptable).

- [ ] **Step 3: Build**

Run:
```bash
npm run build
```
Expected: build succeeds, no CSS/Tailwind errors.

- [ ] **Step 4: Visual sanity check**

Start the dev server (`npm run dev`), open the dashboard, and confirm: canvas is near-black (`#0E0E10`), cards are `#18181B`, the sidebar logo square and active nav read purple. (Do not expect page-level polish yet — pages are addressed in Plan 2.)

- [ ] **Step 5: Stage (no commit)**

```bash
git add resources/css/app.css
```
Pause for review.

---

## Task 3: Dark-only HTML shell in `app.blade.php`

**Files:**
- Modify: `resources/views/app.blade.php`

- [ ] **Step 1: Replace the entire contents of `resources/views/app.blade.php` with**

```blade
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline style to set the HTML background to the dark canvas before CSS loads --}}
        <style>
            html {
                background-color: #0e0e10;
            }
        </style>

        <title data-inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
```

This removes: the `@class(['dark' => …])` logic on `<html>`, the no-flash dark-mode `<script>`, the Google Fonts `<link>`/`preconnect` tags (fonts are now self-hosted via Task 4), and the `html.dark` background rule.

- [ ] **Step 2: Verify no remaining `dark`-class references in blade**

Run:
```bash
grep -rn "classList.add('dark')\|@class(\['dark'\|html.dark" resources/views/
```
Expected: no matches.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/views/app.blade.php
```
Pause for review.

---

## Task 4: Import self-hosted fonts + drop `initializeTheme` in `app.ts`

**Files:**
- Modify: `resources/js/app.ts`

- [ ] **Step 1: Replace the top import block (lines 1-11) and the bottom init calls (lines 55-58)**

Replace lines 1-11 with:

```ts
import type { VisitOptions } from '@inertiajs/core';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import '@fontsource-variable/inter';
import '@fontsource-variable/inter-tight';
import '@fontsource-variable/jetbrains-mono';
import '../css/app.css';
import '../css/motion.css';
import FlashMessage from './components/FlashMessage.vue';
import { initializePerformanceMode } from './composables/usePerformanceMode';
import { motionAllowed } from './lib/motion';
```

(Change: removed `import { initializeTheme } from './composables/useAppearance';`, added the three fontsource imports. The Inertia progress color remains `#4B5563`; update it to Twitch purple for consistency — see Step 2.)

- [ ] **Step 2: Update Inertia progress bar color to Twitch purple**

Find the `progress: { color: '#4B5563' }` block (around line 38-40) and change it to:

```ts
    progress: {
        color: '#9146ff',
    },
```

- [ ] **Step 3: Remove the `initializeTheme()` call**

Find the bottom of the file (the trailing init calls) and replace:

```ts
// This will set light / dark mode on page load...
initializeTheme();
// This will apply performance mode on page load...
initializePerformanceMode();
```

with:

```ts
// Apply performance mode on page load...
initializePerformanceMode();
```

- [ ] **Step 4: Verify no orphaned `useAppearance` import remains**

Run:
```bash
grep -n "useAppearance\|initializeTheme" resources/js/app.ts
```
Expected: no matches.

- [ ] **Step 5: Stage (no commit)**

```bash
git add resources/js/app.ts
```
Pause for review.

---

## Task 5: Remove `useAppearance` + theme tabs (dark-only cascade)

With the app dark-only, the light/dark/system toggle is meaningless. Remove the composable, the `AppearanceTabs` component, and the Theme block on the Settings → Appearance page.

**Files:**
- Delete: `resources/js/composables/useAppearance.ts`
- Delete: `resources/js/components/AppearanceTabs.vue`
- Modify: `resources/js/pages/settings/Appearance.vue`

- [ ] **Step 1: Delete the composable and tabs component**

Run:
```bash
git rm resources/js/composables/useAppearance.ts resources/js/components/AppearanceTabs.vue
```

- [ ] **Step 2: Update `resources/js/pages/settings/Appearance.vue`**

Replace the entire `<script setup>` import block. The new script (remove the `AppearanceTabs` import):

```ts
<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PerformanceModeToggle from '@/components/PerformanceModeToggle.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/appearance';
import { type BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: edit().url,
    },
];
</script>
```

Replace the `<template>` section. Remove the Theme `<div class="space-y-2">` block and add a static "Dark" note so the page is not empty:

```blade
<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <h1 class="sr-only">Appearance Settings</h1>

        <SettingsLayout>
            <Card>
                <CardHeader>
                    <CardTitle>Appearance settings</CardTitle>
                    <CardDescription>
                        Update your account's appearance settings
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-6">
                    <div class="space-y-2">
                        <Label>Theme</Label>
                        <p class="text-muted-foreground text-sm">
                            Soul runs in dark mode only.
                        </p>
                        <div
                            class="bg-muted text-muted-foreground inline-flex w-fit items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium"
                        >
                            Dark
                        </div>
                    </div>

                    <PerformanceModeToggle />
                </CardContent>
            </Card>
        </SettingsLayout>
    </AppLayout>
</template>
```

- [ ] **Step 3: Verify no remaining references to the deleted modules**

Run:
```bash
grep -rn "AppearanceTabs\|useAppearance\|initializeTheme\|updateAppearance\|updateTheme" resources/js resources/views
```
Expected: no matches.

Also check the `@/types` `Appearance`/`ResolvedAppearance` exports are not referenced elsewhere:

Run:
```bash
grep -rn "ResolvedAppearance\|import.*Appearance.*from '@/types'" resources/js
```
Expected: no matches (if there are any, leave the `@/types` entries in place — they are harmless; only the runtime composable is removed).

- [ ] **Step 4: Lint + build**

Run:
```bash
npm run lint && npm run build
```
Expected: both succeed.

- [ ] **Step 5: Stage (no commit)**

```bash
git add resources/js/pages/settings/Appearance.vue
```
Pause for review.

---

## Task 6: Tune `motion.css` — Twitch elevated shadow + live-pulse dot

**Files:**
- Modify: `resources/css/motion.css`

- [ ] **Step 1: Append the `tv-card` hover shadow and `.tv-live-dot` keyframes**

The existing `tv-card:hover` only translates; add the Twitch elevated shadow on hover so the lift reads. Append (and update the reduced-motion block) by replacing the entire file with:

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

/* Card: snappy hover lift with Twitch elevated shadow */
.tv-card {
  transition:
    transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
    box-shadow 0.25s cubic-bezier(0.22, 1, 0.36, 1),
    background-color 0.25s cubic-bezier(0.22, 1, 0.36, 1),
    border-color 0.25s cubic-bezier(0.22, 1, 0.36, 1);
}
.tv-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
}

/* Live indicator dot: red pulse for real-time signals (Spotify SSE, active
   processes). Pair with the "LIVE" word/icon — never color-only. */
.tv-live-dot {
  position: relative;
  display: inline-block;
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 9999px;
  background: var(--destructive);
}
.tv-live-dot::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  background: var(--destructive);
  animation: tv-live-pulse 1.6s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}
@keyframes tv-live-pulse {
  0% { transform: scale(1); opacity: 0.6; }
  100% { transform: scale(2.6); opacity: 0; }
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
    box-shadow: none;
  }
  .tv-live-dot::after {
    animation: none;
    opacity: 0;
  }
}
```

- [ ] **Step 2: Build**

Run:
```bash
npm run build
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/css/motion.css
```
Pause for review.

---

## Task 7: Twitch cva variants — Button

**Files:**
- Modify: `resources/js/components/ui/button/index.ts`

- [ ] **Step 1: Replace the `variants` object and add `active:translate-y-px` to the base**

Replace the entire file with:

```ts
import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Button } from "./Button.vue"

export const buttonVariants = cva(
  "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-semibold transition-all active:translate-y-px active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 disabled:active:scale-100 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:ring-destructive/20 aria-invalid:border-destructive",
  {
    variants: {
      variant: {
        default:
          "bg-primary text-primary-foreground shadow-sm hover:bg-primary-hover active:bg-primary-pressed hover:shadow-md",
        destructive:
          "bg-destructive text-white shadow-sm hover:brightness-110 hover:shadow-md focus-visible:ring-destructive/20",
        outline:
          "border border-input bg-popover shadow-xs hover:bg-muted hover:text-foreground",
        secondary:
          "bg-secondary text-secondary-foreground hover:bg-muted",
        ghost:
          "hover:bg-muted hover:text-foreground",
        link: "text-primary underline-offset-4 hover:underline",
      },
      size: {
        "default": "h-9 px-4 py-2 has-[>svg]:px-3",
        "sm": "h-8 rounded-md gap-1.5 px-3 has-[>svg]:px-2.5",
        "lg": "h-10 rounded-md px-6 has-[>svg]:px-4",
        "icon": "size-9",
        "icon-sm": "size-8",
        "icon-lg": "size-10",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
export type ButtonVariants = VariantProps<typeof buttonVariants>
```

Notes for the implementer:
- Base now `font-semibold` (was `font-medium`) and `active:translate-y-px active:scale-[0.98]` tactile feedback.
- `default` uses real hover/pressed tokens (`hover:bg-primary-hover`, `active:bg-primary-pressed`) instead of `brightness-110`.
- `outline` uses `bg-popover` + `border-input` + `hover:bg-muted` (dark-native; the old `dark:` no-ops are dropped).
- White-on-purple contrast is 4.2:1; labels are 14px semibold, matching the Twitch design-system convention (documented in the spec).

- [ ] **Step 2: Lint + build**

Run:
```bash
npm run lint && npm run build
```
Expected: both succeed.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/ui/button/index.ts
```
Pause for review.

---

## Task 8: Twitch cva variants — Badge (add `live`)

**Files:**
- Modify: `resources/js/components/ui/badge/index.ts`

- [ ] **Step 1: Add a `live` variant**

Replace the `variants.variant` object with:

```ts
    variants: {
      variant: {
        default:
          "border-transparent bg-primary text-primary-foreground [a&]:hover:bg-primary-hover",
        secondary:
          "border-transparent bg-secondary text-secondary-foreground [a&]:hover:bg-muted",
        destructive:
          "border-transparent bg-destructive text-white [a&]:hover:brightness-110 focus-visible:ring-destructive/20",
        outline:
          "border border-input text-foreground [a&]:hover:bg-muted [a&]:hover:text-foreground",
        live:
          "border-transparent bg-destructive text-white gap-1.5 [a&]:hover:brightness-110",
      },
      defaultVariants: {
        variant: "default",
      },
    },
```

Keep the rest of the file (the `cva` base string, the `export type` line) unchanged. The `live` variant pairs with a `<span class="tv-live-dot" />` (from Task 6) prepended inside the badge for the pulsing dot — used by Plan 2 on the Spotify page.

- [ ] **Step 2: Lint + build**

Run:
```bash
npm run lint && npm run build
```
Expected: both succeed.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/ui/badge/index.ts
```
Pause for review.

---

## Task 9: Fix `sidebar/index.ts` outline variant bug

**Files:**
- Modify: `resources/js/components/ui/sidebar/index.ts:38-58`

- [ ] **Step 1: Replace the broken `hsl(var(--sidebar-border))` shadow wrappers**

The tokens are now hex values, so `hsl(var(--sidebar-border))` renders as an invalid color. Replace the `sidebarMenuButtonVariants` cva call (lines 38-58) with:

```ts
export const sidebarMenuButtonVariants = cva(
  "peer/menu-button flex w-full items-center gap-2 overflow-hidden rounded-md p-2 text-left text-sm outline-hidden ring-sidebar-ring transition-[width,height,padding] hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 active:bg-sidebar-accent active:text-sidebar-accent-foreground disabled:pointer-events-none disabled:opacity-50 group-has-data-[sidebar=menu-action]/menu-item:pr-8 aria-disabled:pointer-events-none aria-disabled:opacity-50 data-[active=true]:bg-sidebar-accent data-[active=true]:font-medium data-[active=true]:text-sidebar-accent-foreground data-[state=open]:hover:bg-sidebar-accent data-[state=open]:hover:text-sidebar-accent-foreground group-data-[collapsible=icon]:size-8! group-data-[collapsible=icon]:p-2! [&>span:last-child]:truncate [&>svg]:size-4 [&>svg]:shrink-0",
  {
    variants: {
      variant: {
        default: "hover:bg-sidebar-accent hover:text-sidebar-accent-foreground",
        outline:
          "bg-background shadow-[0_0_0_1px_var(--color-border)] hover:bg-sidebar-accent hover:text-sidebar-accent-foreground hover:shadow-[0_0_0_1px_var(--color-sidebar-accent)]",
      },
      size: {
        default: "h-8 text-sm",
        sm: "h-7 text-xs",
        lg: "h-12 text-sm group-data-[collapsible=icon]:p-0!",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
```

Only the `outline` line changed (the two `hsl(var(...))` wrappers became `var(--color-border)` and `var(--color-sidebar-accent)`).

- [ ] **Step 2: Build**

Run:
```bash
npm run build
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/ui/sidebar/index.ts
```
Pause for review.

---

## Task 10: Card radius — `rounded-xl` → `rounded-lg`

**Files:**
- Modify: `resources/js/components/ui/card/Card.vue:15`

- [ ] **Step 1: Change the card radius**

In `resources/js/components/ui/card/Card.vue`, change the class string on line 15 from:

```
'bg-card text-card-foreground flex flex-col gap-6 rounded-xl border py-6 shadow-sm',
```

to:

```
'bg-card text-card-foreground flex flex-col gap-6 rounded-lg border py-6 shadow-sm',
```

(`rounded-xl` was 12px; Twitch `--radius-lg` is 10px. This enforces the shape-consistency rule: cards at `rounded-lg`.)

- [ ] **Step 2: Build**

Run:
```bash
npm run build
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/ui/card/Card.vue
```
Pause for review.

---

## Task 11: `FlashMessage` semantic colors

**Files:**
- Modify: `resources/js/components/FlashMessage.vue:53-57, 73`

- [ ] **Step 1: Replace the hardcoded Tailwind palette with Twitch tokens**

Replace the `colorClasses` object (lines 53-57):

```ts
const colorClasses = {
    success: 'bg-success/10 border-success/50 text-success',
    error: 'bg-destructive/10 border-destructive/50 text-destructive',
    info: 'bg-primary/10 border-primary/50 text-primary',
};
```

- [ ] **Step 2: Change the toast radius to `rounded-lg`**

On line 73 (the toast container class string), change `rounded-xl` to `rounded-lg`:

```
'fixed top-4 right-4 z-50 flex max-w-md items-start gap-3 rounded-lg border px-4 py-3 shadow-lg backdrop-blur-sm',
```

- [ ] **Step 3: Lint + build**

Run:
```bash
npm run lint && npm run build
```
Expected: both succeed.

- [ ] **Step 4: Stage (no commit)**

```bash
git add resources/js/components/FlashMessage.vue
```
Pause for review.

---

## Task 12: `AppSidebar.vue` — Twitch DNA

After Task 2's aliasing, the sidebar already renders purple (logo square, active state, avatars all use `bg-s-lime`/`text-s-lime` which now alias to `primary`). This task makes the targeted Twitch DNA edits: explicit purple logo + icon, purple active text, neutral section dots, semantic destructive logout.

**Files:**
- Modify: `resources/js/components/AppSidebar.vue`

- [ ] **Step 1: Logo square + Ghost icon (lines 175-179)**

Change:

```blade
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-s-lime transition-opacity duration-200 group-hover:opacity-90"
                    >
                        <Ghost :size="22" class="text-s-ink" />
                    </div>
```

to:

```blade
                    <div
                        class="bg-primary flex size-10 shrink-0 items-center justify-center rounded-lg transition-opacity duration-200 group-hover:opacity-90"
                    >
                        <Ghost :size="22" class="text-primary-foreground" />
                    </div>
```

- [ ] **Step 2: Active-nav text color (expanded nav, lines 244-248 and 278-282)**

Both the Main and Tools `<Link>` active classes use `dark:text-s-lime`. Without a `.dark` class that utility never applied; make the purple explicit. In **both** places, change the `:class` array from:

```blade
                            :class="[
                                isActive(item.href)
                                    ? 'bg-s-lime/25 text-themed-primary dark:text-s-lime'
                                    : 'text-themed-secondary hover:text-themed-primary hover:bg-themed-hover',
                            ]"
```

to:

```blade
                            :class="[
                                isActive(item.href)
                                    ? 'bg-primary/15 text-primary'
                                    : 'text-muted-foreground hover:text-foreground hover:bg-muted',
                            ]"
```

- [ ] **Step 3: Active-nav text color (collapsed rail, lines 303-307)**

Change:

```blade
                        :class="[
                            isActive(item.href)
                                ? 'bg-s-lime/25 text-themed-primary dark:text-s-lime'
                                : 'text-themed-secondary hover:text-themed-primary hover:bg-themed-hover',
                        ]"
```

to:

```blade
                        :class="[
                            isActive(item.href)
                                ? 'bg-primary/15 text-primary'
                                : 'text-muted-foreground hover:text-foreground hover:bg-muted',
                        ]"
```

- [ ] **Step 4: Section dots — neutralize (lines 232-234 and 266-268)**

The Main dot is `bg-s-lime` (now purple) and the Tools dot is `bg-blue-500` (breaks the one-accent rule). Make both neutral muted so purple stays scoped to the active item. In **both** section headers, change the dot:

Main (line ~233):
```blade
                        <span
                            class="h-1 w-1 rounded-full bg-s-lime"
                        />
```
→
```blade
                        <span
                            class="bg-muted-foreground/60 h-1 w-1 rounded-full"
                        />
```

Tools (line ~267):
```blade
                        <span
                            class="h-1 w-1 rounded-full bg-blue-500"
                        />
```
→
```blade
                        <span
                            class="bg-muted-foreground/60 h-1 w-1 rounded-full"
                        />
```

- [ ] **Step 5: User avatar (lines 329-333 and 429-433)**

Expanded avatar (line ~330):

```blade
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-full bg-s-lime text-s-ink text-sm font-semibold text-white"
                            >
```
→
```blade
                            <div
                                class="bg-primary text-primary-foreground flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                            >
```

Collapsed avatar (line ~429):

```blade
                            class="flex size-8 cursor-pointer items-center justify-center rounded-full bg-s-lime text-s-ink text-sm font-semibold text-white transition-transform hover:scale-105"
```
→
```blade
                            class="bg-primary text-primary-foreground flex size-8 cursor-pointer items-center justify-center rounded-full text-sm font-semibold transition-transform hover:scale-105"
```

- [ ] **Step 6: Logout item colors — semantic destructive (2 occurrences)**

There are two `:class` blocks for the logout `<button>` (one in the expanded user menu ~line 408, one in the collapsed user menu ~line 498) that use `text-red-500` / `bg-red-500/10` / `text-red-400`. In each, change:

```blade
                                            :class="
                                                isItemActive
                                                    ? 'bg-red-500/10 text-red-400'
                                                    : 'text-red-500'
                                            "
```

to:

```blade
                                            :class="
                                                isItemActive
                                                    ? 'bg-destructive/10 text-destructive'
                                                    : 'text-destructive'
                                            "
```

- [ ] **Step 7: Lint + build**

Run:
```bash
npm run lint && npm run build
```
Expected: both succeed.

- [ ] **Step 8: Visual check**

Open the app: sidebar logo is a purple square with a white Ghost; active nav item has a purple tint and purple text; inactive items are muted; section dots are neutral; the user avatar is purple; hover states use surface-3 (`#26262C`).

- [ ] **Step 9: Stage (no commit)**

```bash
git add resources/js/components/AppSidebar.vue
```
Pause for review.

---

## Task 13: Plan-1 verification gate

**Files:** none (verification only)

- [ ] **Step 1: Full lint + build**

Run:
```bash
npm run lint && npm run build
```
Expected: both succeed with no errors.

- [ ] **Step 2: Confirm no orphaned references to removed symbols**

Run:
```bash
grep -rn "useAppearance\|AppearanceTabs\|initializeTheme\|updateAppearance\|bg-s-lime\|text-s-lime\|text-s-ink\|card-themed\|text-themed-\|bg-themed-\|border-themed\|theme-bg" resources/js resources/views | grep -v "resources/css/app.css"
```
Expected: many matches in page components (Notes/Finance/Tags/Dashboard/etc.) — these are expected. They render correctly via the alias layer. **Plan 2 migrates and removes them.** The only thing that must NOT match is any reference to the deleted `useAppearance`/`AppearanceTabs`/`initializeTheme` symbols.

- [ ] **Step 3: Manual visual sweep**

With the dev server running, visit at minimum: `/dashboard`, `/notes`, `/finance`, `/tags`, `/settings/appearance`, `/login`. Confirm:
- Near-black canvas, layered dark surfaces, purple accents.
- No white/light flashes on load (dark-only shell).
- Fonts render as Inter (body) / Inter Tight (headings) — verify no Rubik fallback (open DevTools → Network → filter "rubik", expect zero requests; fonts served from `/assets` via fontsource).
- Active sidebar item is purple; focus rings are purple (`#A970FF`).

- [ ] **Step 4: Report**

Report completion of Plan 1 to the user. Do **not** commit unless the user explicitly approves. Pause here. Plan 2 (page-by-page restyling + dead-code deletion) is written next, after the user reviews the substrate.

---

## Self-Review Notes

- **Spec coverage (Plan 1 scope = Phase 1 + Phase 2):**
  - Phase 1 (Foundation): tokens (Task 2), fonts (Tasks 1, 4), `motion.css` tune (Task 6), `app.blade.php` cleanup (Task 3), dark-class machinery removal (Tasks 4, 5). ✓
  - Phase 2 (Shell + primitives): button (Task 7), badge + live (Task 8), sidebar fix (Task 9), card (Task 10), FlashMessage (Task 11), AppSidebar (Task 12). Alert/Input auto-update via tokens (verified: they use only semantic utilities). AuthLayout/AppSidebarLayout/AppSidebarHeader auto-update via `theme-bg`/`bg-sidebar` aliases (no targeted edit needed in Plan 1).
- **Phase 3-5 (page restyling + dead-code deletion) are explicitly deferred to Plan 2** — they depend on reading each page's current markup and are repetitive pattern work best planned after the substrate lands.
- **Placeholder scan:** none. Every code step contains complete code.
- **Type/name consistency:** tokens referenced in cva (`bg-primary-hover`, `bg-popover`, `bg-muted`, `text-primary`, `bg-destructive`, `text-success`, `bg-primary/15`) are all defined via `@theme` aliases in Task 2. The `live` badge variant and `.tv-live-dot` class are both defined and cross-referenced.
