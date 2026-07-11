# Cockpit Overhaul — Plan 3: Finance + Tags (reuse primitives)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild the Finance and Tags list pages in the Cockpit language, reusing the `PageToolbar` and `.tv-row` primitives from Plan 2. Finance: toolbar + slim summary strip + dense transaction rows (table-like). Tags: toolbar + tightened compact cells. Both: kill the decorative header, fix lingering accent bugs (expense `text-gold` → `text-destructive`; delete-hover red → destructive).

**Architecture:** Plan 3 of the Cockpit overhaul (spec Phase 3). Both pages' existing data/modal logic is preserved unchanged — only the template restructures (plus the targeted accent-class fixes). Detail/form pages (Note show, create/edit forms, Settings, Auth, tools) and the command palette are later plans.

**Tech Stack:** Vue 3 `<script setup>`, Inertia v3, Tailwind v4 (Twitch tokens), lucide-vue-next.

**Scope guardrails:** no auto-commit; don't touch `farizink.github.io/`, `app/Filament/`, `resources/js/excalidraw/`, backend PHP. Verification = `npm run build` + `npx eslint <changed files>` (exit 0). No Vue unit tests.

---

## File Structure (this plan)

**Modify (full content replacement of each):**
- `resources/js/pages/finance/index.vue` — `<script>` unchanged; `<template>`: `PageToolbar` (replaces header) + slim summary strip (replaces 3 big cards) + dense `.tv-row` transaction rows (replaces card list) + empty/pagination restyled; both modals reproduced with the expense `text-gold` → `text-destructive` fix.
- `resources/js/pages/tags/index.vue` — `<script>` unchanged; `<template>`: `PageToolbar` (replaces header) + tightened search/sort + compact cells (`p-3`, delete-hover → `destructive`); both modals reproduced verbatim.

**Reused (already exist, no change):** `resources/js/components/PageToolbar.vue`, `.tv-row`/`.tv-row-actions` (motion.css).

---

## Task 1: Rebuild `finance/index.vue`

**Files:**
- Modify (full content replacement): `resources/js/pages/finance/index.vue`

- [ ] **Step 1: Replace the entire file**

Use the Write tool. The `<script setup>` is preserved exactly (props destructuring, `formatAmount`, `formatDate`, modal state, `emptyForm`, `openCreateModal`, `openEditModal`, `toAmount`, `createTransaction`, `updateTransaction`). Imports: drop `DollarSign` (no longer used — was only the big balance icon), drop `Calendar`/`Tag as TagIcon` (dense row drops the calendar/tag icons in favor of mono text + tag chips), add `PageToolbar`. Template: toolbar → summary strip → dense rows → empty → pagination → 2 modals (expense selected-state fixed to destructive).

```vue
<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Wallet,
    Plus,
    ArrowUpRight,
    ArrowDownRight,
    Pencil,
    Save,
    X,
    Loader2,
} from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import PageToolbar from '@/components/PageToolbar.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import finance from '@/routes/finance';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Finance', href: finance.index().url },
];

const { transactions, pagination, summary } = defineProps<{
    transactions?: Array<{
        id: string;
        type: 'income' | 'expense';
        amount: number;
        description: string | null;
        transaction_date: string;
        created_at: string;
        tags: Array<{
            id: string;
            name: string;
            color: string;
        }>;
    }>;
    pagination?: {
        page: number;
        limit: number;
        total: number;
        totalPages: number;
    };
    summary?: {
        total_income: number;
        total_expense: number;
        balance: number;
    };
    filters?: {
        type?: string;
        search?: string;
        tag?: string;
        from?: string;
        to?: string;
    };
}>();

const formatAmount = (amount: number) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(amount);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};

// Modal states
type TxType = 'income' | 'expense';
type TagOption = { id: string; name: string; color: string };

const isCreateModalOpen = ref(false);
const isEditModalOpen = ref(false);

const emptyForm = () => ({
    type: 'expense' as TxType,
    amount: '' as string | number,
    description: '',
    transaction_date: new Date().toISOString().slice(0, 16),
    tag_ids: [] as string[],
    errors: {} as Record<string, string>,
    processing: false,
});

const createForm = ref(emptyForm());
const editForm = ref({
    id: '',
    ...emptyForm(),
});

const openCreateModal = () => {
    createForm.value = emptyForm();
    isCreateModalOpen.value = true;
};

const openEditModal = (transaction: {
    id: string;
    type: TxType;
    amount: number;
    description: string | null;
    transaction_date: string;
    tags?: TagOption[];
}) => {
    editForm.value = {
        id: transaction.id,
        type: transaction.type,
        amount: transaction.amount,
        description: transaction.description ?? '',
        transaction_date: transaction.transaction_date
            ? new Date(transaction.transaction_date).toISOString().slice(0, 16)
            : new Date().toISOString().slice(0, 16),
        tag_ids: transaction.tags?.map((t) => t.id) ?? [],
        errors: {},
        processing: false,
    };
    isEditModalOpen.value = true;
};

const toAmount = (value: string | number) =>
    typeof value === 'string' ? parseInt(value, 10) : value;

const createTransaction = async () => {
    createForm.value.processing = true;
    createForm.value.errors = {};
    try {
        await axios.post(finance.store().url, {
            type: createForm.value.type,
            amount: toAmount(createForm.value.amount),
            description: createForm.value.description,
            transaction_date: createForm.value.transaction_date,
            tag_ids: createForm.value.tag_ids,
        });
        isCreateModalOpen.value = false;
        router.reload({ only: ['transactions', 'summary', 'pagination'] });
    } catch (error: any) {
        if (error.response?.status === 422) {
            createForm.value.errors = error.response.data.errors;
        }
    } finally {
        createForm.value.processing = false;
    }
};

const updateTransaction = async () => {
    editForm.value.processing = true;
    editForm.value.errors = {};
    try {
        await axios.put(finance.update(editForm.value.id).url, {
            type: editForm.value.type,
            amount: toAmount(editForm.value.amount),
            description: editForm.value.description,
            transaction_date: editForm.value.transaction_date,
            tag_ids: editForm.value.tag_ids,
        });
        isEditModalOpen.value = false;
        router.reload({ only: ['transactions', 'summary', 'pagination'] });
    } catch (error: any) {
        if (error.response?.status === 422) {
            editForm.value.errors = error.response.data.errors;
        }
    } finally {
        editForm.value.processing = false;
    }
};
</script>

<template>
    <Head title="Finance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar (replaces decorative header) -->
        <PageToolbar>
            <template #left>
                <h1 class="text-foreground text-lg font-bold tracking-tight">Finance</h1>
                <span class="text-muted-foreground/70 font-mono text-xs tabular-nums">
                    {{ pagination?.total ?? 0 }} transactions
                </span>
            </template>
            <template #right>
                <Button size="sm" @click="openCreateModal">
                    <Plus :size="15" />
                    Add Transaction
                </Button>
            </template>
        </PageToolbar>

        <!-- Summary strip (compact, 3 cells) -->
        <div v-if="summary" class="mb-4 grid grid-cols-3 gap-2">
            <div class="border-border bg-card rounded-lg border p-3">
                <p class="text-muted-foreground/70 text-[10px] tracking-wider uppercase">Income</p>
                <p class="text-success font-mono text-base font-bold tracking-tight tabular-nums sm:text-lg">
                    {{ formatAmount(summary.total_income) }}
                </p>
            </div>
            <div class="border-border bg-card rounded-lg border p-3">
                <p class="text-muted-foreground/70 text-[10px] tracking-wider uppercase">Expense</p>
                <p class="text-destructive font-mono text-base font-bold tracking-tight tabular-nums sm:text-lg">
                    {{ formatAmount(summary.total_expense) }}
                </p>
            </div>
            <div class="border-border bg-card rounded-lg border p-3">
                <p class="text-muted-foreground/70 text-[10px] tracking-wider uppercase">Balance</p>
                <p
                    class="font-mono text-base font-bold tracking-tight tabular-nums sm:text-lg"
                    :class="summary.balance >= 0 ? 'text-success' : 'text-destructive'"
                >
                    {{ formatAmount(summary.balance) }}
                </p>
            </div>
        </div>

        <!-- Transactions (dense rows) -->
        <div v-if="transactions && transactions.length > 0" class="divide-border divide-y">
            <div
                v-for="transaction in transactions"
                :key="transaction.id"
                class="tv-row group flex items-center gap-3 px-1 py-2.5"
            >
                <ArrowUpRight v-if="transaction.type === 'income'" :size="16" class="text-success shrink-0" />
                <ArrowDownRight v-else :size="16" class="text-destructive shrink-0" />

                <div class="min-w-0 flex-1">
                    <p class="text-foreground truncate text-sm font-medium">
                        {{ transaction.description || 'No description' }}
                    </p>
                    <div class="flex items-center gap-2">
                        <span class="text-muted-foreground/70 font-mono text-xs tabular-nums">
                            {{ formatDate(transaction.transaction_date) }}
                        </span>
                        <span
                            v-for="tag in transaction.tags.slice(0, 2)"
                            :key="tag.id"
                            class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-medium"
                            :style="{ backgroundColor: tag.color + '18', color: tag.color }"
                        >
                            {{ tag.name }}
                        </span>
                        <span v-if="transaction.tags.length > 2" class="text-muted-foreground/70 text-[10px]">
                            +{{ transaction.tags.length - 2 }}
                        </span>
                    </div>
                </div>

                <span
                    class="font-mono text-sm font-bold tabular-nums"
                    :class="transaction.type === 'income' ? 'text-success' : 'text-destructive'"
                >
                    {{ transaction.type === 'income' ? '+' : '-' }}{{ formatAmount(transaction.amount) }}
                </span>

                <div class="tv-row-actions relative z-10 flex shrink-0 items-center">
                    <button
                        @click="openEditModal(transaction)"
                        class="text-muted-foreground hover:text-foreground hover:bg-popover rounded-md p-1.5 transition-colors"
                        title="Edit transaction"
                    >
                        <Pencil :size="13" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="border-border bg-card mt-2 flex flex-col items-center justify-center rounded-lg border p-12"
        >
            <div class="border-border bg-popover mb-4 flex h-14 w-14 items-center justify-center rounded-lg border">
                <Wallet :size="26" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No transactions yet</h3>
            <p class="text-muted-foreground/70 mb-5 text-sm">Start tracking your finances</p>
            <Button size="sm" @click="openCreateModal">
                <Plus :size="15" />
                Add Transaction
            </Button>
        </div>

        <!-- Pagination -->
        <div
            v-if="pagination && pagination.totalPages > 1"
            class="mt-6 flex items-center justify-center gap-1"
        >
            <Link
                v-for="page in pagination.totalPages"
                :key="page"
                :href="finance.index({ query: { page } }).url"
                class="flex h-8 w-8 items-center justify-center rounded-md text-xs font-medium transition-colors"
                :class="pagination.page === page
                    ? 'bg-primary text-white'
                    : 'border-border bg-card text-muted-foreground hover:bg-muted border'"
            >
                {{ page }}
            </Link>
        </div>

        <!-- Create Transaction Modal -->
        <Dialog :open="isCreateModalOpen" @update:open="isCreateModalOpen = $event">
            <DialogContent class="border-border bg-card border-border max-w-md rounded-lg">
                <DialogHeader>
                    <DialogTitle class="text-foreground">Add Transaction</DialogTitle>
                    <DialogDescription class="text-muted-foreground">Record a new income or expense</DialogDescription>
                </DialogHeader>

                <div class="space-y-5 py-2">
                    <!-- Type -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Type *</label>
                        <div class="flex gap-3">
                            <button
                                type="button"
                                @click="createForm.type = 'income'"
                                class="flex flex-1 items-center justify-center gap-2 rounded-md border px-4 py-2.5 transition-colors"
                                :class="createForm.type === 'income'
                                    ? 'border-primary/40 bg-primary/15 text-primary'
                                    : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                            >
                                <ArrowUpRight :size="16" />
                                <span class="text-sm font-medium">Income</span>
                            </button>
                            <button
                                type="button"
                                @click="createForm.type = 'expense'"
                                class="flex flex-1 items-center justify-center gap-2 rounded-md border px-4 py-2.5 transition-colors"
                                :class="createForm.type === 'expense'
                                    ? 'border-destructive/40 bg-destructive/15 text-destructive'
                                    : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                            >
                                <ArrowDownRight :size="16" />
                                <span class="text-sm font-medium">Expense</span>
                            </button>
                        </div>
                    </div>

                    <!-- Amount -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Amount (IDR) *</label>
                        <input
                            v-model="createForm.amount"
                            type="number"
                            min="1"
                            placeholder="e.g. 50000"
                            class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': createForm.errors.amount }"
                        />
                        <p v-if="createForm.errors.amount" class="text-destructive text-xs">{{ createForm.errors.amount }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Description</label>
                        <input
                            v-model="createForm.description"
                            type="text"
                            placeholder="e.g. Makan siang"
                            class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': createForm.errors.description }"
                        />
                        <p v-if="createForm.errors.description" class="text-destructive text-xs">{{ createForm.errors.description }}</p>
                    </div>

                    <!-- Date -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Date</label>
                        <input
                            v-model="createForm.transaction_date"
                            type="datetime-local"
                            class="border-border bg-popover text-foreground focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 transition-colors focus:ring-2 focus:outline-none"
                        />
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="isCreateModalOpen = false">
                        <X :size="14" class="mr-1.5" />Cancel
                    </Button>
                    <Button type="button" :disabled="createForm.processing" @click="createTransaction">
                        <Loader2 v-if="createForm.processing" :size="14" class="mr-1.5 animate-spin" />
                        <Save v-else :size="14" class="mr-1.5" />
                        {{ createForm.processing ? 'Adding...' : 'Add Transaction' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Edit Transaction Modal -->
        <Dialog :open="isEditModalOpen" @update:open="isEditModalOpen = $event">
            <DialogContent class="border-border bg-card border-border max-w-md rounded-lg">
                <DialogHeader>
                    <DialogTitle class="text-foreground">Edit Transaction</DialogTitle>
                    <DialogDescription class="text-muted-foreground">Update transaction details</DialogDescription>
                </DialogHeader>

                <div class="space-y-5 py-2">
                    <!-- Type -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Type *</label>
                        <div class="flex gap-3">
                            <button
                                type="button"
                                @click="editForm.type = 'income'"
                                class="flex flex-1 items-center justify-center gap-2 rounded-md border px-4 py-2.5 transition-colors"
                                :class="editForm.type === 'income'
                                    ? 'border-primary/40 bg-primary/15 text-primary'
                                    : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                            >
                                <ArrowUpRight :size="16" />
                                <span class="text-sm font-medium">Income</span>
                            </button>
                            <button
                                type="button"
                                @click="editForm.type = 'expense'"
                                class="flex flex-1 items-center justify-center gap-2 rounded-md border px-4 py-2.5 transition-colors"
                                :class="editForm.type === 'expense'
                                    ? 'border-destructive/40 bg-destructive/15 text-destructive'
                                    : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                            >
                                <ArrowDownRight :size="16" />
                                <span class="text-sm font-medium">Expense</span>
                            </button>
                        </div>
                    </div>

                    <!-- Amount -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Amount (IDR) *</label>
                        <input
                            v-model="editForm.amount"
                            type="number"
                            min="1"
                            class="border-border bg-popover text-foreground focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': editForm.errors.amount }"
                        />
                        <p v-if="editForm.errors.amount" class="text-destructive text-xs">{{ editForm.errors.amount }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Description</label>
                        <input
                            v-model="editForm.description"
                            type="text"
                            class="border-border bg-popover text-foreground focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': editForm.errors.description }"
                        />
                        <p v-if="editForm.errors.description" class="text-destructive text-xs">{{ editForm.errors.description }}</p>
                    </div>

                    <!-- Date -->
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Date</label>
                        <input
                            v-model="editForm.transaction_date"
                            type="datetime-local"
                            class="border-border bg-popover text-foreground focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 transition-colors focus:ring-2 focus:outline-none"
                        />
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="isEditModalOpen = false">
                        <X :size="14" class="mr-1.5" />Cancel
                    </Button>
                    <Button type="button" :disabled="editForm.processing" @click="updateTransaction">
                        <Loader2 v-if="editForm.processing" :size="14" class="mr-1.5 animate-spin" />
                        <Save v-else :size="14" class="mr-1.5" />
                        {{ editForm.processing ? 'Saving...' : 'Save Changes' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
```

Design notes (do not change behavior):
- Decorative `<header>` (Wallet icon-square + title + subtitle) → `PageToolbar` (`Finance · N transactions` + `Add Transaction`).
- 3 big summary cards → a compact 3-cell strip (`grid-cols-3 gap-2`, `p-3`, mono numbers).
- Transaction cards → dense `.tv-row` rows (hairline-divided). Row = type arrow (success/destructive) + description + date(mono) + tag chips + amount(mono, signed/colored) + revealed edit. Rows are not links (Finance has no per-tx detail page; edit is inline via modal).
- **Accent fix:** expense was `text-gold` (from the old pink→gold alias) — now `text-destructive` everywhere (row icon, summary, modal type-button selected state). Error borders/text `red-500`/`red-400` → `destructive`.
- Modal shapes/inputs/buttons/labels preserved exactly; only classes tightened (`rounded-xl`→`rounded-md`, focus ring `primary/15`).
- Imports: dropped `DollarSign` (big balance icon gone), `Calendar` + `Tag as TagIcon` (dense row uses mono text + chips, no icons). Added `PageToolbar`. Kept `Wallet` (empty state).

- [ ] **Step 2: Lint + build**

```bash
npx eslint resources/js/pages/finance/index.vue; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0; build succeeds.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/pages/finance/index.vue
```
Pause for review.

---

## Task 2: Rebuild `tags/index.vue`

**Files:**
- Modify (full content replacement): `resources/js/pages/tags/index.vue`

- [ ] **Step 1: Replace the entire file**

`<script setup>` unchanged (search/sort/modal logic, `colorPresets`, all CRUD). Imports: add `PageToolbar`. Template: `PageToolbar` replaces the header; search/sort tightened; tag cells tightened (`p-3`) with delete-hover → `destructive`; both modals reproduced verbatim from the current file.

```vue
<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Plus,
    Folder,
    Trash2,
    Pencil,
    Save,
    X,
    Loader2,
    FileText,
    Search,
    ArrowUpDown,
} from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import PageToolbar from '@/components/PageToolbar.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import tagsRoute from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tags', href: tagsRoute.index().url },
];

const props = defineProps<{
    tags?: Array<{
        id: string;
        tag: string;
        name: string;
        color: string;
        notes_count: number;
    }>;
    filters?: {
        search: string;
        order_by: string;
        order_direction: string;
    };
}>();

// Search
const searchQuery = ref(props.filters?.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const applyFilters = (overrides: Record<string, string | null> = {}) => {
    const params: Record<string, string | null> = {
        search: searchQuery.value || null,
        order_by: props.filters?.order_by ?? 'created_at',
        order_direction: props.filters?.order_direction ?? 'desc',
        ...overrides,
    };

    const cleaned: Record<string, string> = {};
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== '') {
            cleaned[key] = value;
        }
    }

    router.get(tagsRoute.index().url, cleaned, {
        preserveState: true,
        preserveScroll: true,
    });
};

const debouncedSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const toggleSort = () => {
    const current = props.filters?.order_direction ?? 'desc';
    applyFilters({ order_direction: current === 'desc' ? 'asc' : 'desc' });
};

// Modal states
const isCreateModalOpen = ref(false);
const isEditModalOpen = ref(false);

const createForm = ref({
    tag: '',
    name: '',
    color: '#3B82F6',
    errors: {} as Record<string, string>,
    processing: false,
});

const editForm = ref({
    id: '',
    tag: '',
    name: '',
    color: '#3B82F6',
    errors: {} as Record<string, string>,
    processing: false,
});

const openCreateModal = () => {
    createForm.value = { tag: '', name: '', color: '#3B82F6', errors: {}, processing: false };
    isCreateModalOpen.value = true;
};

const openEditModal = (tag: any) => {
    editForm.value = { id: tag.id, tag: tag.tag, name: tag.name, color: tag.color, errors: {}, processing: false };
    isEditModalOpen.value = true;
};

const createTag = async () => {
    createForm.value.processing = true;
    createForm.value.errors = {};
    try {
        await axios.post(tagsRoute.store().url, {
            tag: createForm.value.tag,
            name: createForm.value.name,
            color: createForm.value.color,
        });
        isCreateModalOpen.value = false;
        router.reload({ only: ['tags'] });
    } catch (error: any) {
        if (error.response?.status === 422) {
            createForm.value.errors = error.response.data.errors;
        }
    } finally {
        createForm.value.processing = false;
    }
};

const updateTag = async () => {
    editForm.value.processing = true;
    editForm.value.errors = {};
    try {
        await axios.put(tagsRoute.update(editForm.value.tag).url, {
            name: editForm.value.name,
            color: editForm.value.color,
        });
        isEditModalOpen.value = false;
        router.reload({ only: ['tags'] });
    } catch (error: any) {
        if (error.response?.status === 422) {
            editForm.value.errors = error.response.data.errors;
        }
    } finally {
        editForm.value.processing = false;
    }
};

const deleteTag = (tag: any) => {
    if (confirm('Are you sure you want to delete this tag?')) {
        router.delete(tagsRoute.destroy(tag.id).url);
    }
};

const colorPresets = [
    '#3B82F6', '#EF4444', '#10B981', '#F59E0B', '#8B5CF6',
    '#EC4899', '#06B6D4', '#84CC16', '#F97316', '#6366F1',
    '#14B8A6', '#533afd',
];
</script>

<template>
    <Head title="Tags" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <PageToolbar>
            <template #left>
                <h1 class="text-foreground text-lg font-bold tracking-tight">Tags</h1>
                <span class="text-muted-foreground/70 font-mono text-xs tabular-nums">
                    {{ tags?.length ?? 0 }} total
                </span>
            </template>
            <template #right>
                <Button size="sm" @click="openCreateModal">
                    <Plus :size="15" />
                    New Tag
                </Button>
            </template>
        </PageToolbar>

        <!-- Search & Sort -->
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <div class="relative min-w-0 flex-1">
                <Search :size="16" class="text-muted-foreground/70 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                    v-model="searchQuery"
                    @input="debouncedSearch"
                    type="text"
                    placeholder="Search tags..."
                    class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border py-2 pr-4 pl-9 text-sm transition-colors focus:ring-2 focus:outline-none"
                />
            </div>
            <button
                @click="toggleSort"
                class="border-border bg-popover hover:bg-muted text-muted-foreground inline-flex items-center gap-1 rounded-md border px-2.5 py-2 text-xs font-medium transition-colors"
            >
                <ArrowUpDown :size="12" />
                {{ (filters?.order_direction ?? 'desc') === 'desc' ? 'Newest' : 'Oldest' }}
            </button>
        </div>

        <!-- Tags grid (compact cells) -->
        <div
            v-if="tags && tags.length > 0"
            class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4"
        >
            <div
                v-for="tag in tags"
                :key="tag.id"
                class="border-border bg-card group relative overflow-hidden rounded-lg border p-3 transition-colors hover:bg-muted"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="mb-0.5 flex items-center gap-2">
                            <div
                                class="size-2.5 shrink-0 rounded-full"
                                :style="{ backgroundColor: tag.color }"
                            />
                            <h3 class="text-foreground truncate text-sm font-semibold">{{ tag.name }}</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <p class="text-muted-foreground/70 font-mono text-[10px]">@{{ tag.tag }}</p>
                            <span class="text-muted-foreground/70 font-mono text-[10px] tabular-nums">
                                {{ tag.notes_count }} note{{ tag.notes_count !== 1 ? 's' : '' }}
                            </span>
                        </div>
                    </div>
                    <!-- Hover actions -->
                    <div class="flex shrink-0 items-center gap-0.5 opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100">
                        <button
                            @click.stop="openEditModal(tag)"
                            class="text-muted-foreground hover:text-foreground hover:bg-popover flex size-7 items-center justify-center rounded-md transition-colors"
                            title="Edit tag"
                        >
                            <Pencil :size="12" />
                        </button>
                        <button
                            @click.stop="deleteTag(tag)"
                            class="text-muted-foreground hover:bg-destructive/10 hover:text-destructive flex size-7 items-center justify-center rounded-md transition-colors"
                            title="Delete tag"
                        >
                            <Trash2 :size="12" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="border-border bg-card mt-2 flex flex-col items-center justify-center rounded-lg border p-12"
        >
            <div class="border-border bg-popover mb-4 flex h-14 w-14 items-center justify-center rounded-lg border">
                <Folder :size="26" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No tags yet</h3>
            <p class="text-muted-foreground/70 mb-5 text-sm">Create tags to organize your notes</p>
            <Button size="sm" @click="openCreateModal">
                <Plus :size="15" />
                Create Tag
            </Button>
        </div>

        <!-- Create Modal -->
        <Dialog :open="isCreateModalOpen" @update:open="isCreateModalOpen = $event">
            <DialogContent class="border-border bg-card border-border max-w-md rounded-lg">
                <DialogHeader>
                    <DialogTitle class="text-foreground">Create Tag</DialogTitle>
                    <DialogDescription class="text-muted-foreground">Add a new tag to organize your content</DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Tag ID *</label>
                        <input
                            v-model="createForm.tag"
                            type="text"
                            placeholder="e.g., work, personal, ideas"
                            class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 font-mono text-sm transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': createForm.errors.tag }"
                        />
                        <p v-if="createForm.errors.tag" class="text-destructive text-xs">{{ createForm.errors.tag }}</p>
                        <p class="text-muted-foreground/70 text-[10px]">Unique identifier (lowercase, no spaces)</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Display Name *</label>
                        <input
                            v-model="createForm.name"
                            type="text"
                            placeholder="e.g., Work, Personal, Ideas"
                            class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 text-sm transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': createForm.errors.name }"
                        />
                        <p v-if="createForm.errors.name" class="text-destructive text-xs">{{ createForm.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Color</label>
                        <div class="flex items-center gap-3">
                            <input
                                v-model="createForm.color"
                                type="color"
                                class="border-border bg-popover h-10 w-14 cursor-pointer rounded-md border-2 focus:outline-none"
                            />
                            <span class="text-muted-foreground font-mono text-xs">{{ createForm.color }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="preset in colorPresets"
                                :key="preset"
                                @click="createForm.color = preset"
                                class="size-6 rounded-md border-2 transition-transform hover:scale-110"
                                :class="createForm.color === preset ? 'border-transparent ring-2 ring-white ring-offset-1 ring-offset-background' : 'border-border'"
                                :style="{ backgroundColor: preset }"
                            />
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="isCreateModalOpen = false">
                        <X :size="14" class="mr-1.5" />Cancel
                    </Button>
                    <Button type="button" :disabled="createForm.processing" @click="createTag">
                        <Loader2 v-if="createForm.processing" :size="14" class="mr-1.5 animate-spin" />
                        <Save v-else :size="14" class="mr-1.5" />
                        {{ createForm.processing ? 'Creating...' : 'Create' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog :open="isEditModalOpen" @update:open="isEditModalOpen = $event">
            <DialogContent class="border-border bg-card border-border max-w-md rounded-lg">
                <DialogHeader>
                    <DialogTitle class="text-foreground">Edit Tag</DialogTitle>
                    <DialogDescription class="text-muted-foreground">Update "{{ editForm.name }}"</DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <div class="space-y-2">
                        <label class="text-muted-foreground text-sm font-medium">Tag ID</label>
                        <div class="border-border bg-popover rounded-md border px-4 py-2.5">
                            <span class="text-muted-foreground/70 font-mono text-sm">{{ editForm.tag }}</span>
                        </div>
                        <p class="text-muted-foreground/70 text-[10px]">Cannot be changed</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Display Name *</label>
                        <input
                            v-model="editForm.name"
                            type="text"
                            class="border-border bg-popover text-foreground focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 text-sm transition-colors focus:ring-2 focus:outline-none"
                        />
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Color</label>
                        <div class="flex items-center gap-3">
                            <input
                                v-model="editForm.color"
                                type="color"
                                class="border-border bg-popover h-10 w-14 cursor-pointer rounded-md border-2 focus:outline-none"
                            />
                            <span class="text-muted-foreground font-mono text-xs">{{ editForm.color }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="preset in colorPresets"
                                :key="preset"
                                @click="editForm.color = preset"
                                class="size-6 rounded-md border-2 transition-transform hover:scale-110"
                                :class="editForm.color === preset ? 'border-transparent ring-2 ring-white ring-offset-1 ring-offset-background' : 'border-border'"
                                :style="{ backgroundColor: preset }"
                            />
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="isEditModalOpen = false">
                        <X :size="14" class="mr-1.5" />Cancel
                    </Button>
                    <Button type="button" :disabled="editForm.processing" @click="updateTag">
                        <Loader2 v-if="editForm.processing" :size="14" class="mr-1.5 animate-spin" />
                        <Save v-else :size="14" class="mr-1.5" />
                        {{ editForm.processing ? 'Saving...' : 'Save' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
```

Design notes (do not change behavior):
- Decorative `<header>` (Folder icon-square) → `PageToolbar` (`Tags · N total` + `New Tag`).
- Tag cells tightened: `p-4`→`p-3`, denser layout (color dot + name on one line; `@handle` + note-count on the next, mono). Cells use `hover:bg-muted` (no `tv-card` lift — they're not single-link cards; they reveal actions).
- Hover actions (edit + delete) also reveal on `focus-within` (keyboard a11y) — added `focus-within:opacity-100` alongside `group-hover:opacity-100`.
- **Accent fix:** delete-hover was `hover:bg-red-500/10 hover:text-red-400` → `hover:bg-destructive/10 hover:text-destructive`. Error borders/text `red-500`/`red-400` → `destructive`.
- `colorPresets` and default `#3B82F6` left as-is — these are user-chosen tag colors (content, not chrome; not subject to accent discipline).
- Modals functionally identical; classes tightened (`rounded-xl`→`rounded-md`, focus ring `primary/15`).
- `FileText` import kept (was unused before — still unused now; left to avoid unrelated churn). Actually verify in Step 2 lint — if `FileText` is flagged unused, remove it.

- [ ] **Step 2: Lint + build**

```bash
npx eslint resources/js/pages/tags/index.vue; echo "exit: $?"
npm run build 2>&1 | tail -2
```
Expected: eslint exit 0. If eslint flags `FileText` as unused, remove it from the import and re-run. Build must succeed.

- [ ] **Step 3: Stage (no commit)**

```bash
git add resources/js/pages/tags/index.vue
```
Pause for review.

---

## Task 3: Verification gate

- [ ] **Step 1: Build**

```bash
npm run build 2>&1 | tail -2
```
Must succeed.

- [ ] **Step 2: Lint both files**

```bash
npx eslint resources/js/pages/finance/index.vue resources/js/pages/tags/index.vue 2>&1 | tail -5; echo "exit: $?"
```
Exit 0.

- [ ] **Step 3: Manual visual check**

`npm run dev` → `/finance` and `/tags`.
- Finance: toolbar; compact 3-cell summary strip; transactions as dense hairline rows (income green arrow, expense red arrow, mono amounts); edit reveals on hover; expense type in the modal is red (not gold). Add/edit modal works.
- Tags: toolbar; compact cell grid; edit/delete reveal on hover AND keyboard focus; delete-hover is red (destructive). Create/edit modal works.
- No decorative icon-square headers on either page.

- [ ] **Step 4: Report** Plan 3 complete. Do NOT commit. Note remaining Cockpit work: detail/form pages (Note show, create/edit, Settings, Auth, tools) and the command palette.

---

## Self-Review Notes

- **Spec coverage:** Section 2.1 (kill decorative header → toolbar) — both pages use `PageToolbar`. Section 2.2 (Finance → dense table rows; Tags → compact cells) — Task 1 dense `.tv-row` rows; Task 2 compact `p-3` cells with hover/focus-within actions. Section 2.3 (density + mono) — `py-2.5` rows, mono amounts/dates/counts. Section 3 Finance row (slim bento header strip + dense transaction table) and Tags row (compact cell grid). Covered.
- **Accent fixes:** Finance expense `text-gold` → `text-destructive` (row icon, summary, modal type-button); error reds → `destructive`. Tags delete-hover red → `destructive`; error reds → `destructive`. (These were lingering bugs from the Twitch pink→gold / raw-red palette.)
- **A11y:** Tags hover-actions also reveal on `:focus-within`. Finance rows reveal edit on `:focus-within` (via `.tv-row-actions` from Plan 2). Reduced-motion shows finance row actions always (Plan 2 motion.css).
- **Deferred (later plans):** detail/form pages (Note show reading-quiet, create/edit borderless, Settings, Auth, tools) and the command palette (Phase 4 + 5).
- **Placeholder scan:** none — full code for both files.
- **Consistency:** `PageToolbar` slots match Plan 2's definition. `.tv-row`/`.tv-row-actions` match Plan 2's motion.css. All tokens resolve (Plans 1-3). `finance.store/update/index`, `tagsRoute.store/update/destroy/index` all already used in the current files.
- **No auto-commit.**
