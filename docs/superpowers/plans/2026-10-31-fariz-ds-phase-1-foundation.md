# Fariz DS — Phase 1: Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Install the Fariz DS foundation in Soul — tokens, type, motion, theme (dark default + light + auto, no flash) — while every existing page keeps rendering correctly through a temporary bridge.

**Architecture:** Fariz DS tokens are copied from fariz.dev and become the primary Tailwind theme (`bg-canvas`, `text-ink`, `bg-tile-lime`, `text-label`, …). A `bridge.css` maps every legacy shadcn/"quiet study" variable and color name onto those tokens so un-migrated pages restyle automatically and nothing breaks. The theme composable is rewritten to the fariz.dev model (`localStorage.theme` = `dark|light|system`, `data-theme="light"`, `.dark` mirrored) with a pre-paint script in both Blade roots.

**Tech Stack:** Laravel 13 + Inertia 3 + Vue 3.5 + TypeScript 6, Tailwind CSS 4.3 (`@theme`), Vite 8, `@fontsource`, Pest 5; adds Vitest + `@vue/test-utils` + jsdom for frontend unit tests.

**Spec:** `docs/superpowers/specs/2026-10-31-fariz-ds-redesign-design.md` (§2 Foundation, §7 phase 1, §8 verification)

**Branch:** `feat/fariz-ds-1-foundation`, based on `feat/fariz-ds` (contains the spec + plan, itself on `chore/upgrade-deps`). Rebase onto `main` once the upgrade PR is merged; PR into `main`.

**Source of truth for copied files:** `/home/fariz/projects/fariz/farizink.github.io` (fariz.dev). Copy, don't retype.

## Global Constraints

- Dark is the default theme. Light = `<html data-theme="light">`. `system` follows `prefers-color-scheme`. `.dark` class is mirrored on `<html>` whenever the resolved theme is dark.
- `localStorage` key is `theme`; values `dark | light | system`; any other/missing value ⇒ `dark`.
- `<meta name="theme-color">`: `#09070f` (dark) / `#f0edf7` (light).
- Fonts: Space Grotesk (display + sans) and IBM Plex Mono (400, 500), self-hosted via `@fontsource` — no Google/Bunny font requests.
- Token values are copied verbatim from `farizink.github.io/src/styles/fariz-tokens.css`; do not edit values.
- Motion tokens: durations 90 / 140 / 200 / 240 ms, stagger 35 ms; easings soft `cubic-bezier(0.2,0.8,0.2,1)`, spring `cubic-bezier(0.34,1.56,0.64,1)`, smooth `cubic-bezier(0.4,0,0.2,1)`, exit `cubic-bezier(0.4,0,1,1)`.
- No page/component markup is redesigned in this phase (that is phases 2–6). Only CSS foundations, the theme composable and its two existing consumers, Blade roots, and `app.ts` font/progress wiring change.
- Filament (`/filament`) untouched.
- Build (`npm run build`, `npm run build:ssr`), ESLint (0 errors), Pint, Pest (no new failures vs. the 16 pre-existing) must pass; vue-tsc total errors ≤ 78 and 0 in new files.

### Plan decisions refining the spec (bridge phase only)

- `--border` maps to `--bg-control` (a faint hairline) and `--input` to `--bg-control-hover`, **not** `transparent`: legacy inputs are `bg-transparent border-input`, and a transparent border would make them invisible until their page is migrated. Borders disappear for real when pages move to `ds/` components.
- `motion.css` (`.tv-*` utilities used in 11 files) and the `.perf-mode` / `.animate-fade-in` / `.scrollbar-thin` utilities stay, moved into `bridge.css`, because their consumers are rebuilt in later phases. They are deleted with the bridge in phase 7. `.text-primary-gradient` / `.bg-primary-gradient` are deleted now (re-pointed to flat `color: var(--accent-text)` / `background: var(--accent)` under the same class names in the bridge so callers don't break).

## Review Focus

- `localStorage` throws (Safari private mode, blocked storage) → theme resolves to dark, nothing throws, setter still applies the DOM change.
- Legacy stored values from the old Soul theme (`'light'`, `'dark'`) keep working; garbage values (`'blue'`, `''`) resolve to dark.
- `system` mode while the OS flips light↔dark with the app open → DOM, `.dark` mirror and `theme-color` update live; changes in explicit modes are ignored.
- SSR (`resources/js/ssr.ts`) imports `useTheme` with no `window`/`document` → no throw; returns dark.
- Pages still using legacy classes (`bg-surface-1`, `text-ink-subdued`, `bg-primary`, `border-border`, `text-gold`, `dark:` variants) render with sensible Fariz colors in both themes — no transparent text, invisible inputs or white-on-white.

---

## File Structure

| File | Responsibility |
|---|---|
| `resources/css/fariz-tokens.css` (create) | Verbatim copy of fariz.dev tokens: theme variables, `@custom-variant dark/light`, `@theme inline`, type + duration `@utility`s. |
| `resources/css/fariz-components.css` (create) | Verbatim copy of fariz.dev `.fz-*` component/motion CSS + the `.prose` block from fariz.dev `src/app.css`, selection & scrollbar base rules. |
| `resources/css/bridge.css` (create, temporary) | Legacy variable + color-name aliases onto Fariz tokens; legacy radius names; legacy utilities moved from `app.css`; `motion.css` contents. |
| `resources/css/app.css` (rewrite) | Import order + Soul-only base layer (body, headings, tabular-nums, reduced-motion global). |
| `resources/css/motion.css` (delete) | Contents moved into `bridge.css`. |
| `resources/js/lib/motion.ts` (modify) | Existing `prefersReducedMotion`/`motionAllowed` + ported `DURATION`, `EASE`, `dur()`. |
| `resources/js/components/ds/tones.ts` (create) | Port of fariz.dev `tones.ts` (tone → class maps) for phase 2 components. |
| `resources/js/composables/useTheme.ts` (rewrite) | Fariz theme model. |
| `resources/js/components/ThemeToggle.vue`, `resources/js/pages/settings/Appearance.vue` (modify) | Adapt to new `useTheme` API; Appearance gains the `system` option. No visual redesign. |
| `resources/views/app.blade.php`, `resources/views/excalidraw/layout.blade.php` (modify) | `theme-color` meta, pre-paint background + theme script; drop Bunny font link. |
| `resources/js/app.ts` (modify) | Font imports, drop `motion.css` import, progress color. |
| `vitest.config.ts`, `resources/js/test/setup.ts` (create) | Frontend unit-test harness. |
| `tests/Feature/ThemeBootstrapTest.php` (create) | Asserts pre-paint theme bootstrapping in both Blade roots. |

---

### Task 1: Tokens, component CSS, fonts and the bridge

**Files:**
- Create: `resources/css/fariz-tokens.css`, `resources/css/fariz-components.css`, `resources/css/bridge.css`
- Rewrite: `resources/css/app.css`
- Delete: `resources/css/motion.css`
- Modify: `resources/js/app.ts:6-12` (imports), `resources/js/app.ts:41-43` (progress), `package.json`

**Interfaces:**
- Produces (Tailwind classes later phases rely on): colors `canvas card sunken raised control control-hover overlay ink ink-muted accent accent-hover accent-text ink-on-accent tile-deep tile-violet tile-lilac tile-lime tile-void ink-on-dark ink-on-dark-muted ink-on-bright live negative focus-ring`; radii `rounded-sm|md|lg|pill` (10/16/24/999px); shadows `shadow-lift`, `shadow-pop`; type utilities `text-display-xl text-display text-title text-body-lg text-body text-body-sm text-label text-code`; `duration-instant|fast|base|slow`; `ease-soft|spring|smooth|exit`; fonts `font-display font-sans font-mono`; CSS classes `.fz-*` and `.prose` from fariz.dev.

- [ ] **Step 1: Swap font packages**

```bash
npm uninstall @fontsource-variable/inter @fontsource-variable/inter-tight @fontsource-variable/jetbrains-mono @fontsource-variable/fraunces
npm install @fontsource-variable/space-grotesk@^5.3.0 @fontsource/ibm-plex-mono@^5.3.0
```

In `resources/js/app.ts` replace the five font imports with:

```ts
import '@fontsource-variable/space-grotesk';
import '@fontsource/ibm-plex-mono/400.css';
import '@fontsource/ibm-plex-mono/500.css';
```

Remove `import '../css/motion.css';`. Set `progress: { color: 'var(--accent)' }`.

- [ ] **Step 2: Copy the token file**

```bash
cp /home/fariz/projects/fariz/farizink.github.io/src/styles/fariz-tokens.css resources/css/fariz-tokens.css
```

Prepend a header comment: source path, copy date `2026-10-31`, "Do not edit values here — re-copy from fariz.dev to sync." The only allowed edit: font-family stacks must name `"Space Grotesk Variable"` first (the `@fontsource-variable` family name), then `"Space Grotesk"`, then the original fallbacks; mono stays `"IBM Plex Mono"` first.

- [ ] **Step 3: Build `fariz-components.css`**

Copy `farizink.github.io/src/styles/fariz-components.css` verbatim, then append the `.prose` rules from `farizink.github.io/src/app.css` (the prose block only — not `.btn/.input/.card` and friends; Soul gets those as Vue components in phase 2). Also append from fariz `src/app.css`: the global `::selection` rule (lines ~16–19), the `::-webkit-scrollbar*` rules (lines ~20–37), and the block that disables `animate-ping`/`animate-pulse`/`animate-bounce` (starting at line ~44, `[class*='animate-ping'], …`) together with its `prefers-reduced-motion` rule if adjacent.

- [ ] **Step 4: Write `bridge.css`**

Header comment: "TEMPORARY — legacy aliases so un-migrated pages render with Fariz tokens. Delete in phase 7."

Contents:
1. Legacy raw variables on `:root` (values switch automatically because the targets are theme-aware):

| legacy | → | legacy | → |
|---|---|---|---|
| `--background` | `var(--bg-canvas)` | `--foreground` | `var(--ink)` |
| `--card` | `var(--bg-card)` | `--card-foreground` | `var(--ink)` |
| `--popover` | `var(--bg-raised)` | `--popover-foreground` | `var(--ink)` |
| `--secondary`, `--muted` | `var(--bg-control)` | `--secondary-foreground` | `var(--ink)` |
| `--muted-foreground`, `--subdued` | `var(--ink-muted)` | `--ink-secondary` | `var(--ink)` |
| `--canvas-soft` | `var(--bg-sunken)` | `--canvas-cream` | `var(--bg-canvas)` |
| `--primary` | `var(--accent)` | `--primary-foreground`, `--accent-foreground`, `--destructive-foreground` | `var(--ink-on-accent)` |
| `--primary-hover`, `--primary-pressed` | `var(--accent-hover)` | `--primary-deep` | `var(--tile-deep)` |
| `--primary-soft` | `var(--accent-text)` | `--primary-subdued` | `var(--bg-control)` |
| `--destructive`, `--ruby` | `var(--negative)` | `--success` | `var(--live)` |
| `--gold`, `--warning` | `var(--accent-text)` | `--brand-dark-900` | `var(--tile-void)` |
| `--magenta` | `var(--tile-violet)` | `--lemon` | `var(--tile-lime)` |
| `--border` | `var(--bg-control)` | `--input` | `var(--bg-control-hover)` |
| `--ring` | `var(--focus-ring)` | `--chart-1..5` | accent, negative, live, tile-lime, tile-lilac |
| `--sidebar-background` | `var(--bg-card)` | `--sidebar-foreground` | `var(--ink)` |
| `--sidebar-primary` | `var(--accent)` | `--sidebar-primary-foreground` | `var(--ink-on-accent)` |
| `--sidebar-accent` | `var(--bg-control)` | `--sidebar-accent-foreground` | `var(--ink)` |
| `--sidebar-border` | `var(--bg-control)` | `--sidebar-ring` | `var(--focus-ring)` |

Do **not** redefine `--accent` (Fariz owns that name).

2. An `@theme inline` block re-declaring every legacy color name from the old `app.css` that Fariz tokens don't define (`--color-background`, `-foreground`, `-card-foreground`, `-popover(-foreground)`, `-surface-1/2/3`, `-canvas-soft`, `-canvas-cream`, `-ink-subdued`, `-ink-secondary`, `-primary(*)`, `-on-primary`, `-secondary(*)`, `-muted(*)`, `-subdued`, `-accent-foreground`, `-destructive(*)`, `-danger`, `-gold`, `-channel-points`, `-success`, `-warning`, `-brand-dark-900`, `-ruby`, `-magenta`, `-lemon`, `-border`, `-input`, `-ring`, `-chart-1..5`, `-sidebar*`) pointing at the legacy raw variables above. Do not redeclare names Fariz defines (`canvas`, `card`, `ink`, `ink-muted`, `accent`, …).
3. Legacy radii not in Fariz: `--radius-xs: 6px; --radius-xl: 24px; --radius: 16px;` inside `@theme inline`.
4. Moved verbatim from old `app.css`: `.animate-fade-in` (+ `--delay` variant and its keyframes), `.animate-status-pulse`, `.scale-in`, `.scrollbar-thin`, `.perf-mode` rules. `.text-primary-gradient` → `color: var(--accent-text)`; `.bg-primary-gradient` → `background: var(--accent)` (flat, no gradient).
5. Entire `motion.css` contents, with its `var(--primary)` / `var(--destructive)` references left as-is (bridged).

- [ ] **Step 5: Rewrite `app.css`**

```css
@import 'tailwindcss';
@import 'tw-animate-css';
@import './fariz-tokens.css';
@import './fariz-components.css' layer(components);
@import './bridge.css';

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';
```

Then a `@layer base` with only: `*` → `border-color: var(--border)` (bridge) and `outline-color: var(--focus-ring)`; `html` antialiased; `body` → `bg-canvas text-ink font-sans`; `h1,h2,h3` → `font-display`, weight 600, `letter-spacing: -0.01em`; `.tabular-nums` → `font-feature-settings: 'tnum'`; `:focus-visible` → `outline: 2px solid var(--focus-ring); outline-offset: 2px`. No Fraunces weights, no `ss01`.

- [ ] **Step 6: Verify the build and the compiled tokens**

Run: `npm run build && grep -o -- '--bg-canvas:#09070f' public/build/assets/app-*.css | head -1 && grep -c 'Fraunces\|Inter Variable\|JetBrains' public/build/assets/app-*.css`
Expected: build passes, `--bg-canvas:#09070f` printed, the count prints `0`.

Run: `npm run build:ssr` → passes. `ls public/build/assets | grep -E '^(lucide|reka-ui)-'` → both chunks still present.

- [ ] **Step 7: Commit**

```bash
git add resources/css resources/js/app.ts package.json package-lock.json bun.lock
git commit -m "feat(ds): add Fariz DS tokens, fonts and legacy bridge"
```

(Regenerate `bun.lock` with `bun install --lockfile-only` before committing.)

---

### Task 2: Frontend test harness, motion helpers and tone maps

**Files:**
- Create: `vitest.config.ts`, `resources/js/test/setup.ts`, `resources/js/components/ds/tones.ts`, `resources/js/lib/motion.test.ts`, `resources/js/components/ds/tones.test.ts`
- Modify: `resources/js/lib/motion.ts`, `package.json` (scripts + devDeps), `composer.json` (`test` script)

**Interfaces:**
- Produces:
  - `resources/js/lib/motion.ts`: `DURATION: { instant: 90; fast: 140; base: 200; slow: 240; stagger: 35 }` (`as const`), `EASE: { soft: string; spring: string; smooth: string; exit: string }` (CSS `cubic-bezier(...)` strings, not functions — Vue uses CSS transitions), `dur(ms: number): number`, plus existing `prefersReducedMotion(): boolean`, `motionAllowed(): boolean` unchanged.
  - `resources/js/components/ds/tones.ts`: `type Tone = 'surface'|'deep'|'violet'|'lilac'|'lime'|'accent'|'void'`, `type TileTone = 'deep'|'violet'|'lilac'|'lime'`, `toneClass`, `labelClass`, `mutedClass: Record<Tone,string>`, `tileClass: Record<TileTone,string>`, `colSpanClass`, `rowSpanClass` — copied from fariz.dev `src/lib/components/ds/tones.ts` minus `categoryTone` (tools-only, not needed).
  - `npm run test:js` → `vitest run`.

- [ ] **Step 1: Install and configure Vitest**

```bash
npm install -D vitest@^4 @vue/test-utils@^2.4 jsdom@^27
```

(Use the latest versions that install without peer conflicts against Vite 8; adjust majors if npm reports a conflict.)

`vitest.config.ts`: `defineConfig` with `@vitejs/plugin-vue`, `resolve.alias['@'] = resources/js`, `test: { environment: 'jsdom', include: ['resources/js/**/*.test.ts'], setupFiles: ['resources/js/test/setup.ts'] }`. Do not reuse `vite.config.ts` (laravel + wayfinder plugins shell out to artisan).

`setup.ts`: provide a `matchMedia` stub factory `mockMatchMedia(matches: Record<string, boolean>)` exported for tests (jsdom lacks `matchMedia`), installing a default where every query is `false`; `afterEach` clears `localStorage`, `document.documentElement` attributes/classes, and `<head>` meta tags.

Add `"test:js": "vitest run"` to `package.json` scripts; append `npm run test:js` to the `composer test` script after Pest.

- [ ] **Step 2: Write failing tests**

`resources/js/lib/motion.test.ts`:

```ts
it('exposes Fariz DS durations', () => {
  expect(DURATION).toEqual({ instant: 90, fast: 140, base: 200, slow: 240, stagger: 35 });
});
it('exposes easings as CSS cubic-bezier strings', () => {
  expect(EASE.spring).toBe('cubic-bezier(0.34, 1.56, 0.64, 1)');
  expect(EASE.exit).toBe('cubic-bezier(0.4, 0, 1, 1)');
});
it('dur returns the duration when motion is allowed', () => { expect(dur(200)).toBe(200); });
it('dur collapses to 0 under prefers-reduced-motion', async () => {
  mockMatchMedia({ '(prefers-reduced-motion: reduce)': true });
  vi.resetModules();
  const m = await import('./motion');
  expect(m.dur(200)).toBe(0);
  expect(m.motionAllowed()).toBe(false);
});
```

`resources/js/components/ds/tones.test.ts`:

```ts
it('pairs every tone with its ink', () => {
  expect(toneClass.lime).toBe('bg-tile-lime text-ink-on-bright');
  expect(toneClass.void).toBe('bg-tile-void text-ink-on-dark');
  expect(toneClass.accent).toBe('bg-accent text-ink-on-accent');
});
it('collapses spans above 2 to full width on mobile', () => {
  expect(colSpanClass[3]).toBe('col-span-2 md:col-span-3');
  expect(colSpanClass[4]).toBe('col-span-2 md:col-span-4');
});
```

- [ ] **Step 3: Run to verify failure**

Run: `npm run test:js`
Expected: FAIL — `DURATION`/`EASE`/`dur` not exported; `./tones` not found.

- [ ] **Step 4: Implement**

Add `DURATION`, `EASE`, `dur()` to `lib/motion.ts` (`dur` uses the existing module-level `reducedMotion`). Create `tones.ts` as specified in Interfaces.

- [ ] **Step 5: Run to verify pass**

Run: `npm run test:js` → all pass. Run: `npx eslint resources/js/lib resources/js/components/ds vitest.config.ts` → 0 errors.

- [ ] **Step 6: Commit**

```bash
git add vitest.config.ts resources/js/test resources/js/lib/motion.ts resources/js/lib/motion.test.ts resources/js/components/ds package.json package-lock.json bun.lock composer.json
git commit -m "feat(ds): add vitest harness, motion tokens and tone maps"
```

---

### Task 3: Theme model — composable, consumers and pre-paint bootstrap

**Files:**
- Rewrite: `resources/js/composables/useTheme.ts`
- Create: `resources/js/composables/useTheme.test.ts`, `tests/Feature/ThemeBootstrapTest.php`
- Modify: `resources/js/components/ThemeToggle.vue`, `resources/js/pages/settings/Appearance.vue` (theme options only), `resources/views/app.blade.php`, `resources/views/excalidraw/layout.blade.php`

**Interfaces:**
- Consumes: `mockMatchMedia` from `resources/js/test/setup.ts` (Task 2).
- Produces (`resources/js/composables/useTheme.ts`):
  - `type ThemeMode = 'dark' | 'light' | 'system'`
  - `type ResolvedTheme = 'dark' | 'light'`
  - `useTheme(): { mode: Readonly<Ref<ThemeMode>>; resolved: Readonly<Ref<ResolvedTheme>>; setMode(m: ThemeMode): void; toggle(): void }` — `toggle()` sets the explicit opposite of `resolved`.
  - Module-level singleton state; safe to import under SSR (no `window`/`document` access at import or call time when absent; returns `mode = 'dark'`, `resolved = 'dark'`).
  - DOM contract: resolved light ⇒ `html[data-theme="light"]`, no `.dark`; resolved dark ⇒ no `data-theme` attribute, `.dark` present; `meta[name="theme-color"]` content `#f0edf7` / `#09070f` (create the meta if missing).
  - In `system` mode it listens to `(prefers-color-scheme: light)` changes and re-applies.

- [ ] **Step 1: Write failing composable tests** (`useTheme.test.ts`; each test `vi.resetModules()` and re-imports so the singleton is fresh)

```ts
it('defaults to dark with .dark mirrored and dark theme-color', ...)
  // mode 'dark', resolved 'dark', html has class 'dark', no data-theme, meta content '#09070f'
it('restores a stored light mode', ...)            // localStorage.theme='light' → data-theme='light', no .dark, meta '#f0edf7'
it('treats unknown stored values as dark', ...)    // 'blue' and '' → resolved 'dark'
it('setMode persists and applies', ...)            // setMode('light') → localStorage.theme==='light', data-theme='light'
it('system mode follows the OS and live changes', ...)
  // mockMatchMedia light=true, setMode('system') → resolved 'light'; fire change to false → resolved 'dark', .dark present
it('ignores OS changes in explicit modes', ...)    // setMode('dark'), fire OS light change → still dark
it('toggle flips to the explicit opposite', ...)   // from system+OS light: toggle() → mode 'dark'
it('survives localStorage throwing', ...)          // stub getItem/setItem to throw → resolved 'dark'; setMode('light') still sets data-theme
```

Plus an SSR test file `useTheme.ssr.test.ts` with `// @vitest-environment node`: importing and calling `useTheme()` does not throw and yields `resolved.value === 'dark'`.

- [ ] **Step 2: Write failing Pest test** (`tests/Feature/ThemeBootstrapTest.php`, use `$this->withoutVite()`)

```php
it('bootstraps the dark-default theme before paint on Inertia pages', function () {
    $html = $this->withoutVite()->get('/login')->assertOk()->getContent();
    expect($html)
        ->toContain('<meta name="theme-color" content="#09070f">')
        ->toContain("localStorage.getItem('theme') || 'dark'")
        ->toContain("dataset.theme = 'light'")
        ->not->toContain('fonts.bunny.net');
});

it('bootstraps the same theme on the Excalidraw share page', function () {
    $drawing = Drawing::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Public sketch',
        'data' => ['elements' => [], 'appState' => new stdClass, 'files' => new stdClass],
        'is_public' => true,
    ]);
    $html = $this->withoutVite()->get(route('excalidraw.share', $drawing))->assertOk()->getContent();
    expect($html)
        ->toContain('<meta name="theme-color" content="#09070f">')
        ->toContain("localStorage.getItem('theme') || 'dark'")
        ->not->toContain('fonts.bunny.net');
});
```

(`Drawing` has no factory. Match the `create()` attributes to `Drawing::$fillable` and its casts; `Web\DrawingController::show` returns 404 unless `is_public` is true.)

- [ ] **Step 3: Run to verify failure**

Run: `npm run test:js -- useTheme` → FAIL (old API). Run: `./mayo artisan test --filter=ThemeBootstrap` → FAIL (old script, Bunny link).

- [ ] **Step 4: Implement `useTheme.ts`** per the Interfaces contract. Mode parsing: `'light' | 'system'` are kept, anything else ⇒ `'dark'` (so legacy `'dark'` and `'light'` values still work).

- [ ] **Step 5: Pre-paint bootstrap in both Blade roots**

In `app.blade.php` and `excalidraw/layout.blade.php`, replace the existing theme `<style>`/`<script>` with: `<meta name="theme-color" content="#09070f">`; a style `html{background-color:#09070f}html[data-theme="light"]{background-color:#f0edf7}`; and the fariz.dev script from `farizink.github.io/index.html` (the `try { var t = localStorage.getItem('theme') || 'dark'; … }` block), verbatim. In the Excalidraw layout also remove the `@class(['dark' => …])` attribute on `<html>` and the two `fonts.bunny.net` `<link>` tags.

- [ ] **Step 6: Adapt consumers (no redesign)**

- `ThemeToggle.vue`: `const { resolved, toggle } = useTheme();` — replace `theme` with `resolved` in the template.
- `Appearance.vue`: `const { mode, setMode } = useTheme();` — options become `dark` (Moon, "Dark"), `light` (Sun, "Light"), `system` (Monitor, "Auto"); selection compares against `mode`; click calls `setMode`.

- [ ] **Step 7: Run to verify pass**

Run: `npm run test:js` → all pass. Run: `./mayo artisan test --filter=ThemeBootstrap` → pass. Run: `npx vue-tsc --noEmit 2>&1 | grep -E 'useTheme|ThemeToggle|Appearance'` → no output.

- [ ] **Step 8: Commit**

```bash
git add resources/js/composables resources/js/components/ThemeToggle.vue resources/js/pages/settings/Appearance.vue resources/views tests/Feature/ThemeBootstrapTest.php
git commit -m "feat(ds): dark-default theme model with pre-paint bootstrap"
```

---

### Task 4: Phase verification and PR

**Files:** none new (fixes only if a check fails).

- [ ] **Step 1: Full checks**

Run each; all must meet the expectation:
- `npm run build && npm run build:ssr` → success.
- `npx eslint .` → 0 errors.
- `npm run test:js` → all pass.
- `composer test` → Pint clean; Pest failures are exactly the 16 pre-existing ones (`NoteApiTest` ×7, `TagApiTest` ×7, `RegistrationTest` ×2); `ThemeBootstrapTest` passes.
- `npx vue-tsc --noEmit 2>&1 | grep -c 'error TS'` → ≤ 78.

- [ ] **Step 2: Visual check of the bridge**

Run the app (`composer dev`), log in, and screenshot at 1280×800 and 375×812, in dark and light (switch via Settings → Appearance): `/login`, `/dashboard`, `/notes`, `/finance`, `/settings/appearance`, `/excalidraw`. Pass criteria: Space Grotesk/IBM Plex Mono render; canvas `#09070f` (dark) / `#f0edf7` (light); every input, button label and body text is visible with readable contrast; no flash of the wrong theme on hard reload in either theme (reload with DevTools CPU throttling ×4). Fix any bridge mapping that produces invisible or unreadable UI, then re-run Step 1.

- [ ] **Step 3: Push and open PR**

```bash
git push -u origin feat/fariz-ds-1-foundation
```

Open a PR into `main` (after the upgrade PR merges; rebase first): title `feat(ds): Fariz DS foundation — tokens, type, motion, theme`, body summarising tokens/bridge/theme, the two bridge-phase spec refinements above, and the check results. If `gh` is unavailable, give the user the compare URL `https://github.com/FarizInk/soul/compare/main...feat/fariz-ds-1-foundation`.
