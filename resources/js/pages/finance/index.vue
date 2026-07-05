<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Wallet,
    Plus,
    DollarSign,
    ArrowUpRight,
    ArrowDownRight,
    Tag as TagIcon,
    Calendar,
    Pencil,
    Save,
    X,
    Loader2,
} from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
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
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between flex-wrap gap-4 py-6">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
                            <Wallet :size="22" class="text-primary-foreground" />
                        </div>
                        <div>
                            <h1 class="text-foreground text-2xl font-black tracking-tight sm:text-3xl">Finance</h1>
                            <p class="text-muted-foreground">Track your income and expenses</p>
                        </div>
                    </div>
                    <Button @click="openCreateModal">
                        <Plus class="mr-2 size-4" />
                        Add Transaction
                    </Button>
                </header>

                <!-- Summary Cards -->
                <div v-if="summary" class="animate-fade-in mb-8 grid gap-4 sm:grid-cols-3" style="--delay: 0.05s">
                    <!-- Income -->
                    <div class="bg-card border border-border rounded-lg tv-card p-6">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10">
                                <ArrowUpRight :size="20" class="text-primary" />
                            </div>
                            <span class="text-muted-foreground text-sm font-medium">Total Income</span>
                        </div>
                        <p class="text-success font-mono tabular-nums text-2xl font-bold">{{ formatAmount(summary.total_income) }}</p>
                    </div>

                    <!-- Expense -->
                    <div class="bg-card border border-border rounded-lg tv-card p-6">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-500/10">
                                <ArrowDownRight :size="20" class="text-gold" />
                            </div>
                            <span class="text-muted-foreground text-sm font-medium">Total Expense</span>
                        </div>
                        <p class="text-destructive font-mono tabular-nums text-2xl font-bold">{{ formatAmount(summary.total_expense) }}</p>
                    </div>

                    <!-- Balance -->
                    <div class="bg-card border border-border rounded-lg tv-card p-6">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10">
                                <DollarSign :size="20" class="text-primary" />
                            </div>
                            <span class="text-muted-foreground text-sm font-medium">Balance</span>
                        </div>
                        <p class="font-mono tabular-nums text-2xl font-bold" :class="summary.balance >= 0 ? 'text-success' : 'text-destructive'">
                            {{ formatAmount(summary.balance) }}
                        </p>
                    </div>
                </div>

                <!-- Transactions List -->
                <div v-if="transactions && transactions.length > 0" class="animate-fade-in space-y-3" style="--delay: 0.1s">
                    <div
                        v-for="transaction in transactions"
                        :key="transaction.id"
                        class="bg-card border border-border rounded-lg tv-card group flex items-center justify-between flex-wrap gap-4 p-5 transition-all duration-300 hover:bg-muted"
                    >
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-12 w-12 items-center justify-center rounded-xl"
                                :class="transaction.type === 'income' ? 'bg-primary/10' : 'bg-red-500/10'"
                            >
                                <ArrowUpRight v-if="transaction.type === 'income'" :size="22" class="text-primary" />
                                <ArrowDownRight v-else :size="22" class="text-gold" />
                            </div>
                            <div>
                                <p class="text-foreground font-semibold">
                                    {{ transaction.description || 'No description' }}
                                </p>
                                <div class="flex items-center gap-3 mt-1">
                                    <span class="text-muted-foreground/70 flex items-center gap-1 text-xs">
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
                                class="font-mono tabular-nums text-lg font-bold"
                                :class="transaction.type === 'income' ? 'text-success' : 'text-destructive'"
                            >
                                {{ transaction.type === 'income' ? '+' : '-' }}{{ formatAmount(transaction.amount) }}
                            </span>
                            <div class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100">
                                <button
                                    @click="openEditModal(transaction)"
                                    class="hover:bg-muted flex h-8 w-8 items-center justify-center rounded-lg transition-colors"
                                >
                                    <Pencil :size="14" class="text-muted-foreground" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-card border border-border rounded-lg animate-fade-in flex flex-col items-center justify-center p-12" style="--delay: 0.1s">
                    <div class="bg-popover border-border mb-4 flex h-16 w-16 items-center justify-center rounded-xl border">
                        <Wallet :size="32" class="text-muted-foreground/70" />
                    </div>
                    <h3 class="text-foreground mb-2 text-xl font-bold">No transactions yet</h3>
                    <p class="text-muted-foreground/70 mb-6">Start tracking your finances</p>
                    <Button @click="openCreateModal">
                        <Plus class="mr-2 size-4" />
                        Add Transaction
                    </Button>
                </div>

                <!-- Pagination -->
                <div v-if="pagination && pagination.totalPages > 1" class="animate-fade-in mt-8 flex items-center justify-center gap-2" style="--delay: 0.2s">
                    <Link
                        v-for="page in pagination.totalPages"
                        :key="page"
                        :href="finance.index({ query: { page } }).url"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-medium transition-all duration-200"
                        :class="pagination.page === page
                            ? 'text-white bg-primary'
                            : 'bg-card border border-border rounded-lg border-border border text-muted-foreground hover:bg-muted'"
                    >
                        {{ page }}
                    </Link>
                </div>

                <!-- Create Transaction Modal -->
                <Dialog :open="isCreateModalOpen" @update:open="isCreateModalOpen = $event">
                    <DialogContent class="bg-card border border-border rounded-lg border-border max-w-md">
                        <DialogHeader>
                            <DialogTitle class="text-foreground">Add Transaction</DialogTitle>
                            <DialogDescription class="text-muted-foreground">Record a new income or expense</DialogDescription>
                        </DialogHeader>

                        <div class="space-y-5 py-2">
                            <!-- Type -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Type *</label>
                                <div class="flex gap-3">
                                    <button
                                        type="button"
                                        @click="createForm.type = 'income'"
                                        class="flex flex-1 items-center justify-center gap-2 rounded-xl border px-4 py-2.5 transition-all duration-200"
                                        :class="createForm.type === 'income'
                                            ? 'border-primary/30 bg-primary/10 text-primary'
                                            : 'bg-popover border-border text-muted-foreground hover:bg-muted'"
                                    >
                                        <ArrowUpRight :size="16" />
                                        <span class="text-sm font-medium">Income</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="createForm.type = 'expense'"
                                        class="flex flex-1 items-center justify-center gap-2 rounded-xl border px-4 py-2.5 transition-all duration-200"
                                        :class="createForm.type === 'expense'
                                            ? 'border-red-500/30 bg-red-500/10 text-gold'
                                            : 'bg-popover border-border text-muted-foreground hover:bg-muted'"
                                    >
                                        <ArrowDownRight :size="16" />
                                        <span class="text-sm font-medium">Expense</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Amount -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Amount (IDR) *</label>
                                <input
                                    v-model="createForm.amount"
                                    type="number"
                                    min="1"
                                    placeholder="e.g. 50000"
                                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                    :class="{ 'border-red-500/50': createForm.errors.amount }"
                                />
                                <p v-if="createForm.errors.amount" class="text-xs text-red-400">{{ createForm.errors.amount }}</p>
                            </div>

                            <!-- Description -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Description</label>
                                <input
                                    v-model="createForm.description"
                                    type="text"
                                    placeholder="e.g. Makan siang"
                                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                    :class="{ 'border-red-500/50': createForm.errors.description }"
                                />
                                <p v-if="createForm.errors.description" class="text-xs text-red-400">{{ createForm.errors.description }}</p>
                            </div>

                            <!-- Date -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Date</label>
                                <input
                                    v-model="createForm.transaction_date"
                                    type="datetime-local"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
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
                    <DialogContent class="bg-card border border-border rounded-lg border-border max-w-md">
                        <DialogHeader>
                            <DialogTitle class="text-foreground">Edit Transaction</DialogTitle>
                            <DialogDescription class="text-muted-foreground">Update transaction details</DialogDescription>
                        </DialogHeader>

                        <div class="space-y-5 py-2">
                            <!-- Type -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Type *</label>
                                <div class="flex gap-3">
                                    <button
                                        type="button"
                                        @click="editForm.type = 'income'"
                                        class="flex flex-1 items-center justify-center gap-2 rounded-xl border px-4 py-2.5 transition-all duration-200"
                                        :class="editForm.type === 'income'
                                            ? 'border-primary/30 bg-primary/10 text-primary'
                                            : 'bg-popover border-border text-muted-foreground hover:bg-muted'"
                                    >
                                        <ArrowUpRight :size="16" />
                                        <span class="text-sm font-medium">Income</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="editForm.type = 'expense'"
                                        class="flex flex-1 items-center justify-center gap-2 rounded-xl border px-4 py-2.5 transition-all duration-200"
                                        :class="editForm.type === 'expense'
                                            ? 'border-red-500/30 bg-red-500/10 text-gold'
                                            : 'bg-popover border-border text-muted-foreground hover:bg-muted'"
                                    >
                                        <ArrowDownRight :size="16" />
                                        <span class="text-sm font-medium">Expense</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Amount -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Amount (IDR) *</label>
                                <input
                                    v-model="editForm.amount"
                                    type="number"
                                    min="1"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                    :class="{ 'border-red-500/50': editForm.errors.amount }"
                                />
                                <p v-if="editForm.errors.amount" class="text-xs text-red-400">{{ editForm.errors.amount }}</p>
                            </div>

                            <!-- Description -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Description</label>
                                <input
                                    v-model="editForm.description"
                                    type="text"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                    :class="{ 'border-red-500/50': editForm.errors.description }"
                                />
                                <p v-if="editForm.errors.description" class="text-xs text-red-400">{{ editForm.errors.description }}</p>
                            </div>

                            <!-- Date -->
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Date</label>
                                <input
                                    v-model="editForm.transaction_date"
                                    type="datetime-local"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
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
