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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex flex-wrap items-center gap-2 rounded-lg p-2.5 border border-border">
            <div class="flex items-center gap-2 pr-1">
                <h1 class="text-ink text-base font-bold">Finance</h1>
                <span class="text-ink-muted font-mono text-xs tabular-nums">
                    {{ pagination?.total ?? 0 }}
                </span>
            </div>
            <Button size="sm" @click="openCreateModal" class="ml-auto">
                <Plus :size="15" />
                Add Transaction
            </Button>
        </div>

        <!-- Summary strip (compact, 3 cells) -->
        <div v-if="summary" class="mb-4 grid grid-cols-3 gap-2">
            <div class="bg-card rounded-lg p-3 border border-border">
                <p class="text-muted-foreground/70 text-[10px] tracking-wider uppercase">Income</p>
                <p class="text-success font-mono text-base font-bold tracking-tight tabular-nums sm:text-lg">
                    {{ formatAmount(summary.total_income) }}
                </p>
            </div>
            <div class="bg-card rounded-lg p-3 border border-border">
                <p class="text-muted-foreground/70 text-[10px] tracking-wider uppercase">Expense</p>
                <p class="text-destructive font-mono text-base font-bold tracking-tight tabular-nums sm:text-lg">
                    {{ formatAmount(summary.total_expense) }}
                </p>
            </div>
            <div class="bg-card rounded-lg p-3 border border-border">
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
            class="bg-card mt-2 flex flex-col items-center justify-center rounded-lg p-12 border border-border"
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
                    : ' bg-card text-muted-foreground hover:bg-muted '"
            >
                {{ page }}
            </Link>
        </div>

        <!-- Create Transaction Modal -->
        <Dialog :open="isCreateModalOpen" @update:open="isCreateModalOpen = $event">
            <DialogContent class="bg-card max-w-md rounded-lg border border-border">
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
            <DialogContent class="bg-card max-w-md rounded-lg border border-border">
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
    </FluidAppLayout>
</template>
