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
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-3xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center gap-4 py-8">
                    <Link :href="finance.index().url" class="shrink-0">
                        <div class="card-themed border-themed hover:bg-themed-hover flex h-12 w-12 items-center justify-center rounded-xl border transition-colors">
                            <ArrowLeft :size="20" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 opacity-50" />
                            <div class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                                <Wallet :size="24" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl">Edit Transaction</h1>
                            <p class="text-themed-secondary">Update transaction details</p>
                        </div>
                    </div>
                </header>

                <!-- Form -->
                <form @submit.prevent="submit" class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl" style="--delay: 0.1s">
                    <div class="space-y-6">
                        <!-- Type Toggle -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Type *</label>
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    @click="form.type = 'income'"
                                    class="flex items-center gap-3 rounded-xl border px-5 py-3 transition-all duration-200"
                                    :class="form.type === 'income'
                                        ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-500'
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
                                        ? 'border-red-500/30 bg-red-500/10 text-red-500'
                                        : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                                >
                                    <ArrowDownRight :size="18" />
                                    <span class="text-sm font-medium">Expense</span>
                                </button>
                            </div>
                        </div>

                        <!-- Amount -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Amount (IDR) *</label>
                            <input
                                v-model="form.amount"
                                type="number"
                                min="1"
                                class="bg-themed-input border-themed text-themed-primary w-full rounded-xl border px-4 py-3 transition-all focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
                                :class="{ 'border-red-500/50': form.errors.amount }"
                            />
                            <p v-if="form.errors.amount" class="text-sm text-red-400">{{ form.errors.amount }}</p>
                        </div>

                        <!-- Description -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Description</label>
                            <input
                                v-model="form.description"
                                type="text"
                                class="bg-themed-input border-themed text-themed-primary w-full rounded-xl border px-4 py-3 transition-all focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
                                :class="{ 'border-red-500/50': form.errors.description }"
                            />
                            <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                        </div>

                        <!-- Transaction Date -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Date</label>
                            <input
                                v-model="form.transaction_date"
                                type="datetime-local"
                                class="bg-themed-input border-themed text-themed-primary w-full rounded-xl border px-4 py-3 transition-all focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
                            />
                        </div>

                        <!-- Current Tags -->
                        <div v-if="pageProps.transaction.tags.length > 0" class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Tags</label>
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
                        <div class="border-themed flex items-center justify-between border-t pt-4">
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
                                    class="flex items-center gap-2 rounded-xl bg-gradient-to-br from-purple-500 to-purple-600 px-6 py-2.5 font-semibold text-white transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-purple-500/30 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Save :size="16" />
                                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
