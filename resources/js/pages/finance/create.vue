<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Wallet, ArrowUpRight, ArrowDownRight } from 'lucide-vue-next';
import finance from '@/routes/finance';

const form = useForm({
    type: 'expense' as 'income' | 'expense',
    amount: '' as string | number,
    description: '',
    transaction_date: new Date().toISOString().slice(0, 16),
    tag_ids: [] as string[],
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        amount: typeof data.amount === 'string' ? parseInt(data.amount) : data.amount,
    })).post(finance.store().url, {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Add Transaction" />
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
                        <h1 class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl">Add Transaction</h1>
                        <p class="text-themed-secondary">Record a new income or expense</p>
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
                            placeholder="e.g. 50000"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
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
                            placeholder="e.g. Makan siang"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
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

                    <!-- Actions -->
                    <div class="border-themed flex items-center justify-end gap-3 border-t pt-4">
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
                            {{ form.processing ? 'Saving...' : 'Add Transaction' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
