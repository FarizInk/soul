# Soul × Twitch Redesign — Plan 2: Page Polish + Landing Merge + Dead-Code Cleanup

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Take the Plan-1 Twitch substrate (already rendering dark/Twitch across all pages via the token + alias layer) and apply page-specific Twitch DNA, merge the landing pages, swap favorites to the gold accent, fix the broken `file-share` import, and delete verified-dead starter-kit code.

**Architecture:** Plan 1 made every page render Twitch automatically. Plan 2 adds the polish the alias layer cannot capture (mono/tabular numbers on Dashboard + Finance, gold favorite accents, Spotify live-pulse, the landing-page hero/CTA/stats merge), corrects two audit errors (`AlertError` is alive; `Index.vue` is the dead landing, `Home.vue` is live), and removes dead code. The `themed-*`/`s-*` alias migration + alias-layer deletion is **deferred to Plan 3** (invisible cleanup, separate risk).

**Tech Stack:** Laravel 12 (YALR class-based routes in `app/Http/Routes/*.php`), Inertia v3, Vue 3 `<script setup>`, Tailwind v4 tokens from Plan 1.

**Spec reference:** `docs/superpowers/specs/2026-07-05-twitch-redesign-design.md` (Section 6: Page Treatments).

**Scope guardrails (same as Plan 1):**
- **DO NOT touch** `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, `resources/views/excalidraw/`, `resources/views/scribe/`.
- **DO NOT auto-commit.** Stage nothing; leave changes in the working tree.
- **Verification:** `npm run build` must succeed; `npx eslint <changed-files>` must be exit 0. No Vue unit tests exist — do not invent any. Manual visual check is the user's (no commit happens without their say-so).
- **Audit corrections (verified):** `AlertError.vue` is **alive** (used by both 2FA components) — do NOT delete. `Index.vue` is the **dead** landing; `Home.vue` is **live** (`WebHomeRoute` renders `Home`). This plan merges them per the user's choice (option A): Index becomes the live landing, Home is deleted.

**Reduced-motion:** all added motion (logo glow, Spotify live-pulse) is already gated by `motionAllowed()` / `prefers-reduced-motion` via the `motion.css` from Plan 1. No new unguarded motion.

---

## Task 1: Delete verified-dead starter-kit code

All entries below were grep-verified to have **zero** references (see Plan-2 prep notes). `AlertError.vue`, `Home.vue` (until Task 2 renames the route), and `Index.vue` (until Task 2 adopts it) are NOT in this list.

**Files:**
- Delete: `resources/js/pages/Welcome.vue`
- Delete: `resources/js/components/AppHeader.vue`
- Delete: `resources/js/layouts/app/AppHeaderLayout.vue`
- Delete: `resources/js/components/NavMain.vue`
- Delete: `resources/js/components/NavUser.vue`
- Delete: `resources/js/components/NavFooter.vue`
- Delete: `resources/js/components/PlaceholderPattern.vue`
- Delete: `resources/js/layouts/auth/AuthCardLayout.vue`
- Delete: `resources/js/layouts/auth/AuthSplitLayout.vue`
- Modify: `components.json` (drop the stale `tailwind.config.js` alias)

- [ ] **Step 1: Re-verify each file is unreferenced before deleting**

Run this and confirm each `--- X ---` block prints `0`:
```bash
cd /home/tungau/projects/fariz/soul
for f in pages/Welcome components/AppHeader layouts/app/AppHeaderLayout components/NavMain components/NavUser components/NavFooter components/PlaceholderPattern layouts/auth/AuthCardLayout layouts/auth/AuthSplitLayout; do
  base=$(basename "$f")
  cnt=$(grep -rn "$base" resources/js resources/views app/ 2>/dev/null | grep -v "resources/js/$f\.vue" | wc -l)
  echo "$base: $cnt"
done
```
Any non-zero count → STOP and report; do not delete that file.

- [ ] **Step 2: Delete the files**

```bash
git rm resources/js/pages/Welcome.vue \
  resources/js/components/AppHeader.vue \
  resources/js/layouts/app/AppHeaderLayout.vue \
  resources/js/components/NavMain.vue \
  resources/js/components/NavUser.vue \
  resources/js/components/NavFooter.vue \
  resources/js/components/PlaceholderPattern.vue \
  resources/js/layouts/auth/AuthCardLayout.vue \
  resources/js/layouts/auth/AuthSplitLayout.vue
```

- [ ] **Step 3: Drop the stale `tailwind.config.js` reference in `components.json`**

Read `components.json`. If it contains a `"tailwind":` or `"tailwind.config":` field pointing at `tailwind.config.js` (which does not exist on disk — Tailwind v4 uses CSS `@theme`), remove that field. Leave every other field unchanged. If the field is already absent, skip.

- [ ] **Step 4: Build + grep**

```bash
npm run build 2>&1 | tail -2
grep -rn "AppHeader\|NavMain\|NavUser\|NavFooter\|PlaceholderPattern\|AuthCardLayout\|AuthSplitLayout\|Welcome" resources/js resources/views app/Http 2>/dev/null | grep -v excalidraw || echo "clean"
```
Build must succeed; grep should print `clean` (ignoring the `Welcome back` string in `Login.vue`, which is copy, not a component reference — if that's the only hit, it's fine).

- [ ] **Step 5: Report.** No commit.

---

## Task 2: Landing merge — Index becomes the live landing; Home deleted

Merge `Home.vue`'s CTA + stats + props into `Index.vue` (keeping Index's rotating-tagline hero + glow logo), switch the backend render target from `Home` to `Index`, then delete `Home.vue`.

**Files:**
- Modify (full rewrite): `resources/js/pages/Index.vue`
- Modify: `app/Http/Routes/WebHomeRoute.php` (render `Home` → `Index`)
- Modify: `app/Http/Controllers/Web/HomeController.php` (render `Home` → `Index`) — if it exists and renders Home
- Delete: `resources/js/pages/Home.vue`

- [ ] **Step 1: Rewrite `resources/js/pages/Index.vue` with the merged landing**

Use the Write tool to replace the entire file with:

```vue
<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Ghost, BookOpen, Folder, ArrowRight } from 'lucide-vue-next';
import { ref, computed, onMounted, onUnmounted } from 'vue';

defineProps<{
    canRegister?: boolean;
    stats?: {
        notesCount: number;
        tagsCount: number;
        recentNotes: Array<{
            id: string;
            name: string;
            description: string | null;
            tags: Array<{ id: string; name: string; color: string }>;
        }>;
    };
}>();

const page = usePage();
const isLoggedIn = computed(() => !!page.props.auth?.user);

const sentences = [
    'What brings you here?',
    'This place is awful',
    'Cold, dark, freeze, Symbol of death',
    'But, this is me.',
];

const currentIndex = ref(0);
const isVisible = ref(true);
let intervalId: number | null = null;

const nextSentence = () => {
    isVisible.value = false;
    setTimeout(() => {
        currentIndex.value = (currentIndex.value + 1) % sentences.length;
        isVisible.value = true;
    }, 500);
};

onMounted(() => {
    intervalId = window.setInterval(nextSentence, 3000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>
    <Head title="Soul" />

    <div class="bg-background relative flex min-h-[100dvh] flex-col">
        <div class="relative z-10 flex flex-1 flex-col">
            <!-- Hero -->
            <section class="flex flex-1 flex-col items-center justify-center px-6 py-16">
                <div class="animate-fade-in mx-auto max-w-4xl text-center">
                    <Link
                        :href="isLoggedIn ? '/dashboard' : '/login'"
                        class="group relative mb-8 inline-flex cursor-pointer items-center justify-center"
                    >
                        <div
                            class="bg-primary absolute inset-0 rounded-3xl opacity-20 blur-xl transition-opacity duration-300 group-hover:opacity-40"
                        />
                        <div
                            class="bg-primary relative flex h-24 w-24 items-center justify-center rounded-3xl transition-all duration-300 group-hover:scale-110"
                        >
                            <Ghost :size="48" class="text-primary-foreground" />
                        </div>
                    </Link>

                    <h1 class="text-foreground text-5xl font-black tracking-tight sm:text-7xl">
                        Domain of
                        <span class="text-primary-gradient">Silence</span>
                    </h1>

                    <p
                        class="text-muted-foreground mx-auto mb-10 flex min-h-[4.5rem] max-w-2xl items-center justify-center text-xl sm:text-2xl"
                    >
                        <transition
                            enter-active-class="transition-all duration-500 ease-out"
                            enter-from-class="opacity-0 translate-y-8"
                            enter-to-class="opacity-100 translate-y-0"
                            leave-active-class="transition-all duration-500 ease-in"
                            leave-from-class="opacity-100 translate-y-0"
                            leave-to-class="opacity-0 -translate-y-8"
                        >
                            <span v-if="isVisible" key="sentence" class="block">
                                {{ sentences[currentIndex] }}
                            </span>
                        </transition>
                    </p>

                    <!-- CTA -->
                    <div class="flex items-center justify-center gap-3">
                        <Link
                            :href="isLoggedIn ? '/dashboard' : '/login'"
                            class="group bg-primary text-primary-foreground inline-flex items-center gap-2 rounded-lg px-6 py-3 text-sm font-semibold shadow-sm transition-all hover:bg-primary-hover active:translate-y-px"
                        >
                            {{ isLoggedIn ? 'Dashboard' : 'Get Started' }}
                            <ArrowRight :size="18" class="transition-transform group-hover:translate-x-1" />
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Stats (public) -->
            <section v-if="stats" class="border-border border-t px-6 py-12">
                <div class="mx-auto max-w-4xl">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="card-themed p-6">
                            <div class="flex items-center gap-3">
                                <div class="bg-primary/10 flex h-10 w-10 items-center justify-center rounded-lg">
                                    <BookOpen :size="18" class="text-primary" />
                                </div>
                                <div>
                                    <p class="text-muted-foreground text-xs font-medium tracking-wider uppercase">Notes</p>
                                    <p class="text-foreground font-mono text-2xl font-bold tabular-nums">{{ stats.notesCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-themed p-6">
                            <div class="flex items-center gap-3">
                                <div class="bg-primary/10 flex h-10 w-10 items-center justify-center rounded-lg">
                                    <Folder :size="18" class="text-primary" />
                                </div>
                                <div>
                                    <p class="text-muted-foreground text-xs font-medium tracking-wider uppercase">Tags</p>
                                    <p class="text-foreground font-mono text-2xl font-bold tabular-nums">{{ stats.tagsCount || 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="stats.recentNotes && stats.recentNotes.length > 0" class="mt-6">
                        <h2 class="text-foreground mb-4 text-base font-bold">Recent Notes</h2>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div v-for="note in stats.recentNotes.slice(0, 4)" :key="note.id" class="card-themed p-4">
                                <h3 class="text-foreground mb-1 text-sm font-semibold">{{ note.name }}</h3>
                                <p class="text-muted-foreground mb-2 line-clamp-2 text-xs">
                                    {{ note.description || 'No description' }}
                                </p>
                                <div v-if="note.tags.length > 0" class="flex flex-wrap gap-1">
                                    <span
                                        v-for="tag in note.tags.slice(0, 3)"
                                        :key="tag.id"
                                        class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-medium"
                                        :style="{ backgroundColor: tag.color + '25', color: tag.color }"
                                    >
                                        {{ tag.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <footer class="border-border border-t px-6 py-6">
                <div class="mx-auto max-w-4xl text-center">
                    <p class="text-muted-foreground text-sm">
                        Built with <span class="text-gold">&hearts;</span> using Laravel & Vue 3
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>
```

Design notes (for the implementer — do not change behavior):
- `min-h-[100dvh]` (was `h-screen` in old Index — viewport-stability fix).
- Logo: purple square (`bg-primary`) + white Ghost + purple blur glow (replaces the lime). This is the "faint purple glow" from spec Section 6.
- CTA restored from `Home.vue` (was commented out in old Index), Twitch-purple button, `active:translate-y-px` tactile.
- Stats section ported from `Home.vue`; counts now `font-mono tabular-nums`; icon tiles `bg-primary/10` + `text-primary` (one-accent discipline).
- `defineProps` includes `canRegister` + `stats` (same shape as old `Home.vue`).
- Footer heart is `text-gold` (channel-points accent — warm on dark).

- [ ] **Step 2: Switch the backend render target to `Index`**

Find every `Inertia::render('Home')` and change to `Inertia::render('Index')`. Confirmed locations:
```bash
grep -rn "Inertia::render('Home')" app/
```
Expected hits: `app/Http/Routes/WebHomeRoute.php` and `app/Http/Controllers/Web/HomeController.php`. Change both to `render('Index')`. If any other file renders `Home`, change it too.

- [ ] **Step 3: Confirm the `stats` prop still resolves**

The old `Home.vue` received `stats` from the controller. After renaming the render target to `Index`, the same controller now renders `Index` with the same props — verify by reading `HomeController` (or the route class) and confirming it still passes `stats` / `canRegister` exactly as before. Do NOT change the prop logic; only the render target string changes.

- [ ] **Step 4: Delete `Home.vue`**

```bash
git rm resources/js/pages/Home.vue
```

- [ ] **Step 5: Build + lint + grep**

```bash
npm run build 2>&1 | tail -2
npx eslint resources/js/pages/Index.vue; echo "eslint exit: $?"
grep -rn "render('Home')\|pages/Home" app/ resources/js/ 2>/dev/null || echo "clean"
```
Build succeeds; eslint exit 0; grep prints `clean`.

- [ ] **Step 6: Report.** No commit. Flag for the user to visually check `/` (the landing) since this is the one new screen.

---

## Task 3: Favorites → gold accent

The spec reserves **gold** (`#FFCA28`, the `--gold` token → `text-gold` / `bg-gold` / `border-gold`) for favorites/rewards. Plan 1 aliased the old lime classes to purple, so favorite markers currently render purple. Find each favorite marker and swap to gold.

**Files (discover + edit):**
- `resources/js/pages/notes/index.vue`
- `resources/js/pages/notes/show.vue`
- `resources/js/pages/Dashboard.vue` (if it shows a favorite count)
- Any other file that renders a favorite indicator (grep in step 1)

- [ ] **Step 1: Find favorite markers**

```bash
cd /home/tungau/projects/fariz/soul
grep -rniE "favorite|fav-|star|bookmark" resources/js/pages resources/js/components | grep -iE "bg-s-lime|text-s-lime|border-s-lime|bg-primary|text-primary|bg-yellow|text-yellow" 
```
Also read `notes/index.vue` and `notes/show.vue` to locate the favorite badge/icon by context (often a `Star` lucide icon, or a `favorite` boolean on the note).

- [ ] **Step 2: Swap each favorite marker's accent to gold**

For each favorite indicator found, change its accent classes to the gold token family:
- Icon / text on favorite → `text-gold`
- Tinted background fill behind a favorite icon → `bg-gold/10`
- Favorite badge border → `border-gold/30` (or `border-gold/40`)
- Active "filter by favorites" chip → keep purple `bg-primary/15 text-primary` (it's a UI selection, not a reward signal — only the favorite DATA marker is gold)

Do NOT change non-favorite accents. If a favorite indicator shares a class with a non-favorite element, split them. Use the Edit tool per occurrence.

- [ ] **Step 3: Lint changed files**

```bash
npx eslint resources/js/pages/notes/index.vue resources/js/pages/notes/show.vue resources/js/pages/Dashboard.vue 2>&1 | tail -5; echo "exit: $?"
```
Exit 0 (the files have no pre-existing errors after Plan 1; if any appear, they are yours to fix).

- [ ] **Step 4: Build**

```bash
npm run build 2>&1 | tail -2
```

- [ ] **Step 5: Report** what you changed (file:line, old → new). No commit.

---

## Task 4: Dashboard — mono numbers + success/destructive coloring

Apply Twitch data-density: stat numbers in mono tabular figures; balances colored by sign.

**Files:**
- Modify: `resources/js/pages/Dashboard.vue`

- [ ] **Step 1: Read `Dashboard.vue`** to locate: the finance summary (balance/income/expense), the this-month income vs expense progress bars, the notes breakdown counts, storage/API-key counts, and the admin Quick Links grid.

- [ ] **Step 2: Numbers → mono + tabular**

Every numeric figure (balance, income, expense, counts, percentages) gets `font-mono tabular-nums` added to its class string. IDR currency formatting stays unchanged — only the class.

- [ ] **Step 3: Sign-based coloring for finance figures**

- Balance: positive → `text-success`, negative → `text-destructive`. If there's a "show/hide amounts" toggle, apply the color to the wrapper so it holds when the value is masked.
- Income figure → `text-success`. Expense figure → `text-destructive`.
- This-month progress bars: income bar `bg-success`, expense bar `bg-destructive` (replace any lime/red hardcoded bar fill).

- [ ] **Step 4: Quick Links tiles (admin section)**

If the Quick Links use raw themed classes, they already render via aliases. Improve only if cheap: give each tile a `tv-card` hover-lift and a purple icon tile (`bg-primary/10 text-primary`). Do not restructure the grid.

- [ ] **Step 5: Lint + build**

```bash
npx eslint resources/js/pages/Dashboard.vue 2>&1 | tail -5; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Exit 0; build succeeds.

- [ ] **Step 6: Report.** No commit.

---

## Task 5: Finance — mono amounts + income/expense coloring

**Files:**
- Modify: `resources/js/pages/finance/index.vue` (summary cards + transaction rows)

- [ ] **Step 1: Read `finance/index.vue`** to locate summary cards (income/expense/balance) and the transaction list rows.

- [ ] **Step 2: Amounts → mono + tabular**

Every transaction amount and summary figure gets `font-mono tabular-nums`.

- [ ] **Step 3: Color by type**

- Income amount → `text-success`.
- Expense amount → `text-destructive`.
- Balance: positive → `text-success`, negative → `text-destructive`.

- [ ] **Step 4: Lint + build**

```bash
npx eslint resources/js/pages/finance/index.vue 2>&1 | tail -5; echo "exit: $?"
npm run build 2>&1 | tail -2
```

- [ ] **Step 5: Report.** No commit.

---

## Task 6: Notes reader — AI Summary + prose check

**Files:**
- Modify (if needed): `resources/js/pages/notes/show.vue`

- [ ] **Step 1: Read `notes/show.vue`** to locate the AI Summary panel.

- [ ] **Step 2: AI Summary border → purple**

The AI Summary panel had a lime left-border in the old design. Plan 1's alias turns lime → purple, so it may already be purple. Confirm the border class resolves to `border-primary` (e.g. `border-s-lime` → aliased to `var(--primary)`, OR if it's a literal hex, change it to `border-primary` / `border-l-4 border-primary`). The goal: a `--primary` purple left border on the AI Summary panel. Gold stays reserved for favorites only (Task 3).

- [ ] **Step 3: Prose check**

The `.prose` styles in `app.css` were reskinned dark in Plan 1 (links `--primary`, code `--muted` bg, blockquote `--primary` border). Confirm `notes/show.vue` renders its description with the `prose` class — if it uses a different rich-text wrapper, leave it; do not restructure.

- [ ] **Step 4: Lint + build**

```bash
npx eslint resources/js/pages/notes/show.vue 2>&1 | tail -5; echo "exit: $?"
npm run build 2>&1 | tail -2
```

- [ ] **Step 5: Report** whether the border was already purple or needed a change. No commit.

---

## Task 7: Spotify — live indicator on the now-playing / SSE state

Add a real-time "live" affordance where Spotify streaming status is shown.

**Files:**
- Modify: `resources/js/pages/Spotify.vue`

- [ ] **Step 1: Read `Spotify.vue`** to find: the connection-status pill and any "now playing" / streaming indicator.

- [ ] **Step 2: Live affordance**

Where Spotify is actively connected / streaming (a real-time state, not just "authenticated"), add the Twitch live signal: a `<span class="tv-live-dot" />` (defined in `motion.css`, Plan 1) next to the word "LIVE" (never color-only), OR use `<Badge variant="live">LIVE</Badge>` (the `live` variant added in Plan 1). Pick whichever fits the existing layout; one is enough.

Keep Spotify green (`#1DB954`) ONLY for the Spotify-brand connection-status badge (it's a real brand color). All other chrome stays Twitch purple. Do not introduce a second accent elsewhere.

- [ ] **Step 3: Lint + build**

```bash
npx eslint resources/js/pages/Spotify.vue 2>&1 | tail -5; echo "exit: $?"
npm run build 2>&1 | tail -2
```

- [ ] **Step 4: Report.** No commit.

---

## Task 8: Fix `file-share/index.vue` missing `page-header` import

The audit flagged that `file-share/index.vue` imports `PageHeader` from `@/components/ui/page-header`, which does not exist. This causes a build resolution error (or a dead import).

**Files:**
- Modify: `resources/js/pages/file-share/index.vue`

- [ ] **Step 1: Read `file-share/index.vue`** and locate the `PageHeader` import + usage.

- [ ] **Step 2: Replace the missing `PageHeader` with local markup**

Remove the `import { PageHeader } from '@/components/ui/page-header'` line and replace the `<PageHeader … />` usage with an equivalent inline header: a `text-foreground` title (`text-2xl font-bold tracking-tight`) + optional `text-muted-foreground text-sm` description. Use the props already passed to `PageHeader` (title/description) as the source values.

Also remove any now-unused imports the linter flags (the file had pre-existing unused `ref`, `CardDescription`, `CardHeader`, `CardTitle` per the Plan-1 lint pass — if those are still unused, remove them so the file is lint-clean).

- [ ] **Step 3: Lint + build**

```bash
npx eslint resources/js/pages/file-share/index.vue 2>&1 | tail -5; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Exit 0; build succeeds.

- [ ] **Step 4: Report.** No commit.

---

## Task 9: Plan-2 verification gate

- [ ] **Step 1: Full build**

```bash
npm run build 2>&1 | tail -3
```
Must succeed.

- [ ] **Step 2: Lint all files Plan 2 touched**

```bash
npx eslint resources/js/pages/Index.vue resources/js/pages/Dashboard.vue resources/js/pages/notes/index.vue resources/js/pages/notes/show.vue resources/js/pages/finance/index.vue resources/js/pages/Spotify.vue resources/js/pages/file-share/index.vue 2>&1 | tail -10; echo "exit: $?"
```
All must be clean (exit 0). Pre-existing errors in OTHER files are out of scope.

- [ ] **Step 3: Confirm dead code is gone**

```bash
ls resources/js/pages/Welcome.vue resources/js/pages/Home.vue resources/js/components/AppHeader.vue resources/js/components/NavMain.vue resources/js/layouts/app/AppHeaderLayout.vue resources/js/layouts/auth/AuthCardLayout.vue resources/js/layouts/auth/AuthSplitLayout.vue 2>&1
```
Expected: all "No such file or directory".

```bash
grep -rn "render('Home')" app/ || echo "route renders Index"
```

- [ ] **Step 4: Report** Plan 2 complete to the user. List every file changed/deleted. Do NOT commit. Tell the user to visually check `/` (landing), `/dashboard`, `/notes`, `/finance`, `/spotify` and that the deferred alias-layer cleanup is available as Plan 3 on request.

---

## Self-Review Notes

- **Spec coverage (Plan 2):** dead-code deletion (Task 1, Section 8 of spec — minus `AlertError` which is alive, minus `useAppearance`/`AppearanceTabs` already deleted in Plan 1), landing merge (Task 2, Section 6 Index treatment), favorite→gold (Task 3, Section 2 gold token usage), Dashboard density (Task 4), Finance mono (Task 5), Notes reader AI-summary purple (Task 6), Spotify live-pulse (Task 7), file-share import fix (Task 8, Section 6). ✓
- **Deferred to Plan 3 (explicit):** migrate remaining `themed-*`/`s-*` usages to semantic utilities and delete the alias section from `app.css`. Invisible cleanup; recommended only after the visual layer is settled.
- **Audit corrections applied:** `AlertError.vue` NOT deleted (alive). `Index.vue` is the merged live landing (was dead). `Home.vue` deleted (was the live landing, now superseded by Index).
- **Placeholder scan:** none. Code blocks are complete where precision is possible (Tasks 1, 2, 8); design-brief tasks (3–7) name exact tokens + elements because the edit depends on the page's current markup which the implementer reads in-step.
- **No auto-commit** anywhere in the plan.
