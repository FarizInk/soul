# Cockpit Overhaul — Plan 1: BentoCell + Dashboard Flagship Bento

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Establish the Cockpit design language on the flagship page by rebuilding the Dashboard as a varied bento grid (no decorative header, no uniform card wall), and introduce the reusable `BentoCell` primitive.

**Architecture:** This is **Plan 1 of the Cockpit overhaul** (spec: `docs/superpowers/specs/2026-07-06-cockpit-overhaul-design.md`). It covers spec Phase 1 (one primitive: `BentoCell`) + Phase 2 (Dashboard bento). List-page primitives (`.tv-row` motion, toolbar-row, dense-row anatomy) and the command palette come in later plans, each where they are first used. The Dashboard's existing data/logic (props, formatters, computeds) is preserved unchanged — only the template is restructured into bento cells.

**Tech Stack:** Vue 3 `<script setup>`, Inertia v3, Tailwind v4 (Twitch tokens from Plans 1-3), lucide-vue-next icons.

**Scope guardrails (same as prior plans):**
- **DO NOT touch** `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, backend PHP.
- **DO NOT auto-commit.** Leave changes in the working tree; user commits at phase boundaries.
- **Verification:** `npm run build` must succeed; `npx eslint <changed-files>` must be exit 0. No Vue unit tests exist — do not invent any.
- The page title already shows in the topbar via the breadcrumb each page passes (`breadcrumbs = [{ title: 'Dashboard', ... }]`), so removing the in-page `<header>` does not lose context.

**Spec reference:** `docs/superpowers/specs/2026-07-06-cockpit-overhaul-design.md` (Sections 2 & 3 — Dashboard row).

---

## File Structure (this plan)

**Create:**
- `resources/js/components/BentoCell.vue` — the bento cell primitive (surface-1 + hairline + `rounded-lg`; consumer adds span + padding; **no `tv-card` by default** so non-interactive cells don't misleadingly hover-lift).

**Modify (full rewrite of the `<template>`, light cleanup of `<script>`):**
- `resources/js/pages/Dashboard.vue` — kill the decorative `<header>`; replace the four uniform card sections with a varied bento grid; consolidate Balance + This Month into a `col-span-2` hero; fix the legacy `from-s-*` chart gradient to Twitch tokens; make Quick Links uniform purple tiles (drop the per-link `color` gradient field).

---

## Task 1: Create `BentoCell.vue`

**Files:**
- Create: `resources/js/components/BentoCell.vue`

- [ ] **Step 1: Create the component**

```vue
<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div :class="cn('bg-card border-border rounded-lg border', props.class)">
        <slot />
    </div>
</template>
```

Notes for the implementer:
- The cell intentionally does **not** include `tv-card` (hover-lift). Hover-lift implies interactivity; non-interactive stat cells should not lift. Add `tv-card` explicitly on interactive cells (e.g., the Quick Links tiles in Task 2).
- Consumers pass layout (`lg:col-span-2`, `p-5`, etc.) via `class`; `cn()` merges via tailwind-merge.

- [ ] **Step 2: Build**

Run:
```bash
npm run build 2>&1 | tail -2
```
Expected: succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/components/BentoCell.vue
```
Pause for review.

---

## Task 2: Rebuild `Dashboard.vue` as a bento grid

**Files:**
- Modify (full content replacement): `resources/js/pages/Dashboard.vue`

- [ ] **Step 1: Replace the entire file with the bento version**

Use the Write tool to replace `resources/js/pages/Dashboard.vue` with:

```vue
<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Star,
    Globe,
    Trash2,
    Settings,
    FileText,
    Code2,
    Wallet,
    TrendingUp,
    TrendingDown,
    Eye,
    EyeOff,
    ArrowUpRight,
    HardDrive,
    Key,
    Plus,
    PenTool,
} from 'lucide-vue-next';
import { computed, ref, onMounted } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import BentoCell from '@/components/BentoCell.vue';
import { dashboard } from '@/routes';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    finance?: {
        total_income: number;
        total_expense: number;
        balance: number;
    };
    notesData?: {
        chart: number[];
        public: number;
        favorite: number;
        deleted: number;
        total: number;
    };
    thisMonth?: {
        transactions: number;
        income: number;
        expense: number;
        income_change: number | null;
        expense_change: number | null;
    };
    storage?: {
        files: number;
        bytes: number;
    };
    apiKeys?: {
        active: number;
        revoked: number;
    };
}>();

const page = usePage();
const isAdmin = computed(() => (page.props.auth?.user as any)?.is_admin === true);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
];

// Show/hide amounts toggle (persisted)
const STORAGE_KEY = 'dashboardShowAmounts';
const showAmounts = ref(true);

const loadPreference = () => {
    const stored = localStorage.getItem(STORAGE_KEY);
    showAmounts.value = stored !== null ? stored === 'true' : true;
};

const toggleAmounts = () => {
    showAmounts.value = !showAmounts.value;
    localStorage.setItem(STORAGE_KEY, String(showAmounts.value));
};

onMounted(loadPreference);

const formatAmount = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const displayAmount = (amount: number | null | undefined): string => {
    if (amount == null) return '••••••••';
    return showAmounts.value ? formatAmount(amount) : '••••••••';
};

const formatBytes = (bytes: number): string => {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};

const formatChange = (change: number | null): string => {
    if (change === null) return '';
    return `${change >= 0 ? '+' : ''}${change}%`;
};

// Chart labels for last 7 days
const chartLabels = computed(() => {
    const labels: string[] = [];
    for (let i = 6; i >= 0; i--) {
        const d = new Date();
        d.setDate(d.getDate() - i);
        labels.push(d.toLocaleDateString('en-US', { weekday: 'short' }));
    }
    return labels;
});

// Chart bar max
const chartMax = computed(() => {
    const data = props.notesData?.chart ?? [];
    if (data.length === 0) return 1;
    return Math.max(...data, 1);
});

// External links (admin only) — uniform purple tiles, no per-link gradient
const externalLinks = computed(() => {
    if (!isAdmin.value) return [];

    return [
        { title: 'Admin Panel', description: 'Filament Dashboard', icon: Settings, href: '/filament' },
        { title: 'Scribe Docs', description: 'API Documentation', icon: FileText, href: '/docs' },
        { title: 'Scalar Docs', description: 'Interactive API Reference', icon: Code2, href: '/scalar' },
        { title: 'Excalidraw', description: 'Drawing & Whiteboard', icon: PenTool, href: '/excalidraw' },
    ];
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Bento grid. No decorative page header — the grid IS the page.
             Responsive: 1 col (mobile) → 2 col (md) → 4 col (lg). -->
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4">

            <!-- HERO: Balance + This Month (col-span-2) -->
            <BentoCell v-if="finance" class="md:col-span-2 lg:col-span-2 p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <Wallet :size="14" class="text-primary" />
                        <span class="text-muted-foreground/70 text-xs font-medium tracking-wider uppercase">Balance</span>
                    </div>
                    <button
                        @click="toggleAmounts"
                        :title="showAmounts ? 'Hide amounts' : 'Show amounts'"
                        class="border-border bg-popover hover:bg-muted flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs transition-colors"
                    >
                        <Eye v-if="showAmounts" :size="13" class="text-muted-foreground" />
                        <EyeOff v-else :size="13" class="text-muted-foreground" />
                        <span class="text-muted-foreground hidden sm:inline">{{ showAmounts ? 'Hide' : 'Show' }}</span>
                    </button>
                </div>

                <p
                    class="mt-2 font-mono text-3xl font-bold tracking-tight tabular-nums"
                    :class="finance.balance >= 0 ? 'text-success' : 'text-destructive'"
                >
                    {{ displayAmount(finance.balance) }}
                </p>

                <!-- This Month (compact, inside hero) -->
                <div v-if="thisMonth" class="border-border mt-4 border-t pt-4">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="text-foreground text-xs font-semibold tracking-wider uppercase">This Month</span>
                        <span class="text-muted-foreground/70 font-mono text-xs tabular-nums">
                            {{ thisMonth.transactions }} txn
                        </span>
                    </div>

                    <div class="space-y-3">
                        <!-- Income -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <span class="text-muted-foreground text-sm">Income</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-success font-mono text-sm font-semibold tabular-nums">{{ displayAmount(thisMonth.income) }}</span>
                                    <span
                                        v-if="thisMonth.income_change !== null"
                                        class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-mono text-xs font-medium tabular-nums"
                                        :class="thisMonth.income_change >= 0 ? 'bg-success/10 text-success' : 'bg-destructive/10 text-destructive'"
                                    >
                                        <TrendingUp v-if="thisMonth.income_change >= 0" :size="10" />
                                        <TrendingDown v-else :size="10" />
                                        {{ formatChange(thisMonth.income_change) }}
                                    </span>
                                </div>
                            </div>
                            <div class="bg-popover h-1.5 overflow-hidden rounded-full">
                                <div
                                    class="bg-success h-full rounded-full transition-all duration-700"
                                    :style="{ width: Math.min((thisMonth.income / Math.max(thisMonth.income + thisMonth.expense, 1)) * 100, 100) + '%' }"
                                />
                            </div>
                        </div>

                        <!-- Expense -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <span class="text-muted-foreground text-sm">Expense</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-destructive font-mono text-sm font-semibold tabular-nums">{{ displayAmount(thisMonth.expense) }}</span>
                                    <span
                                        v-if="thisMonth.expense_change !== null"
                                        class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-mono text-xs font-medium tabular-nums"
                                        :class="thisMonth.expense_change <= 0 ? 'bg-success/10 text-success' : 'bg-destructive/10 text-destructive'"
                                    >
                                        <TrendingDown v-if="thisMonth.expense_change <= 0" :size="10" />
                                        <TrendingUp v-else :size="10" />
                                        {{ formatChange(thisMonth.expense_change) }}
                                    </span>
                                </div>
                            </div>
                            <div class="bg-popover h-1.5 overflow-hidden rounded-full">
                                <div
                                    class="bg-destructive h-full rounded-full transition-all duration-700"
                                    :style="{ width: Math.min((thisMonth.expense / Math.max(thisMonth.income + thisMonth.expense, 1)) * 100, 100) + '%' }"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="border-border mt-3 border-t pt-2">
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground/70 text-xs">Net</span>
                            <span
                                class="font-mono text-sm font-bold tabular-nums"
                                :class="(thisMonth.income - thisMonth.expense) >= 0 ? 'text-success' : 'text-destructive'"
                            >
                                {{ displayAmount(thisMonth.income - thisMonth.expense) }}
                            </span>
                        </div>
                    </div>
                </div>
            </BentoCell>

            <!-- NOTES ACTIVITY: 7-day bar chart (col-span-2) -->
            <BentoCell class="md:col-span-2 lg:col-span-2 p-5">
                <div class="mb-4 flex items-center justify-between">
                    <span class="text-foreground text-xs font-semibold tracking-wider uppercase">Notes Activity</span>
                    <span class="text-muted-foreground/70 text-xs">Last 7 days</span>
                </div>

                <div class="flex h-32 items-end justify-between gap-1.5">
                    <div
                        v-for="(count, index) in (notesData?.chart ?? [0,0,0,0,0,0,0])"
                        :key="index"
                        class="flex flex-1 flex-col items-center gap-1"
                    >
                        <div class="bg-popover relative w-full overflow-hidden rounded-t-sm" style="height: 100px">
                            <div
                                class="bg-gradient-to-t from-primary-pressed to-primary absolute bottom-0 w-full rounded-t-sm transition-all duration-500"
                                :style="{ height: (count / chartMax) * 100 + '%' }"
                            />
                        </div>
                        <span class="text-muted-foreground/70 text-[10px]">{{ chartLabels[index] }}</span>
                    </div>
                </div>
            </BentoCell>

            <!-- NOTES BREAKDOWN (col-span-2): stat chips + New Note -->
            <BentoCell class="md:col-span-2 lg:col-span-2 p-5">
                <div class="mb-3 flex items-center justify-between">
                    <span class="text-foreground text-xs font-semibold tracking-wider uppercase">Notes</span>
                    <Link
                        :href="notesRoute.index().url"
                        class="text-primary hover:text-primary-hover flex items-center gap-1 text-xs font-medium transition-colors"
                    >
                        View all
                        <ArrowUpRight :size="12" />
                    </Link>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-popover rounded-md p-2.5">
                        <p class="text-muted-foreground/70 text-[10px] tracking-wider uppercase">Total</p>
                        <p class="text-foreground font-mono text-xl font-bold tabular-nums">{{ notesData?.total ?? 0 }}</p>
                    </div>
                    <div class="bg-popover rounded-md p-2.5">
                        <div class="text-muted-foreground/70 mb-0.5 flex items-center gap-1 text-[10px] tracking-wider uppercase">
                            <Star :size="9" class="text-gold" />
                            Favorites
                        </div>
                        <p class="text-gold font-mono text-xl font-bold tabular-nums">{{ notesData?.favorite ?? 0 }}</p>
                    </div>
                    <div class="bg-popover rounded-md p-2.5">
                        <div class="text-muted-foreground/70 mb-0.5 flex items-center gap-1 text-[10px] tracking-wider uppercase">
                            <Globe :size="9" class="text-primary" />
                            Public
                        </div>
                        <p class="text-foreground font-mono text-xl font-bold tabular-nums">{{ notesData?.public ?? 0 }}</p>
                    </div>
                    <div class="bg-popover rounded-md p-2.5">
                        <div class="text-muted-foreground/70 mb-0.5 flex items-center gap-1 text-[10px] tracking-wider uppercase">
                            <Trash2 :size="9" class="text-muted-foreground" />
                            Trashed
                        </div>
                        <p class="text-foreground font-mono text-xl font-bold tabular-nums">{{ notesData?.deleted ?? 0 }}</p>
                    </div>
                </div>

                <Link
                    :href="notesRoute.create().url"
                    class="bg-primary hover:bg-primary-hover mt-3 flex w-full items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold text-white transition-all"
                >
                    <Plus :size="15" />
                    New Note
                </Link>
            </BentoCell>

            <!-- STORAGE (col-span-1) -->
            <BentoCell v-if="storage" class="p-5">
                <div class="mb-3 flex items-center gap-2">
                    <HardDrive :size="14" class="text-primary" />
                    <span class="text-foreground text-xs font-semibold tracking-wider uppercase">Storage</span>
                </div>
                <div class="space-y-2">
                    <div class="flex items-baseline justify-between">
                        <span class="text-muted-foreground text-xs">Files</span>
                        <span class="text-foreground font-mono text-lg font-bold tabular-nums">{{ storage.files }}</span>
                    </div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-muted-foreground text-xs">Used</span>
                        <span class="text-foreground font-mono text-lg font-bold tabular-nums">{{ formatBytes(storage.bytes) }}</span>
                    </div>
                </div>
            </BentoCell>

            <!-- API KEYS (col-span-1) -->
            <BentoCell v-if="apiKeys" class="p-5">
                <div class="mb-3 flex items-center gap-2">
                    <Key :size="14" class="text-primary" />
                    <span class="text-foreground text-xs font-semibold tracking-wider uppercase">API Keys</span>
                </div>
                <div class="space-y-2">
                    <div class="flex items-baseline justify-between">
                        <span class="text-muted-foreground text-xs">Active</span>
                        <span class="text-success font-mono text-lg font-bold tabular-nums">{{ apiKeys.active }}</span>
                    </div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-muted-foreground text-xs">Revoked</span>
                        <span class="text-destructive font-mono text-lg font-bold tabular-nums">{{ apiKeys.revoked }}</span>
                    </div>
                </div>
            </BentoCell>

            <!-- QUICK LINKS (admin, full-width row; interactive → tv-card) -->
            <div v-if="externalLinks.length > 0" class="md:col-span-2 lg:col-span-4">
                <div class="mb-2 flex items-center gap-2">
                    <Settings :size="14" class="text-primary" />
                    <span class="text-foreground text-xs font-semibold tracking-wider uppercase">Quick Links</span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <a
                        v-for="link in externalLinks"
                        :key="link.title"
                        :href="link.href"
                        target="_blank"
                        class="border-border bg-card tv-card group flex items-center gap-3 rounded-lg border p-3 transition-all"
                    >
                        <div class="bg-primary/10 flex h-9 w-9 shrink-0 items-center justify-center rounded-md">
                            <component :is="link.icon" :size="16" class="text-primary" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-foreground truncate text-sm font-semibold">{{ link.title }}</p>
                            <p class="text-muted-foreground/70 truncate text-xs">{{ link.description }}</p>
                        </div>
                        <ArrowUpRight :size="14" class="text-muted-foreground/70 group-hover:text-foreground shrink-0 transition-colors" />
                    </a>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
```

Design notes for the implementer (do not change behavior):
- The decorative `<header>` (Ghost icon-square + "Dashboard" title + subtitle) is **deleted**. The page title "Dashboard" still appears in the sticky topbar via the breadcrumb.
- `defineProps` moved above the computeds so `props.notesData` / `props.auth` references are not TDZ-dependent (clean up; behavior unchanged).
- Removed unused imports: `Ghost` (page header), `BookOpen`/`Calendar`/`BarChart3` (per-section header icons — sections now use plain uppercase labels).
- The 7-day chart bar gradient changes from legacy `from-s-violet-deep to-s-violet` to Twitch `from-primary-pressed to-primary`.
- `externalLinks` drops the per-link `color` gradient field; Quick Links are uniform `bg-primary/10 text-primary` tiles (accent discipline). `tv-card` is applied here because these cells ARE interactive (links).
- Stat cells (Balance, Activity, Notes, Storage, API Keys) intentionally have **no `tv-card`** hover-lift — they are not clickable, so lifting would mislead.
- All numbers stay `font-mono tabular-nums`; signed values stay `text-success` / `text-destructive`; favorites stay `text-gold` (Plans 1-3 conventions preserved).
- Grid: `grid-cols-1 md:grid-cols-2 lg:grid-cols-4`. Hero/Activity/Breakdown span 2; Storage + API Keys are 1 each (share a row on md/lg); Quick Links span all 4 on lg.

- [ ] **Step 2: Lint + build**

Run:
```bash
npx eslint resources/js/pages/Dashboard.vue resources/js/components/BentoCell.vue; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0; build succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/pages/Dashboard.vue resources/js/components/BentoCell.vue
```
Pause for review.

---

## Task 3: Verification gate

**Files:** none (verification only)

- [ ] **Step 1: Build**

```bash
npm run build 2>&1 | tail -2
```
Must succeed.

- [ ] **Step 2: Lint the changed files**

```bash
npx eslint resources/js/pages/Dashboard.vue resources/js/components/BentoCell.vue 2>&1 | tail -5; echo "exit: $?"
```
Exit 0.

- [ ] **Step 3: Manual visual check**

With the dev server running, open `/dashboard`. Confirm:
- No decorative page header (no Ghost icon-square); "Dashboard" shows only in the topbar breadcrumb.
- Bento grid: Balance hero (large, with This Month inside) on the left; Notes Activity chart wide; Notes breakdown with 4 chips + New Note; Storage + API Keys as smaller cells; Quick Links row at the bottom (admin only).
- Cells do NOT hover-lift except the Quick Links tiles.
- Numbers are mono/tabular; balance + net are green/red by sign; favorites gold.
- Responsive: narrows to 2 columns at `md`, stacks at mobile.

- [ ] **Step 4: Report** Plan 1 complete. Do NOT commit. Tell the user the Cockpit language has landed on the flagship Dashboard; next plan covers the list pages (Notes/Finance/Tags dense rows + `.tv-row` motion + toolbar-row).

---

## Self-Review Notes

- **Spec coverage:** Spec Section 2.1 (kill decorative header) — Task 2 deletes the `<header>`. Section 2.2 (cards → cells; no hover-lift on non-interactive) — Task 1 `BentoCell` omits `tv-card`; Task 2 applies `tv-card` only to Quick Links. Section 2.3 (density + mono) — Task 2 tightens rhythm (`p-5`, `gap-3`, `p-2.5` chips) and keeps mono/tabular. Section 3 Dashboard row — hero balance (col-span-2) with this-month income/expense + net, activity strip, notes chips, storage, api keys, quick-links row. All covered.
- **Deferred (later plans):** `.tv-row` motion + dense-row anatomy + toolbar-row (Phase 3, list pages); detail/form/tools pages (Phase 4); command palette (Phase 5). None needed for the Dashboard milestone.
- **Placeholder scan:** none — every step has complete code.
- **Type/prop consistency:** the `defineProps` shape is identical to the current file (finance/notesData/thisMonth/storage/apiKeys); all template references (`finance.balance`, `thisMonth.income_change`, `notesData.chart`, `storage.bytes`, `apiKeys.active`, etc.) match. `BentoCell` props (`class`) match its usage. `externalLinks` items no longer have `color` — verified the template doesn't reference `link.color`.
- **No auto-commit** anywhere in the plan.
