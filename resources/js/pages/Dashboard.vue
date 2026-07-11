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
    BookOpen,
    Upload,
} from 'lucide-vue-next';
import { computed, ref, onMounted } from 'vue';
import BentoCell from '@/components/BentoCell.vue';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import { dashboard } from '@/routes';
import financeRoute from '@/routes/finance';
import notesRoute from '@/routes/notes';
import tagsRoute from '@/routes/tags';
import tempUploadRoute from '@/routes/temp-upload';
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

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Quick Actions Rail -->
        <div class="mb-6">
            <p class="text-ink-subdued mb-2 text-xs font-bold tracking-wider uppercase">Quick Actions</p>
            <div class="flex flex-wrap gap-2">
                <Link
                    :href="notesRoute.create().url"
                    class="bg-gradient-to-r from-primary to-primary-hover hover:shadow-[0_0_20px_rgba(145,70,255,0.4)] flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-on-primary transition-all"
                >
                    <Plus :size="15" />
                    New Note
                </Link>
                <Link
                    :href="financeRoute.create().url"
                    class="bg-gradient-to-r from-success/80 to-success hover:shadow-[0_0_20px_rgba(0,177,115,0.3)] flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-white transition-all"
                >
                    <Wallet :size="15" />
                    Add Transaction
                </Link>
                <Link
                    :href="tagsRoute.create().url"
                    class="bg-surface-2 hover:bg-surface-3 border border-border flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-ink transition-all"
                >
                    <BookOpen :size="15" />
                    New Tag
                </Link>
                <Link
                    :href="tempUploadRoute.index().url"
                    class="bg-surface-2 hover:bg-surface-3 border border-border flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-ink transition-all"
                >
                    <Upload :size="15" />
                    Quick Upload
                </Link>
            </div>
        </div>

        <!-- Bento grid. No decorative page header — the grid IS the page.
             Responsive: 1 col (mobile) → 2 col (md) → 4 col (lg). -->
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4">

            <!-- HERO: Balance + This Month (col-span-2) -->
            <BentoCell v-if="finance" class="md:col-span-2 lg:col-span-2 p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <Wallet :size="14" class="text-primary" />
                        <span class="text-ink-muted text-xs font-medium tracking-wider uppercase">Balance</span>
                    </div>
                    <button
                        @click="toggleAmounts"
                        :title="showAmounts ? 'Hide amounts' : 'Show amounts'"
                        class="bg-surface-2 hover:bg-surface-3 border border-border flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs transition-all hover:shadow-sm"
                    >
                        <Eye v-if="showAmounts" :size="13" class="text-ink-muted" />
                        <EyeOff v-else :size="13" class="text-ink-muted" />
                        <span class="text-ink-muted hidden sm:inline">{{ showAmounts ? 'Hide' : 'Show' }}</span>
                    </button>
                </div>

                <p
                    class="mt-2 font-mono text-3xl font-bold tracking-tight tabular-nums"
                    :class="finance.balance >= 0 ? 'text-success' : 'text-danger'"
                >
                    {{ displayAmount(finance.balance) }}
                </p>

                <!-- This Month (compact, inside hero) -->
                <div v-if="thisMonth" class="border-border mt-4 border-t pt-4">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="text-ink text-xs font-semibold tracking-wider uppercase">This Month</span>
                        <span class="text-ink-muted font-mono text-xs tabular-nums">
                            {{ thisMonth.transactions }} transactions
                        </span>
                    </div>

                    <div class="space-y-3">
                        <!-- Income -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <span class="text-ink-muted text-sm">Income</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-success font-mono text-sm font-semibold tabular-nums">{{ displayAmount(thisMonth.income) }}</span>
                                    <span
                                        v-if="thisMonth.income_change !== null"
                                        class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-mono text-xs font-medium tabular-nums"
                                        :class="thisMonth.income_change >= 0 ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger'"
                                    >
                                        <TrendingUp v-if="thisMonth.income_change >= 0" :size="10" />
                                        <TrendingDown v-else :size="10" />
                                        {{ formatChange(thisMonth.income_change) }}
                                    </span>
                                </div>
                            </div>
                            <div class="bg-surface-2 h-1.5 overflow-hidden rounded-full">
                                <div
                                    class="bg-success h-full rounded-full transition-all duration-700"
                                    :style="{ width: Math.min((thisMonth.income / Math.max(thisMonth.income + thisMonth.expense, 1)) * 100, 100) + '%' }"
                                />
                            </div>
                        </div>

                        <!-- Expense -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3">
                                <span class="text-ink-muted text-sm">Expense</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-danger font-mono text-sm font-semibold tabular-nums">{{ displayAmount(thisMonth.expense) }}</span>
                                    <span
                                        v-if="thisMonth.expense_change !== null"
                                        class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 font-mono text-xs font-medium tabular-nums"
                                        :class="thisMonth.expense_change <= 0 ? 'bg-success/10 text-success' : 'bg-danger/10 text-danger'"
                                    >
                                        <TrendingDown v-if="thisMonth.expense_change <= 0" :size="10" />
                                        <TrendingUp v-else :size="10" />
                                        {{ formatChange(thisMonth.expense_change) }}
                                    </span>
                                </div>
                            </div>
                            <div class="bg-surface-2 h-1.5 overflow-hidden rounded-full">
                                <div
                                    class="bg-danger h-full rounded-full transition-all duration-700"
                                    :style="{ width: Math.min((thisMonth.expense / Math.max(thisMonth.income + thisMonth.expense, 1)) * 100, 100) + '%' }"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="border-border mt-3 border-t pt-2">
                        <div class="flex items-center justify-between">
                            <span class="text-ink-muted text-xs">Net</span>
                            <span
                                class="font-mono text-sm font-bold tabular-nums"
                                :class="(thisMonth.income - thisMonth.expense) >= 0 ? 'text-success' : 'text-danger'"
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
                    <span class="text-ink text-xs font-semibold tracking-wider uppercase">Notes Activity</span>
                    <span class="text-ink-muted text-xs">Last 7 days</span>
                </div>

                <div class="flex h-32 items-end justify-between gap-1.5">
                    <div
                        v-for="(count, index) in (notesData?.chart ?? [0,0,0,0,0,0,0])"
                        :key="index"
                        class="group flex flex-1 flex-col items-center gap-1"
                    >
                        <div class="bg-surface-2 relative w-full overflow-hidden rounded-t-sm" style="height: 100px">
                            <div
                                class="bg-gradient-to-t from-primary-pressed to-primary absolute bottom-0 w-full rounded-t-sm transition-all duration-500 group-hover:from-primary-hover group-hover:to-primary"
                                :style="{ height: (count / chartMax) * 100 + '%' }"
                            />
                        </div>
                        <span class="text-ink-muted text-[10px]">{{ chartLabels[index] }}</span>
                    </div>
                </div>
            </BentoCell>

            <!-- NOTES BREAKDOWN (col-span-2): stat chips + New Note -->
            <BentoCell class="md:col-span-2 lg:col-span-2 p-5">
                <div class="mb-3 flex items-center justify-between">
                    <span class="text-ink text-xs font-semibold tracking-wider uppercase">Notes</span>
                    <Link
                        :href="notesRoute.index().url"
                        class="text-primary hover:text-primary-hover flex items-center gap-1 text-xs font-medium transition-colors"
                    >
                        View all
                        <ArrowUpRight :size="12" />
                    </Link>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-surface-2 rounded-md p-2.5">
                        <p class="text-ink-muted text-[10px] tracking-wider uppercase">Total</p>
                        <p class="text-ink font-mono text-xl font-bold tabular-nums">{{ notesData?.total ?? 0 }}</p>
                    </div>
                    <div class="bg-surface-2 rounded-md p-2.5">
                        <div class="text-ink-muted mb-0.5 flex items-center gap-1 text-[10px] tracking-wider uppercase">
                            <Star :size="9" class="text-channel-points" />
                            Favorites
                        </div>
                        <p class="text-channel-points font-mono text-xl font-bold tabular-nums">{{ notesData?.favorite ?? 0 }}</p>
                    </div>
                    <div class="bg-surface-2 rounded-md p-2.5">
                        <div class="text-ink-muted mb-0.5 flex items-center gap-1 text-[10px] tracking-wider uppercase">
                            <Globe :size="9" class="text-primary" />
                            Public
                        </div>
                        <p class="text-ink font-mono text-xl font-bold tabular-nums">{{ notesData?.public ?? 0 }}</p>
                    </div>
                    <div class="bg-surface-2 rounded-md p-2.5">
                        <div class="text-ink-muted mb-0.5 flex items-center gap-1 text-[10px] tracking-wider uppercase">
                            <Trash2 :size="9" class="text-ink-subdued" />
                            Trashed
                        </div>
                        <p class="text-ink font-mono text-xl font-bold tabular-nums">{{ notesData?.deleted ?? 0 }}</p>
                    </div>
                </div>

                <Link
                    :href="notesRoute.create().url"
                    class="bg-gradient-to-r from-primary to-primary-hover hover:shadow-[0_0_20px_rgba(145,70,255,0.3)] mt-3 flex w-full items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-semibold text-on-primary transition-all"
                >
                    <Plus :size="15" />
                    New Note
                </Link>
            </BentoCell>

            <!-- STORAGE (col-span-1) -->
            <BentoCell v-if="storage" class="p-5">
                <div class="mb-3 flex items-center gap-2">
                    <HardDrive :size="14" class="text-primary" />
                    <span class="text-ink text-xs font-semibold tracking-wider uppercase">Storage</span>
                </div>
                <div class="space-y-2">
                    <div class="flex items-baseline justify-between">
                        <span class="text-ink-muted text-xs">Files</span>
                        <span class="text-ink font-mono text-lg font-bold tabular-nums">{{ storage.files }}</span>
                    </div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-ink-muted text-xs">Used</span>
                        <span class="text-ink font-mono text-lg font-bold tabular-nums">{{ formatBytes(storage.bytes) }}</span>
                    </div>
                </div>
            </BentoCell>

            <!-- API KEYS (col-span-1) -->
            <BentoCell v-if="apiKeys" class="p-5">
                <div class="mb-3 flex items-center gap-2">
                    <Key :size="14" class="text-primary" />
                    <span class="text-ink text-xs font-semibold tracking-wider uppercase">API Keys</span>
                </div>
                <div class="space-y-2">
                    <div class="flex items-baseline justify-between">
                        <span class="text-ink-muted text-xs">Active</span>
                        <span class="text-success font-mono text-lg font-bold tabular-nums">{{ apiKeys.active }}</span>
                    </div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-ink-muted text-xs">Revoked</span>
                        <span class="text-danger font-mono text-lg font-bold tabular-nums">{{ apiKeys.revoked }}</span>
                    </div>
                </div>
            </BentoCell>

            <!-- QUICK LINKS (admin, full-width row; interactive → tv-card) -->
            <div v-if="externalLinks.length > 0" class="md:col-span-2 lg:col-span-4">
                <div class="mb-2 flex items-center gap-2">
                    <Settings :size="14" class="text-primary" />
                    <span class="text-ink text-xs font-semibold tracking-wider uppercase">Quick Links</span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <a
                        v-for="link in externalLinks"
                        :key="link.title"
                        :href="link.href"
                        target="_blank"
                        class="tv-card border-border bg-surface-1 hover:bg-surface-2 group flex items-center gap-3 rounded-lg border p-3 transition-all"
                    >
                        <div class="bg-primary/10 group-hover:bg-primary/20 flex h-9 w-9 shrink-0 items-center justify-center rounded-md transition-colors">
                            <component :is="link.icon" :size="16" class="text-primary" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-ink truncate text-sm font-semibold">{{ link.title }}</p>
                            <p class="text-ink-muted truncate text-xs">{{ link.description }}</p>
                        </div>
                        <ArrowUpRight :size="14" class="text-ink-muted group-hover:text-primary shrink-0 transition-colors" />
                    </a>
                </div>
            </div>

        </div>
    </FluidAppLayout>
</template>
