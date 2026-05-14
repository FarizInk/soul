<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, onMounted } from 'vue';
import {
    BookOpen,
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
    ArrowDownRight,
    HardDrive,
    Key,
    Activity,
    Calendar,
    BarChart3,
    Plus,
} from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => (page.props.auth?.user as any)?.is_admin === true);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

// Show/hide amounts toggle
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
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(amount);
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

// External links (admin only)
const externalLinks = computed(() => {
    if (!isAdmin.value) return [];

    return [
        { title: 'Admin Panel', description: 'Filament Dashboard', icon: Settings, color: 'from-amber-400 to-orange-500', href: '/filament' },
        { title: 'Scribe Docs', description: 'API Documentation', icon: FileText, color: 'from-emerald-400 to-green-500', href: '/docs' },
        { title: 'Scalar Docs', description: 'Interactive API Reference', icon: Code2, color: 'from-violet-400 to-purple-500', href: '/scalar' },
    ];
});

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
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Page Header -->
                <header class="animate-fade-in mb-8 flex items-center justify-between py-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 opacity-50" />
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                                <Activity :size="22" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl">Dashboard</h1>
                            <p class="text-themed-secondary text-sm">Overview of your workspace</p>
                        </div>
                    </div>
                </header>

                <!-- Finance Summary -->
                <div v-if="finance" class="animate-fade-in mb-8">
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 to-green-500 shadow-sm">
                                <Wallet :size="16" class="text-white" />
                            </div>
                            <h2 class="text-themed-primary text-base font-bold">Finance Summary</h2>
                        </div>
                        <button
                            @click="toggleAmounts"
                            class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs transition-colors bg-themed-input border-themed border hover:bg-themed-hover"
                            :title="showAmounts ? 'Hide amounts' : 'Show amounts'"
                        >
                            <Eye v-if="showAmounts" :size="14" />
                            <EyeOff v-else :size="14" />
                            <span class="hidden sm:inline">{{ showAmounts ? 'Hide' : 'Show' }}</span>
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <!-- Balance -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-2 flex items-center gap-2">
                                <Wallet :size="14" class="text-emerald-500" />
                                <span class="text-themed-tertiary text-xs font-medium uppercase tracking-wider">Balance</span>
                            </div>
                            <p class="text-themed-primary text-xl font-bold">{{ displayAmount(finance.balance) }}</p>
                        </div>

                        <!-- Total Income -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-2 flex items-center gap-2">
                                <TrendingUp :size="14" class="text-emerald-500" />
                                <span class="text-themed-tertiary text-xs font-medium uppercase tracking-wider">Income</span>
                            </div>
                            <p class="text-emerald-500 text-xl font-bold">{{ displayAmount(finance.total_income) }}</p>
                        </div>

                        <!-- Total Expense -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-2 flex items-center gap-2">
                                <TrendingDown :size="14" class="text-red-500" />
                                <span class="text-themed-tertiary text-xs font-medium uppercase tracking-wider">Expense</span>
                            </div>
                            <p class="text-red-500 text-xl font-bold">{{ displayAmount(finance.total_expense) }}</p>
                        </div>
                    </div>
                </div>

                <!-- This Month Finance + Notes Chart -->
                <div class="animate-fade-in mb-8 grid gap-4 lg:grid-cols-2" style="--delay: 0.05s">
                    <!-- This Month's Finance -->
                    <div v-if="thisMonth" class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                        <div class="mb-5 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-500/10">
                                    <Calendar :size="16" class="text-blue-500" />
                                </div>
                                <h2 class="text-themed-primary text-base font-bold">This Month</h2>
                            </div>
                            <span class="text-themed-tertiary text-xs">
                                {{ thisMonth.transactions }} transaction{{ thisMonth.transactions !== 1 ? 's' : '' }}
                            </span>
                        </div>

                        <div class="space-y-4">
                            <!-- Monthly Income -->
                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <span class="text-themed-secondary text-sm">Income</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-emerald-500 text-sm font-semibold">{{ displayAmount(thisMonth.income) }}</span>
                                        <span
                                            v-if="thisMonth.income_change !== null"
                                            class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="thisMonth.income_change >= 0 ? 'bg-emerald-500/10 text-emerald-500' : 'bg-red-500/10 text-red-500'"
                                        >
                                            <TrendingUp v-if="thisMonth.income_change >= 0" :size="10" />
                                            <TrendingDown v-else :size="10" />
                                            {{ formatChange(thisMonth.income_change) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-themed-input">
                                    <div
                                        class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-emerald-500 transition-all duration-700"
                                        :style="{ width: Math.min((thisMonth.income / Math.max(thisMonth.income + thisMonth.expense, 1)) * 100, 100) + '%' }"
                                    />
                                </div>
                            </div>

                            <!-- Monthly Expense -->
                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <span class="text-themed-secondary text-sm">Expense</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-red-500 text-sm font-semibold">{{ displayAmount(thisMonth.expense) }}</span>
                                        <span
                                            v-if="thisMonth.expense_change !== null"
                                            class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-xs font-medium"
                                            :class="thisMonth.expense_change <= 0 ? 'bg-emerald-500/10 text-emerald-500' : 'bg-red-500/10 text-red-500'"
                                        >
                                            <TrendingDown v-if="thisMonth.expense_change <= 0" :size="10" />
                                            <TrendingUp v-else :size="10" />
                                            {{ formatChange(thisMonth.expense_change) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-themed-input">
                                    <div
                                        class="h-full rounded-full bg-gradient-to-r from-red-400 to-red-500 transition-all duration-700"
                                        :style="{ width: Math.min((thisMonth.expense / Math.max(thisMonth.income + thisMonth.expense, 1)) * 100, 100) + '%' }"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 border-t border-themed pt-4">
                            <div class="flex items-center justify-between">
                                <span class="text-themed-tertiary text-xs">Net this month</span>
                                <span
                                    class="text-sm font-bold"
                                    :class="(thisMonth.income - thisMonth.expense) >= 0 ? 'text-emerald-500' : 'text-red-500'"
                                >
                                    {{ displayAmount(thisMonth.income - thisMonth.expense) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Notes Activity Chart -->
                    <div class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                        <div class="mb-5 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-500/10">
                                    <BarChart3 :size="16" class="text-purple-500" />
                                </div>
                                <h2 class="text-themed-primary text-base font-bold">Notes Activity</h2>
                            </div>
                            <span class="text-themed-tertiary text-xs">Last 7 days</span>
                        </div>

                        <!-- Bar Chart -->
                        <div class="flex h-36 items-end justify-between gap-2">
                            <div
                                v-for="(count, index) in (notesData?.chart ?? [0,0,0,0,0,0,0])"
                                :key="index"
                                class="flex flex-1 flex-col items-center gap-1"
                            >
                                <div class="relative w-full overflow-hidden rounded-t-md bg-themed-input" style="height: 120px">
                                    <div
                                        class="absolute bottom-0 w-full rounded-t-md bg-gradient-to-t from-purple-500 to-purple-400 transition-all duration-500"
                                        :style="{ height: (count / chartMax) * 100 + '%' }"
                                    />
                                </div>
                                <span class="text-themed-tertiary text-[10px]">{{ chartLabels[index] }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes Stats + Storage & API Keys -->
                <div class="animate-fade-in mb-8 grid gap-4 lg:grid-cols-2" style="--delay: 0.1s">
                    <!-- Notes Breakdown -->
                    <div class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                        <div class="mb-4 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-500/10">
                                    <BookOpen :size="16" class="text-purple-500" />
                                </div>
                                <h2 class="text-themed-primary text-base font-bold">Notes</h2>
                            </div>
                            <Link
                                :href="notesRoute.index().url"
                                class="flex items-center gap-1 text-xs font-medium text-purple-500 transition-colors hover:text-purple-400"
                            >
                                View All
                                <ArrowUpRight :size="12" />
                            </Link>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-themed-input p-3">
                                <p class="text-themed-tertiary text-xs">Total</p>
                                <p class="text-themed-primary text-2xl font-bold">{{ notesData?.total ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-themed-input p-3">
                                <div class="mb-0.5 flex items-center gap-1">
                                    <Star :size="10" class="text-amber-500" />
                                    <p class="text-themed-tertiary text-xs">Favorites</p>
                                </div>
                                <p class="text-themed-primary text-2xl font-bold">{{ notesData?.favorite ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-themed-input p-3">
                                <div class="mb-0.5 flex items-center gap-1">
                                    <Globe :size="10" class="text-blue-500" />
                                    <p class="text-themed-tertiary text-xs">Public</p>
                                </div>
                                <p class="text-themed-primary text-2xl font-bold">{{ notesData?.public ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-themed-input p-3">
                                <div class="mb-0.5 flex items-center gap-1">
                                    <Trash2 :size="10" class="text-red-500" />
                                    <p class="text-themed-tertiary text-xs">Trashed</p>
                                </div>
                                <p class="text-themed-primary text-2xl font-bold">{{ notesData?.deleted ?? 0 }}</p>
                            </div>
                        </div>

                        <Link
                            :href="notesRoute.create().url"
                            class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 px-4 py-2.5 text-sm font-semibold text-white transition-all duration-300 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-purple-500/30"
                        >
                            <Plus :size="16" />
                            New Note
                        </Link>
                    </div>

                    <!-- Storage & API Keys -->
                    <div class="space-y-4">
                        <!-- Storage -->
                        <div v-if="storage" class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-500/10">
                                    <HardDrive :size="16" class="text-cyan-500" />
                                </div>
                                <h2 class="text-themed-primary text-base font-bold">Storage</h2>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-themed-input p-3">
                                    <p class="text-themed-tertiary text-xs">Files</p>
                                    <p class="text-themed-primary text-xl font-bold">{{ storage.files }}</p>
                                </div>
                                <div class="rounded-xl bg-themed-input p-3">
                                    <p class="text-themed-tertiary text-xs">Used</p>
                                    <p class="text-themed-primary text-xl font-bold">{{ formatBytes(storage.bytes) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- API Keys -->
                        <div v-if="apiKeys" class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/10">
                                    <Key :size="16" class="text-amber-500" />
                                </div>
                                <h2 class="text-themed-primary text-base font-bold">API Keys</h2>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-themed-input p-3">
                                    <p class="text-themed-tertiary text-xs">Active</p>
                                    <p class="text-emerald-500 text-xl font-bold">{{ apiKeys.active }}</p>
                                </div>
                                <div class="rounded-xl bg-themed-input p-3">
                                    <p class="text-themed-tertiary text-xs">Revoked</p>
                                    <p class="text-red-500 text-xl font-bold">{{ apiKeys.revoked }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Admin External Links -->
                <div v-if="externalLinks.length > 0" class="animate-fade-in" style="--delay: 0.15s">
                    <div class="mb-4 flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500/10">
                            <Settings :size="16" class="text-amber-500" />
                        </div>
                        <h2 class="text-themed-primary text-base font-bold">Quick Links</h2>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <a
                            v-for="link in externalLinks"
                            :key="link.title"
                            :href="link.href"
                            target="_blank"
                            class="card-themed group flex items-center gap-4 rounded-2xl p-4 backdrop-blur-xl transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lg"
                        >
                            <div
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br shadow-sm"
                                :class="link.color"
                            >
                                <component :is="link.icon" :size="18" class="text-white" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-themed-primary text-sm font-semibold">{{ link.title }}</p>
                                <p class="text-themed-tertiary text-xs">{{ link.description }}</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
