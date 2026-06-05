<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Wallet, ArrowUpRight, ArrowDownRight, Tag as TagIcon, Trash2 } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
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

    <AppLayout :breadcrumbs="breadcrumbs">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center gap-4 py-6">
                    <Link :href="finance.index().url" class="shrink-0">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-themed-input border border-themed transition-colors hover:bg-themed-hover">
                            <ArrowLeft :size="18" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-s-lime">
                            <Wallet :size="22" class="text-s-ink" />
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl">Edit Transaction</h1>
                            <p class="text-themed-secondary">Update transaction details</p>
                        </div>
                    </div>
                </header>

                <!-- Form -->
                <form @submit.prevent="submit" class="card-themed animate-fade-in rounded-xl p-6" style="--delay: 0.1s">
                    <div class="space-y-6">
                        <!-- Type Toggle -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Type *</label>
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    @click="form.type = 'income'"
                                    class="flex items-center gap-3 rounded-xl border px-5 py-3 transition-all duration-200"
                                    :class="form.type === 'income'
                                        ? 'border-s-lime/30 bg-s-lime/10 text-s-lime'
                                        : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                                >
                                    <ArrowUpRight :size="18" />
                                    <span class="text-sm font-medium">Income</span>
                                </button>
                                <button
                                    type="button"
                                    @click="form.type = 'expense'"
                                    class="flex items-center gap-3 rounded-xl border px-5 py-3 transition-all duration-200"
                                    :class="form.type === 'expense'
                                        ? 'border-red-500/30 bg-red-500/10 text-s-pink'
                                        : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                                >
                                    <ArrowDownRight :size="18" />
                                    <span class="text-sm font-medium">Expense</span>
                                </button>
                            </div>
                        </div>

                        <!-- Amount -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Amount (IDR) *</label>
                            <input
                                v-model="form.amount"
                                type="number"
                                min="1"
                                class="bg-themed-input border-themed text-themed-primary w-full rounded-xl border px-4 py-3 transition-all focus:border-s-lime/30 focus:ring-2 focus:ring-s-lime/10 focus:outline-none"
                                :class="{ 'border-red-500/50': form.errors.amount }"
                            />
                            <p v-if="form.errors.amount" class="text-sm text-red-400">{{ form.errors.amount }}</p>
                        </div>

                        <!-- Description -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Description</label>
                            <input
                                v-model="form.description"
                                type="text"
                                class="bg-themed-input border-themed text-themed-primary w-full rounded-xl border px-4 py-3 transition-all focus:border-s-lime/30 focus:ring-2 focus:ring-s-lime/10 focus:outline-none"
                                :class="{ 'border-red-500/50': form.errors.description }"
                            />
                            <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                        </div>

                        <!-- Transaction Date -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Date</label>
                            <input
                                v-model="form.transaction_date"
                                type="datetime-local"
                                class="bg-themed-input border-themed text-themed-primary w-full rounded-xl border px-4 py-3 transition-all focus:border-s-lime/30 focus:ring-2 focus:ring-s-lime/10 focus:outline-none"
                            />
                        </div>

                        <!-- Current Tags -->
                        <div v-if="pageProps.transaction.tags.length > 0" class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Tags</label>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="tag in pageProps.transaction.tags"
                                    :key="tag.id"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium"
                                    :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                                >
                                    <TagIcon :size="12" />
                                    {{ tag.name }}
                                </span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="border-themed flex items-center justify-between flex-wrap gap-4 border-t pt-4">
                            <Link :href="finance.destroy(pageProps.transaction.id).url" method="delete" as="button" class="flex items-center gap-2 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-2.5 text-sm font-medium text-red-500 transition-all hover:bg-red-500/20">
                                <Trash2 :size="16" />
                                Delete
                            </Link>
                            <div class="flex items-center gap-3">
                                <Link :href="finance.index().url">
                                    <button type="button" class="bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary flex items-center gap-2 rounded-xl border px-5 py-2.5 transition-all">
                                        <X :size="16" />
                                        Cancel
                                    </button>
                                </Link>
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center gap-2 rounded-xl bg-primary px-6 py-2.5 font-semibold text-white transition-all disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Save :size="16" />
                                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
        </AppLayout>
</template>
