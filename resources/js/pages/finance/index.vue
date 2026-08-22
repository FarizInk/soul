<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus, ArrowUpRight, ArrowDownRight, Pencil, Wallet } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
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
</script>

<template>
    <Head title="Finance" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex flex-wrap items-center gap-2 rounded-lg p-2.5 border border-border">
            <div class="flex items-center gap-2 pr-1">
                <h1 class="text-ink text-base font-display font-medium">Finance</h1>
                <span class="text-ink-muted font-mono text-xs tabular-nums">
                    {{ pagination?.total ?? 0 }}
                </span>
            </div>
            <Button size="sm" as-child class="ml-auto">
                <Link :href="finance.create().url">
                    <Plus :size="15" />
                    Add Transaction
                </Link>
            </Button>
        </div>

        <!-- Summary strip (compact, 3 cells) -->
        <div v-if="summary" class="mb-4 grid grid-cols-3 gap-2">
            <div class="bg-card rounded-lg p-3 border border-border">
                <p class="text-muted-foreground/70 text-[10px] italic">Income</p>
                <p class="text-success font-mono text-base font-medium tracking-tight tabular-nums sm:text-lg">
                    {{ formatAmount(summary.total_income) }}
                </p>
            </div>
            <div class="bg-card rounded-lg p-3 border border-border">
                <p class="text-muted-foreground/70 text-[10px] italic">Expense</p>
                <p class="text-destructive font-mono text-base font-medium tracking-tight tabular-nums sm:text-lg">
                    {{ formatAmount(summary.total_expense) }}
                </p>
            </div>
            <div class="bg-card rounded-lg p-3 border border-border">
                <p class="text-muted-foreground/70 text-[10px] italic">Balance</p>
                <p
                    class="font-mono text-base font-medium tracking-tight tabular-nums sm:text-lg"
                    :class="summary.balance >= 0 ? 'text-success' : 'text-destructive'"
                >
                    {{ formatAmount(summary.balance) }}
                </p>
            </div>
        </div>

        <!-- Transactions (dense rows) -->
        <div v-if="transactions && transactions.length > 0" class="divide-border divide-y border border-border">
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
                    class="font-mono text-sm font-medium tabular-nums"
                    :class="transaction.type === 'income' ? 'text-success' : 'text-destructive'"
                >
                    {{ transaction.type === 'income' ? '+' : '-' }}{{ formatAmount(transaction.amount) }}
                </span>

                <div class="tv-row-actions relative z-10 flex shrink-0 items-center">
                    <Link
                        :href="finance.edit(transaction.id).url"
                        class="text-muted-foreground hover:text-foreground hover:bg-popover rounded-md p-1.5 transition-colors"
                        title="Edit transaction"
                    >
                        <Pencil :size="13" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="bg-card mt-2 flex flex-col items-center justify-center rounded-lg p-12 border border-border"
        >
            <div class="border-border bg-popover mb-4 flex h-14 w-14 items-center justify-center rounded-lg border">
                <Wallet :size="26" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-display font-medium">No transactions yet</h3>
            <p class="text-muted-foreground/70 mb-5 text-sm">Start tracking your finances</p>
            <Button size="sm" as-child>
                <Link :href="finance.create().url">
                    <Plus :size="15" />
                    Add Transaction
                </Link>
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
                    : ' bg-card text-muted-foreground hover:bg-muted '"
            >
                {{ page }}
            </Link>
        </div>

    </FluidAppLayout>
</template>
