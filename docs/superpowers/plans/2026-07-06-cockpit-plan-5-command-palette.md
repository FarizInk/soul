# Cockpit Overhaul — Plan 5: Command Palette (Cmd+K)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a Twitch/Raycast-style command palette: `Cmd/Ctrl+K` opens a centered search modal with keyboard-navigable **Navigate** (all main sections + Settings) and **Create** (new note / transaction / tag) actions. `↑↓` to move, `↵` to run, `Esc` to close.

**Architecture:** Plan 5 (final) of the Cockpit overhaul. A `useCommandPalette` composable owns open-state + a global `keydown` listener (Cmd/Ctrl+K toggle, Esc close). `CommandPalette.vue` is a custom modal (Teleport to body + backdrop + panel — chosen over reka-ui `Dialog` for a chrome-less cmdk look), with its own `↑↓↵` handling on the search input. Items are static (Wayfinder route URLs computed at module load). Mounted once per app page via `AppSidebarLayout`.

**Scope decision — note-search deferred:** the spec listed "Search notes" in the palette, but there's no clean web endpoint for it — the notes index is Inertia-rendered (fetching it side-channel needs the `X-Intra-Version` header dance or a new dedicated endpoint). That's the riskiest piece. This plan ships Navigate + Create (reliable, no backend), which is the palette's core value. Note-search is a clean future enhancement (add a tiny internal search endpoint, then a "Search notes" group).

**Tech Stack:** Vue 3 `<script setup>`, Inertia v3 (`router.visit`), Tailwind v4 (Twitch tokens), lucide-vue-next, Wayfinder route helpers.

**Scope guardrails:** no auto-commit; don't touch `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, backend PHP. Verification = `npm run build` + `npx eslint <changed files>` (exit 0). No Vue unit tests.

**A11y note (v1):** the custom modal has `role="dialog"` + `aria-label`, autofocuss the search input on open, closes on `Esc` and click-outside, and is fully operable by keyboard. **Focus trap + focus-restore are deferred** (acceptable for a single-user power-user tool; can be added later or by switching to reka-ui `Dialog` if stricter a11y is needed).

---

## File Structure (this plan)

**Create:**
- `resources/js/composables/useCommandPalette.ts` — open-state singleton + global keydown (Cmd/Ctrl+K, Esc).
- `resources/js/components/CommandPalette.vue` — the palette UI (custom modal, search input, grouped filtered list, keyboard nav).

**Modify:**
- `resources/js/layouts/app/AppSidebarLayout.vue` — import + mount `<CommandPalette />`.

---

## Task 1: Create `useCommandPalette.ts`

**Files:**
- Create: `resources/js/composables/useCommandPalette.ts`

- [ ] **Step 1: Create the composable**

```ts
import { ref } from 'vue';

// Module-level singleton: open state is shared across all callers; the keydown
// listener is installed once on the client.
const isOpen = ref(false);
let installed = false;

function onKeydown(e: KeyboardEvent) {
    // Cmd/Ctrl+K toggles the palette.
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        isOpen.value = !isOpen.value;
        return;
    }
    // Esc closes when the palette is the active interaction.
    if (e.key === 'Escape' && isOpen.value) {
        e.preventDefault();
        isOpen.value = false;
    }
}

export function useCommandPalette() {
    if (typeof window !== 'undefined' && !installed) {
        window.addEventListener('keydown', onKeydown);
        installed = true;
    }

    const open = () => {
        isOpen.value = true;
    };
    const close = () => {
        isOpen.value = false;
    };
    const toggle = () => {
        isOpen.value = !isOpen.value;
    };

    return { isOpen, open, close, toggle };
}
```

- [ ] **Step 2: Build**

```bash
npm run build 2>&1 | tail -2
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/composables/useCommandPalette.ts
```
Pause for review.

---

## Task 2: Create `CommandPalette.vue`

**Files:**
- Create: `resources/js/components/CommandPalette.vue`

- [ ] **Step 1: Create the component**

```vue
<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    LayoutGrid,
    BookOpen,
    Wallet,
    Folder,
    Key,
    Database,
    Music,
    Sparkles,
    Upload,
    User,
    Plus,
    Search,
    CornerDownLeft,
} from 'lucide-vue-next';
import { useCommandPalette } from '@/composables/useCommandPalette';
import { dashboard, spotify } from '@/routes';
import notesRoute from '@/routes/notes';
import financeRoute from '@/routes/finance';
import tagsRoute from '@/routes/tags';
import apiKeysRoute from '@/routes/api-keys';
import backupsRoute from '@/routes/backups';
import summarizerRoute from '@/routes/summarizer';
import tempUploadRoute from '@/routes/temp-upload';
import profileRoute from '@/routes/profile';

const { isOpen, close } = useCommandPalette();

type Icon = typeof LayoutGrid;

interface CmdItem {
    id: string;
    label: string;
    group: string;
    icon: Icon;
    href: string;
}

const allItems: CmdItem[] = [
    // Navigate
    { id: 'nav-dashboard', label: 'Dashboard', group: 'Navigate', icon: LayoutGrid, href: dashboard().url },
    { id: 'nav-notes', label: 'Notes', group: 'Navigate', icon: BookOpen, href: notesRoute.index().url },
    { id: 'nav-finance', label: 'Finance', group: 'Navigate', icon: Wallet, href: financeRoute.index().url },
    { id: 'nav-tags', label: 'Tags', group: 'Navigate', icon: Folder, href: tagsRoute.index().url },
    { id: 'nav-api-keys', label: 'API Keys', group: 'Navigate', icon: Key, href: apiKeysRoute.index().url },
    { id: 'nav-backups', label: 'Backups', group: 'Navigate', icon: Database, href: backupsRoute.index().url },
    { id: 'nav-spotify', label: 'Spotify', group: 'Navigate', icon: Music, href: spotify().url },
    { id: 'nav-summarizer', label: 'Summarize Link', group: 'Navigate', icon: Sparkles, href: summarizerRoute.index().url },
    { id: 'nav-temp-upload', label: 'Temp Upload', group: 'Navigate', icon: Upload, href: tempUploadRoute.index().url },
    { id: 'nav-settings', label: 'Settings', group: 'Navigate', icon: User, href: profileRoute.edit().url },
    // Create
    { id: 'qa-new-note', label: 'New Note', group: 'Create', icon: Plus, href: notesRoute.create().url },
    { id: 'qa-new-transaction', label: 'New Transaction', group: 'Create', icon: Plus, href: financeRoute.create().url },
    { id: 'qa-new-tag', label: 'New Tag', group: 'Create', icon: Plus, href: tagsRoute.create().url },
];

const query = ref('');
const selectedIndex = ref(0);
const inputRef = ref<HTMLInputElement | null>(null);
const listRef = ref<HTMLElement | null>(null);

const filtered = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return allItems;
    return allItems.filter(
        (i) => i.label.toLowerCase().includes(q) || i.group.toLowerCase().includes(q),
    );
});

const groups = computed(() => [...new Set(filtered.value.map((i) => i.group))]);
const itemsInGroup = (g: string) => filtered.value.filter((i) => i.group === g);
const flatIndexOf = (item: CmdItem) => filtered.value.findIndex((i) => i.id === item.id);

watch(isOpen, (open) => {
    if (open) {
        query.value = '';
        selectedIndex.value = 0;
        nextTick(() => inputRef.value?.focus());
    }
});
watch(filtered, () => {
    selectedIndex.value = 0;
});

const runItem = (item: CmdItem) => {
    close();
    router.visit(item.href);
};

const scrollActiveIntoView = () => {
    nextTick(() => {
        const el = listRef.value?.querySelector('[data-active="true"]') as HTMLElement | null;
        el?.scrollIntoView({ block: 'nearest' });
    });
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        selectedIndex.value = Math.min(selectedIndex.value + 1, filtered.value.length - 1);
        scrollActiveIntoView();
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        selectedIndex.value = Math.max(selectedIndex.value - 1, 0);
        scrollActiveIntoView();
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const item = filtered.value[selectedIndex.value];
        if (item) runItem(item);
    }
};
</script>

<template>
    <Teleport to="body">
        <Transition name="palette">
            <div
                v-if="isOpen"
                class="fixed inset-0 z-[100] flex justify-center pt-[12vh]"
                @click.self="close"
            >
                <!-- Backdrop -->
                <div class="bg-black/60 absolute inset-0 -z-10 backdrop-blur-sm"></div>

                <!-- Panel -->
                <div
                    class="bg-popover border-border palette-panel shadow-[0_8px_24px_rgba(0,0,0,0.7)] relative w-[calc(100vw-2rem)] max-w-lg overflow-hidden rounded-lg"
                    role="dialog"
                    aria-label="Command palette"
                >
                    <!-- Search input -->
                    <div class="border-border flex items-center gap-2 border-b px-3">
                        <Search :size="15" class="text-muted-foreground/70 shrink-0" />
                        <input
                            ref="inputRef"
                            v-model="query"
                            type="text"
                            placeholder="Search pages or actions..."
                            class="text-foreground placeholder:text-muted-foreground/70 h-11 w-full bg-transparent text-sm outline-none"
                            @keydown="onKeydown"
                        />
                    </div>

                    <!-- List -->
                    <div ref="listRef" class="max-h-[320px] overflow-y-auto p-1">
                        <template v-for="g in groups" :key="g">
                            <div class="text-muted-foreground/70 px-2 pb-1 pt-2 text-[10px] font-semibold tracking-wider uppercase">
                                {{ g }}
                            </div>
                            <button
                                v-for="item in itemsInGroup(g)"
                                :key="item.id"
                                type="button"
                                :data-active="flatIndexOf(item) === selectedIndex"
                                :class="[
                                    'flex w-full items-center gap-2.5 rounded-md px-2 py-2 text-left text-sm transition-colors',
                                    flatIndexOf(item) === selectedIndex
                                        ? 'bg-primary/15 text-primary'
                                        : 'text-foreground hover:bg-muted',
                                ]"
                                @click="runItem(item)"
                                @mousemove="selectedIndex = flatIndexOf(item)"
                            >
                                <component :is="item.icon" :size="15" class="shrink-0" />
                                <span class="flex-1 truncate">{{ item.label }}</span>
                                <CornerDownLeft
                                    v-if="flatIndexOf(item) === selectedIndex"
                                    :size="13"
                                    class="text-primary/70 shrink-0"
                                />
                            </button>
                        </template>

                        <div
                            v-if="filtered.length === 0"
                            class="text-muted-foreground/70 px-3 py-8 text-center text-sm"
                        >
                            No results for "{{ query }}"
                        </div>
                    </div>

                    <!-- Footer hint -->
                    <div class="border-border text-muted-foreground/70 flex items-center gap-4 border-t px-3 py-2 text-[10px]">
                        <span>↑↓ navigate</span>
                        <span>↵ select</span>
                        <span>esc close</span>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.palette-enter-active,
.palette-leave-active {
    transition: opacity 0.15s ease;
}
.palette-enter-active .palette-panel,
.palette-leave-active .palette-panel {
    transition: opacity 0.15s ease, transform 0.15s ease;
}
.palette-enter-from,
.palette-leave-to {
    opacity: 0;
}
.palette-enter-from .palette-panel,
.palette-leave-to .palette-panel {
    opacity: 0;
    transform: translateY(-8px) scale(0.98);
}
@media (prefers-reduced-motion: reduce) {
    .palette-enter-active,
    .palette-leave-active,
    .palette-enter-active .palette-panel,
    .palette-leave-active .palette-panel {
        transition: none;
    }
}
</style>
```

Design notes:
- Items are static; route URLs are resolved once at module load via Wayfinder. Filtering is client-side substring on label + group.
- The active item (keyboard `selectedIndex`) gets `bg-primary/15 text-primary` + a `CornerDownLeft` hint icon. `@mousemove` on items syncs `selectedIndex` so hover and keyboard stay aligned.
- `scrollActiveIntoView` keeps the active item in view during arrow navigation.
- `Teleport to="body"` + `z-[100]` puts the palette above everything (app modals use z-50).
- The `<Transition name="palette">` fades the overlay + slightly scales the panel; reduced-motion disables it.
- Running an item calls `close()` then `router.visit(href)` (Inertia navigation).

- [ ] **Step 2: Lint + build**

```bash
npx eslint resources/js/components/CommandPalette.vue; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0; build succeeds. If a route helper doesn't resolve (build error naming the import), STOP and report which one.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/CommandPalette.vue
```
Pause for review.

---

## Task 3: Mount the palette in `AppSidebarLayout.vue`

**Files:**
- Modify: `resources/js/layouts/app/AppSidebarLayout.vue`

- [ ] **Step 1: Add the import**

Edit — old:
```
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import type { BreadcrumbItem } from '@/types';
```
new:
```
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import CommandPalette from '@/components/CommandPalette.vue';
import type { BreadcrumbItem } from '@/types';
```

- [ ] **Step 2: Mount the component**

Edit — old:
```
    <AppSidebar :breadcrumbs="breadcrumbs">
        <div class="bg-background relative min-h-[calc(100vh-4rem)]">
```
new:
```
    <AppSidebar :breadcrumbs="breadcrumbs">
        <CommandPalette />
        <div class="bg-background relative min-h-[calc(100vh-4rem)]">
```

The component Teleports its modal to `<body>`, so its in-page placement only governs mount lifecycle — it renders on every page that uses `AppSidebarLayout` (all authenticated app pages). Auth pages (which use `AuthLayout`) deliberately don't get the palette.

- [ ] **Step 3: Lint + build**

```bash
npx eslint resources/js/layouts/app/AppSidebarLayout.vue; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0; build succeeds.

- [ ] **Step 4: Stage (no commit)**

```bash
git add resources/js/layouts/app/AppSidebarLayout.vue
```
Pause for review.

---

## Task 4: Verification gate

- [ ] **Step 1: Build**

```bash
npm run build 2>&1 | tail -2
```
Must succeed.

- [ ] **Step 2: Lint the 3 changed files**

```bash
npx eslint resources/js/composables/useCommandPalette.ts resources/js/components/CommandPalette.vue resources/js/layouts/app/AppSidebarLayout.vue 2>&1 | tail -5; echo "exit: $?"
```
Exit 0.

- [ ] **Step 3: Manual visual + interaction check**

`npm run dev` → any app page (e.g. `/dashboard`).
- Press `Cmd+K` (mac) / `Ctrl+K` (others) → palette opens, search input focused.
- Type "fin" → filters to Finance; type "new" → filters to Create actions.
- `↑↓` moves the active item (purple highlight + ↵ hint), scrolls if needed.
- `↵` navigates to the selected page (palette closes).
- `Esc` closes. Clicking the backdrop closes.
- Panel is centered, ~max-w-lg, popover background, backdrop blur.
- Reduced-motion (devtools → rendering → emulate prefers-reduced-motion) → no fade/scale.

- [ ] **Step 4: Report** Plan 5 complete — the Cockpit overhaul is done (all 5 phases). Do NOT commit.

---

## Self-Review Notes

- **Spec coverage:** Section 4 (Cmd+K, navigate + quick actions, ↑↓↵Esc, empty state, popover bg/shadow, reduced-motion). Section 8 a11y (role=dialog, aria-label, keyboard-operable, reduced-motion) — focus-trap/restore deferred (noted). Note-search deferred (no clean endpoint — noted). Section 6 Phase 5 (CommandPalette.vue + useCommandPalette composable, mounted in the layout).
- **Deferred:** note-search (needs a dedicated search endpoint or Inertia X-Intra-Version handling); focus trap + focus-restore (acceptable for single-user; switch to reka-ui Dialog if stricter a11y needed later).
- **Route safety:** every route helper used (`dashboard`, `spotify`, `notesRoute.index/create`, `financeRoute.index/create`, `tagsRoute.index/create`, `apiKeysRoute.index`, `backupsRoute.index`, `summarizerRoute.index`, `tempUploadRoute.index`, `profileRoute.edit`) is already used elsewhere in the codebase — verified by grep before this plan.
- **Placeholder scan:** none — full code for all three files.
- **Consistency:** `useCommandPalette` returns `{ isOpen, open, close, toggle }`; the component uses `{ isOpen, close }`; the layout just mounts `<CommandPalette />`. Tokens resolve (Plans 1-3).
- **No auto-commit.**
