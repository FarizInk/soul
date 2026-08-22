<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Save, X, ArrowUpRight, ArrowDownRight, Tag as TagIcon, Trash2 } from 'lucide-vue-next';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import finance from '@/routes/finance';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    transaction: {
        id: string;
        type: 'income' | 'expense';
        amount: number;
        description: string | null;
        transaction_date: string;
        tags: Array<{
            id: string;
            name: string;
            color: string;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Finance', href: finance.index().url },
    { title: 'Edit Transaction', href: finance.edit(pageProps.transaction.id).url },
];

const form = useForm({
    type: pageProps.transaction.type,
    amount: pageProps.transaction.amount,
    description: pageProps.transaction.description ?? '',
    transaction_date: pageProps.transaction.transaction_date
        ? new Date(pageProps.transaction.transaction_date).toISOString().slice(0, 16)
        : new Date().toISOString().slice(0, 16),
    tag_ids: pageProps.transaction.tags.map((t) => t.id),
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        amount: typeof data.amount === 'string' ? parseInt(data.amount) : data.amount,
    })).put(finance.update(pageProps.transaction.id).url);
};
</script>

<template>
    <Head title="Edit Transaction" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-6 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-base font-display font-medium">Edit Transaction</h1>
                <p class="text-ink-muted text-xs">Update transaction details</p>
            </div>
        </div>

        <!-- Borderless form -->
        <form @submit.prevent="submit" class="mx-auto max-w-lg space-y-5">
            <!-- Type Toggle -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Type <span class="text-destructive">*</span>
                </label>
                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="form.type = 'income'"
                        class="border-border flex flex-1 items-center justify-center gap-2 rounded-lg border px-4 py-2.5 transition-all"
                        :class="form.type === 'income'
                            ? 'bg-success/10 text-success border-success/30'
                            : 'bg-popover text-muted-foreground hover:bg-muted'"
                    >
                        <ArrowUpRight :size="16" />
                        <span class="text-sm font-medium">Income</span>
                    </button>
                    <button
                        type="button"
                        @click="form.type = 'expense'"
                        class="border-border flex flex-1 items-center justify-center gap-2 rounded-lg border px-4 py-2.5 transition-all"
                        :class="form.type === 'expense'
                            ? 'bg-destructive/10 text-destructive border-destructive/30'
                            : 'bg-popover text-muted-foreground hover:bg-muted'"
                    >
                        <ArrowDownRight :size="16" />
                        <span class="text-sm font-medium">Expense</span>
                    </button>
                </div>
            </div>

            <!-- Amount -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Amount (IDR) <span class="text-destructive">*</span>
                </label>
                <input
                    v-model="form.amount"
                    type="number"
                    min="1"
                    class="bg-popover border-border text-foreground w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    :class="{ 'border-destructive/50': form.errors.amount }"
                />
                <p v-if="form.errors.amount" class="text-destructive text-sm">{{ form.errors.amount }}</p>
            </div>

            <!-- Description -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Description <span class="text-destructive">*</span>
                </label>
                <input
                    v-model="form.description"
                    type="text"
                    class="bg-popover border-border text-foreground w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    :class="{ 'border-destructive/50': form.errors.description }"
                />
                <p v-if="form.errors.description" class="text-destructive text-sm">{{ form.errors.description }}</p>
            </div>

            <!-- Transaction Date -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Date
                </label>
                <input
                    v-model="form.transaction_date"
                    type="datetime-local"
                    class="bg-popover border-border text-foreground w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                />
            </div>

            <!-- Current Tags -->
            <div v-if="pageProps.transaction.tags.length > 0" class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Tags
                </label>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="tag in pageProps.transaction.tags"
                        :key="tag.id"
                        class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium"
                        :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                    >
                        <TagIcon :size="11" />
                        {{ tag.name }}
                    </span>
                </div>
            </div>

            <!-- Actions -->
            <div class="border-border flex items-center justify-between flex-wrap gap-4 border-t pt-4">
                <Link :href="finance.destroy(pageProps.transaction.id).url" method="delete" as="button" class="border-destructive/20 bg-destructive/10 text-destructive hover:bg-destructive/20 flex items-center gap-2 rounded-lg border px-4 py-2 text-sm font-medium transition-all">
                    <Trash2 :size="15" />
                    Delete
                </Link>
                <div class="flex items-center gap-3">
                    <Link :href="finance.index().url">
                        <button type="button" class="border-border bg-popover text-muted-foreground hover:bg-muted flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-all">
                            <X :size="15" />
                            Cancel
                        </button>
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="bg-primary hover:bg-primary-hover text-on-primary flex items-center gap-2 rounded-lg px-5 py-2 text-sm font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Save :size="15" />
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </button>
                </div>
            </div>
        </form>
    </FluidAppLayout>
</template>
