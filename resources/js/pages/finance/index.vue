<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Wallet,
    Plus,
    DollarSign,
    ArrowUpRight,
    ArrowDownRight,
    Tag as TagIcon,
    Calendar,
    Pencil,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import finance from '@/routes/finance';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Finance', href: finance.index().url },
];

const { transactions, pagination, summary, filters } = defineProps<{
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
</script>

<template>
    <Head title="Finance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between py-8">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 opacity-50" />
                            <div class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                                <Wallet :size="28" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl">Finance</h1>
                            <p class="text-themed-secondary">Track your income and expenses</p>
                        </div>
                    </div>
                    <Link :href="finance.create().url">
                        <Button class="text-white border-0 bg-gradient-to-br from-purple-500 to-purple-600 hover:shadow-xl hover:shadow-purple-500/30">
                            <Plus class="mr-2 size-4" />
                            Add Transaction
                        </Button>
                    </Link>
                </header>

                <!-- Summary Cards -->
                <div v-if="summary" class="animate-fade-in mb-8 grid gap-4 sm:grid-cols-3" style="--delay: 0.05s">
                    <!-- Income -->
                    <div class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10">
                                <ArrowUpRight :size="20" class="text-emerald-500" />
                            </div>
                            <span class="text-themed-secondary text-sm font-medium">Total Income</span>
                        </div>
                        <p class="text-themed-primary text-2xl font-bold">{{ formatAmount(summary.total_income) }}</p>
                    </div>

                    <!-- Expense -->
                    <div class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-500/10">
                                <ArrowDownRight :size="20" class="text-red-500" />
                            </div>
                            <span class="text-themed-secondary text-sm font-medium">Total Expense</span>
                        </div>
                        <p class="text-themed-primary text-2xl font-bold">{{ formatAmount(summary.total_expense) }}</p>
                    </div>

                    <!-- Balance -->
                    <div class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-purple-500/10">
                                <DollarSign :size="20" class="text-purple-500" />
                            </div>
                            <span class="text-themed-secondary text-sm font-medium">Balance</span>
                        </div>
                        <p class="text-2xl font-bold" :class="summary.balance >= 0 ? 'text-purple-500' : 'text-red-500'">
                            {{ formatAmount(summary.balance) }}
                        </p>
                    </div>
                </div>

                <!-- Transactions List -->
                <div v-if="transactions && transactions.length > 0" class="animate-fade-in space-y-3" style="--delay: 0.1s">
                    <div
                        v-for="transaction in transactions"
                        :key="transaction.id"
                        class="card-themed group flex items-center justify-between rounded-2xl p-5 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5 hover:bg-themed-hover"
                    >
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-xl"
                                :class="transaction.type === 'income' ? 'bg-emerald-500/10' : 'bg-red-500/10'"
                            >
                                <ArrowUpRight v-if="transaction.type === 'income'" :size="22" class="text-emerald-500" />
                                <ArrowDownRight v-else :size="22" class="text-red-500" />
                            </div>
                            <div>
                                <p class="text-themed-primary font-semibold">
                                    {{ transaction.description || 'No description' }}
                                </p>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="text-themed-tertiary flex items-center gap-1 text-xs">
                                        <Calendar :size="12" />
                                        {{ formatDate(transaction.transaction_date) }}
                                    </span>
                                    <span
                                        v-for="tag in transaction.tags"
                                        :key="tag.id"
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                                        :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                                    >
                                        <TagIcon :size="10" />
                                        {{ tag.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-4">
                            <span
                                class="text-lg font-bold"
                                :class="transaction.type === 'income' ? 'text-emerald-500' : 'text-red-500'"
                            >
                                {{ transaction.type === 'income' ? '+' : '-' }}{{ formatAmount(transaction.amount) }}
                            </span>
                            <div class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                                <Link :href="finance.edit(transaction.id).url">
                                    <button class="hover:bg-themed-hover flex h-8 w-8 items-center justify-center rounded-lg transition-colors">
                                        <Pencil :size="14" class="text-themed-secondary" />
                                    </button>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="card-themed animate-fade-in flex flex-col items-center justify-center rounded-2xl p-12 backdrop-blur-xl" style="--delay: 0.1s">
                    <div class="bg-themed-input border-themed mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border">
                        <Wallet :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-themed-primary mb-2 text-xl font-bold">No transactions yet</h3>
                    <p class="text-themed-tertiary mb-6">Start tracking your finances</p>
                    <Link :href="finance.create().url">
                        <Button class="text-white border-0 bg-gradient-to-br from-purple-500 to-purple-600 hover:shadow-xl hover:shadow-purple-500/30">
                            <Plus class="mr-2 size-4" />
                            Add Transaction
                        </Button>
                    </Link>
                </div>

                <!-- Pagination -->
                <div v-if="pagination && pagination.totalPages > 1" class="animate-fade-in mt-8 flex items-center justify-center gap-2" style="--delay: 0.2s">
                    <Link
                        v-for="page in pagination.totalPages"
                        :key="page"
                        :href="finance.index({ query: { page } }).url"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-medium transition-all duration-200"
                        :class="pagination.page === page
                            ? 'text-white bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/20'
                            : 'card-themed border-themed border text-themed-secondary hover:bg-themed-hover'"
                    >
                        {{ page }}
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
