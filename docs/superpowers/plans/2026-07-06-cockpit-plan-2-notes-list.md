# Cockpit Overhaul — Plan 2: List-Page Primitives + Notes Dense Rows

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Establish the Cockpit list-page language on its flagship list page: replace the Notes card grid + decorative header with a **toolbar + dense hairline-divided rows** (Linear-style, hover-fill + revealed edit action), and introduce the two reusable primitives (`.tv-row` motion + `PageToolbar`).

**Architecture:** Plan 2 of the Cockpit overhaul (spec: `docs/superpowers/specs/2026-07-06-cockpit-overhaul-design.md`). Covers spec Phase 1 (list primitives) + Phase 3 (Notes index, the richest list page). Finance + Tags reuse `PageToolbar` / `.tv-row` in a follow-up plan. The Notes page's existing data/filter logic (search debounce, filter chips, tag toggle, sort, pagination, stripHtml, formatDate) is preserved unchanged — only the template restructures.

**Tech Stack:** Vue 3 `<script setup>`, Inertia v3, Tailwind v4 (Twitch tokens), lucide-vue-next.

**Scope guardrails:** no auto-commit; don't touch `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, backend PHP. Verification = `npm run build` + `npx eslint <changed files>` (exit 0). No Vue unit tests.

**Spec deviations (intentional, noted):**
- **Left filter rail deferred.** The spec mentions a collapsible left rail for filters; this plan keeps the existing horizontal filter-chip bar (restyled tighter) above the rows. The rail's responsive complexity isn't worth it for the flagship; the core win (cards → dense rows, header → toolbar) lands now. Rail can be added later if desired.
- **Row hover action = edit only** (link to `notes.edit`). Inline delete is deferred (needs confirm dialog + route verification) — delete stays on the note's show page. Edit is enough to demonstrate the revealed-action pattern.

---

## File Structure (this plan)

**Create:**
- `resources/js/components/PageToolbar.vue` — slim toolbar row (left + right slots) used by list pages. Reused by Finance/Tags next plan.

**Modify:**
- `resources/css/motion.css` — add `.tv-row` (hover-fill) + `.tv-row-actions` (reveal on hover AND `:focus-within` for keyboard a11y); reduced-motion → actions always visible.
- `resources/js/pages/notes/index.vue` — kill decorative header → `PageToolbar`; keep search + filter bar (restyled, denser, accent-disciplined); replace card grid with dense rows (stretched-link pattern, revealed edit action); restyle empty state + pagination.

---

## Task 1: Add `.tv-row` motion to `motion.css`

**Files:**
- Modify: `resources/css/motion.css`

- [ ] **Step 1: Append the `.tv-row` rules and extend the reduced-motion block**

Add this block **before** the existing `@media (prefers-reduced-motion: reduce)` block:

```css
/* Dense list row: hover fill + revealed actions.
   Actions also reveal on :focus-within so keyboard users reach them without hovering. */
.tv-row {
  transition: background-color 0.15s ease;
}
.tv-row:hover,
.tv-row:focus-within {
  background-color: var(--muted);
}
.tv-row-actions {
  opacity: 0;
  transform: translateX(4px);
  transition: opacity 0.15s ease, transform 0.15s ease;
}
.tv-row:hover .tv-row-actions,
.tv-row:focus-within .tv-row-actions {
  opacity: 1;
  transform: translateX(0);
}
```

Then, inside the existing `@media (prefers-reduced-motion: reduce)` block, add (so motion-free users get static, always-visible actions):

```css
  .tv-row,
  .tv-row-actions {
    transition: none;
  }
  .tv-row-actions {
    opacity: 1;
    transform: none;
  }
```

- [ ] **Step 2: Build**

```bash
npm run build 2>&1 | tail -2
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/css/motion.css
```
Pause for review.

---

## Task 2: Create `PageToolbar.vue`

**Files:**
- Create: `resources/js/components/PageToolbar.vue`

- [ ] **Step 1: Create the component**

```vue
<script setup lang="ts">
</script>

<template>
    <div class="border-border mb-3 flex items-center justify-between gap-3 border-b pb-3">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <slot name="left" />
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <slot name="right" />
        </div>
    </div>
</template>
```

A slim row with a bottom hairline. Left slot = title/count; right slot = primary action. Reused by Finance + Tags next plan.

- [ ] **Step 2: Build**

```bash
npm run build 2>&1 | tail -2
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/PageToolbar.vue
```
Pause for review.

---

## Task 3: Rebuild `notes/index.vue` — toolbar + dense rows

**Files:**
- Modify (full content replacement): `resources/js/pages/notes/index.vue`

- [ ] **Step 1: Replace the entire file with the dense-list version**

Use the Write tool. The `<script setup>` keeps every existing function (`applyFilters`, `toggleFilter`, `toggleTag`, `toggleSort`, `clearFilters`, `hasActiveFilters`, `stripHtml`, `formatDate`, the search debounce, the `defineProps` shape). Only the imports change (add `PageToolbar` + `Pencil`; drop `ExternalLink`; keep `BookOpen` for the empty state) and the `<template>` is fully replaced.

```vue
<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpen,
    Plus,
    Star,
    Tag as TagIcon,
    Search,
    ArrowUpDown,
    Globe,
    Lock,
    X,
    Pencil,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import PageToolbar from '@/components/PageToolbar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
];

const props = defineProps<{
    notes?: Array<{
        id: string;
        name: string;
        link: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        created_at: string;
        updated_at: string;
        tags: Array<{ id: string; name: string; color: string }>;
    }>;
    pagination?: {
        page: number;
        limit: number;
        total: number;
        totalPages: number;
    };
    filters?: {
        search: string;
        is_public: string | null;
        is_favorite: string | null;
        tag: string | null;
        sort_by: string;
        sort_order: string;
    };
    allTags?: Array<{ id: string; tag: string; name: string; color: string }>;
}>();

// Local search state with debounce
const searchQuery = ref(props.filters?.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const applyFilters = (overrides: Record<string, string | null> = {}) => {
    const params: Record<string, string | null> = {
        search: searchQuery.value || null,
        is_public: props.filters?.is_public ?? null,
        is_favorite: props.filters?.is_favorite ?? null,
        tag: props.filters?.tag ?? null,
        sort_by: props.filters?.sort_by ?? 'updated_at',
        sort_order: props.filters?.sort_order ?? 'desc',
        ...overrides,
    };

    const cleaned: Record<string, string> = {};
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== '') {
            cleaned[key] = value;
        }
    }

    router.get(notesRoute.index().url, cleaned, {
        preserveState: true,
        preserveScroll: true,
    });
};

watch(searchQuery, () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
});

const toggleFilter = (key: 'is_public' | 'is_favorite', value: string) => {
    const current = props.filters?.[key];
    applyFilters({ [key]: current === value ? null : value });
};

const toggleTag = (tagId: string) => {
    const current = props.filters?.tag;
    applyFilters({ tag: current === tagId ? null : tagId });
};

const toggleSort = () => {
    const current = props.filters?.sort_order ?? 'desc';
    applyFilters({ sort_order: current === 'desc' ? 'asc' : 'desc' });
};

const clearFilters = () => {
    searchQuery.value = '';
    applyFilters({
        search: null,
        is_public: null,
        is_favorite: null,
        tag: null,
        sort_by: 'updated_at',
        sort_order: 'desc',
    });
};

const hasActiveFilters = computed(() => {
    const f = props.filters;
    return !!(f && (f.search || f.is_public || f.is_favorite || f.tag || f.sort_by !== 'created_at' || f.sort_order !== 'desc'));
});

const stripHtml = (html: string | null): string => {
    if (!html) return '';
    const text = html
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<\/p>/gi, '\n')
        .replace(/<\/h[1-6]>/gi, '\n')
        .replace(/<li[^>]*>/gi, '- ')
        .replace(/<\/li>/gi, '\n')
        .replace(/<\/div>/gi, '\n')
        .replace(/<[^>]*>/g, '')
        .replace(/&amp;/g, '&')
        .replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>')
        .replace(/&nbsp;/g, ' ')
        .replace(/\n{2,}/g, '\n')
        .trim();
    return text.slice(0, 120);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};
</script>

<template>
    <Head title="Notes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar (replaces decorative header) -->
        <PageToolbar>
            <template #left>
                <h1 class="text-foreground text-lg font-bold tracking-tight">Notes</h1>
                <span class="text-muted-foreground/70 font-mono text-xs tabular-nums">
                    {{ pagination?.total ?? 0 }} total
                </span>
            </template>
            <template #right>
                <Link :href="notesRoute.create().url">
                    <Button size="sm">
                        <Plus :size="15" />
                        New Note
                    </Button>
                </Link>
            </template>
        </PageToolbar>

        <!-- Search + filters (compact) -->
        <div class="mb-4 space-y-2">
            <div class="relative">
                <Search :size="16" class="text-muted-foreground/70 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search notes..."
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border py-2 pr-9 pl-9 transition-colors focus:ring-2 focus:outline-none"
                />
                <button
                    v-if="searchQuery"
                    @click="searchQuery = ''; applyFilters({ search: null })"
                    class="text-muted-foreground/70 hover:text-foreground absolute top-1/2 right-2.5 -translate-y-1/2 rounded p-0.5 transition-colors"
                >
                    <X :size="14" />
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    @click="toggleFilter('is_favorite', 'true')"
                    class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="filters?.is_favorite === 'true'
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                >
                    <Star :size="11" :class="filters?.is_favorite === 'true' ? 'fill-primary' : ''" />
                    Favorites
                </button>
                <button
                    @click="toggleFilter('is_public', 'true')"
                    class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="filters?.is_public === 'true'
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                >
                    <Globe :size="11" />
                    Public
                </button>
                <button
                    @click="toggleFilter('is_public', 'false')"
                    class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="filters?.is_public === 'false'
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                >
                    <Lock :size="11" />
                    Private
                </button>

                <template v-if="allTags && allTags.length > 0">
                    <div class="border-border mx-0.5 h-4 w-px bg-current opacity-30" />
                    <button
                        v-for="tag in allTags"
                        :key="tag.id"
                        @click="toggleTag(tag.id)"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                        :class="filters?.tag === tag.id ? 'border-transparent' : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                        :style="filters?.tag === tag.id ? { backgroundColor: tag.color + '20', color: tag.color, borderColor: tag.color + '40' } : {}"
                    >
                        <span class="size-2 rounded-full" :style="{ backgroundColor: tag.color }" />
                        {{ tag.name }}
                    </button>
                </template>

                <div class="ml-auto flex items-center gap-1.5">
                    <button
                        @click="toggleSort"
                        class="border-border bg-popover hover:bg-muted text-muted-foreground inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    >
                        <ArrowUpDown :size="11" />
                        {{ (filters?.sort_order ?? 'desc') === 'desc' ? 'Newest' : 'Oldest' }}
                    </button>
                    <button
                        v-if="hasActiveFilters"
                        @click="clearFilters"
                        class="text-destructive hover:text-destructive/80 inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                    >
                        <X :size="11" />
                        Clear
                    </button>
                </div>
            </div>
        </div>

        <!-- Dense rows -->
        <div v-if="notes && notes.length > 0" class="divide-border divide-y">
            <div
                v-for="note in notes"
                :key="note.id"
                class="tv-row group relative flex items-center gap-3 px-1 py-2.5"
            >
                <Star
                    v-if="note.is_favorite"
                    :size="14"
                    class="fill-gold text-gold shrink-0"
                />
                <div v-else class="w-3.5 shrink-0" />

                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <h3 class="text-foreground truncate text-sm font-medium">
                            <Link
                                :href="notesRoute.show(note.id).url"
                                class="after:absolute after:inset-0 hover:text-primary"
                            >
                                {{ note.name }}
                            </Link>
                        </h3>
                        <Globe v-if="note.is_public" :size="11" class="text-primary shrink-0" />
                    </div>
                    <p class="text-muted-foreground/70 truncate text-xs">
                        {{ stripHtml(note.description) || 'No description' }}
                    </p>
                </div>

                <!-- Tags (hidden on small screens) -->
                <div class="hidden shrink-0 items-center gap-1 md:flex">
                    <span
                        v-for="tag in note.tags.slice(0, 2)"
                        :key="tag.id"
                        class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-medium"
                        :style="{ backgroundColor: tag.color + '18', color: tag.color }"
                    >
                        <span class="size-1.5 rounded-full" :style="{ backgroundColor: tag.color }" />
                        {{ tag.name }}
                    </span>
                    <span v-if="note.tags.length > 2" class="text-muted-foreground/70 text-[10px]">
                        +{{ note.tags.length - 2 }}
                    </span>
                </div>

                <!-- Date -->
                <span class="text-muted-foreground/70 hidden shrink-0 font-mono text-xs tabular-nums sm:block">
                    {{ formatDate(note.updated_at) }}
                </span>

                <!-- Revealed action: edit (above the stretched link via z-10) -->
                <div class="tv-row-actions relative z-10 flex shrink-0 items-center gap-0.5">
                    <Link
                        :href="notesRoute.edit(note.id).url"
                        class="text-muted-foreground hover:text-foreground hover:bg-popover rounded-md p-1.5 transition-colors"
                        title="Edit note"
                    >
                        <Pencil :size="13" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="border-border bg-card mt-2 flex flex-col items-center justify-center rounded-lg border p-12"
        >
            <div class="border-border bg-popover mb-4 flex h-14 w-14 items-center justify-center rounded-lg border">
                <BookOpen :size="26" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No notes found</h3>
            <p class="text-muted-foreground/70 mb-5 text-sm">
                {{ hasActiveFilters ? 'Try adjusting your filters' : 'Create your first note to get started' }}
            </p>
            <div class="flex items-center gap-2">
                <button
                    v-if="hasActiveFilters"
                    @click="clearFilters"
                    class="border-border bg-popover hover:bg-muted rounded-md border px-3 py-1.5 text-sm text-muted-foreground transition-colors"
                >
                    Clear Filters
                </button>
                <Link v-if="!hasActiveFilters" :href="notesRoute.create().url">
                    <Button size="sm">
                        <Plus :size="15" />
                        Create Note
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Pagination -->
        <div
            v-if="pagination && pagination.totalPages > 1"
            class="mt-6 flex items-center justify-center gap-1"
        >
            <Link
                v-for="page in pagination.totalPages"
                :key="page"
                :href="notesRoute.index({ query: { ...filters, page } }).url"
                class="flex h-8 w-8 items-center justify-center rounded-md text-xs font-medium transition-colors"
                :class="pagination.page === page
                    ? 'bg-primary text-white'
                    : 'border-border bg-card text-muted-foreground hover:bg-muted border'"
            >
                {{ page }}
            </Link>
        </div>
    </AppLayout>
</template>
```

Design notes (do not change behavior):
- Decorative `<header>` (BookOpen icon-square + big title + subtitle) replaced by `PageToolbar` with a compact title + count and the New Note action.
- **Card grid → dense rows.** Each row uses the **stretched-link pattern**: the row is a `relative` div; the title `<Link>` carries `after:absolute after:inset-0` so the whole row is clickable to `notes.show`. The revealed edit `<Link>` has `relative z-10` so it sits above the stretched pseudo and is clickable separately. (No nested `<a>` — valid HTML.)
- `.tv-row` hover → `bg-muted` fill; `.tv-row-actions` (edit) reveals on hover AND `:focus-within` (keyboard a11y). Reduced-motion → actions always visible.
- Accent discipline fixes vs. the old file: the "Public" filter chip and the per-note public globe were blue (`text-blue-500` / `text-blue-400`) — now `text-primary` (on-accent). The "Clear" button was `text-red-400` — now `text-destructive`. Pagination already used `bg-primary` (kept).
- Favorite star stays `fill-gold text-gold`. Non-favorite rows render a `w-3.5` spacer so the star column aligns.
- Tags collapse to first 2 on the row (rest as `+N`); hidden entirely on `< md` for density.
- `divide-y divide-border` gives hairlines between rows (no boxes).
- All numbers/dates: `font-mono tabular-nums`.
- Imports: `ExternalLink` removed (the per-card link display is dropped from the dense row — it lives on the show page). `Pencil` added. `BookOpen` kept for the empty state.

- [ ] **Step 2: Lint + build**

```bash
npx eslint resources/js/pages/notes/index.vue resources/js/components/PageToolbar.vue; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0; build succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/pages/notes/index.vue resources/js/components/PageToolbar.vue
```
Pause for review.

---

## Task 4: Verification gate

- [ ] **Step 1: Build**

```bash
npm run build 2>&1 | tail -2
```
Must succeed.

- [ ] **Step 2: Lint changed files**

```bash
npx eslint resources/css/motion.css resources/js/components/PageToolbar.vue resources/js/pages/notes/index.vue 2>&1 | tail -5; echo "exit: $?"
```
(Note: eslint doesn't lint `.css`; that's fine — the JS/Vue files must be exit 0.)

- [ ] **Step 3: Manual visual check**

`npm run dev` → `/notes`. Confirm:
- No decorative header; compact `Notes · N total` toolbar with `New Note` on the right.
- Notes render as **dense hairline-divided rows**, not cards. Whole row clickable to the note; title turns purple on hover.
- Edit (pencil) icon reveals on row hover; also appears when keyboard-tabbing into the row (`:focus-within`).
- Favorite stars are gold; Public globe is purple (not blue); Clear is destructive-red.
- Empty state + pagination still work. Responsive: tags hide on `< md`, date hides on `< sm`.

- [ ] **Step 4: Report** Plan 2 complete. Do NOT commit. Note that Finance + Tags reuse `PageToolbar` / `.tv-row` in the next plan; the command palette + detail/forms are later.

---

## Self-Review Notes

- **Spec coverage:** Section 2.1 (kill decorative header → toolbar) — `PageToolbar`. Section 2.2 (cards → dense rows, hairlines not boxes, hover-fill, revealed actions; `:focus-within` for keyboard) — `.tv-row` + row anatomy. Section 2.3 (density + mono) — `py-2.5` rows, `font-mono tabular-nums` dates/counts. Section 3 Notes row — toolbar `Notes · {count} + New`, rows `★ title … tags … date` + hover edit. (Filter rail deferred — noted.)
- **A11y:** revealed actions appear on `:focus-within` (not hover-only); reduced-motion shows them always; stretched link keeps the whole row keyboard-reachable as a single link target.
- **Deferred (later plans):** Finance + Tags (reuse primitives), detail/form pages, command palette. Left filter rail + inline delete-on-row — optional future enhancements.
- **Placeholder scan:** none — full code provided for all three files.
- **Consistency:** `.tv-row` / `.tv-row-actions` defined in Task 1 match their use in Task 3. `PageToolbar` slots (`#left` / `#right`) match its definition. `notesRoute.edit` / `.show` / `.create` / `.index` are all already used in the current file (verified). Tokens used (`bg-popover`, `bg-muted`, `text-primary`, `text-gold`, `text-destructive`, `border-border`, `divide-border`) all resolve via the Twitch `@theme` (Plans 1-3).
- **No auto-commit** anywhere in the plan.
