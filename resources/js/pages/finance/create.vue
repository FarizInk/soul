<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Wallet, ArrowUpRight, ArrowDownRight } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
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

    <AppLayout>            <!-- Header -->
            <header class="animate-fade-in mb-6 flex items-center gap-4 py-6">
                <Link :href="finance.index().url" class="shrink-0">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-popover border border-border transition-colors hover:bg-muted">
                        <ArrowLeft :size="18" class="text-muted-foreground" />
                    </div>
                </Link>
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
                        <Wallet :size="22" class="text-primary-foreground" />
                    </div>
                    <div>
                        <h1 class="text-foreground text-2xl font-black tracking-tight sm:text-3xl">Add Transaction</h1>
                        <p class="text-muted-foreground">Record a new income or expense</p>
                    </div>
                </div>
            </header>

            <!-- Form -->
            <form @submit.prevent="submit" class="bg-card border border-border rounded-lg animate-fade-in p-6" style="--delay: 0.1s">
                <div class="space-y-6">
                    <!-- Type Toggle -->
                    <div class="space-y-2">
                        <label class="text-foreground text-sm font-medium block mb-1.5">Type *</label>
                        <div class="flex gap-3">
                            <button
                                type="button"
                                @click="form.type = 'income'"
                                class="flex items-center gap-3 rounded-xl border px-5 py-3 transition-all duration-200"
                                :class="form.type === 'income'
                                    ? 'border-primary/30 bg-primary/10 text-primary'
                                    : 'bg-popover border-border text-muted-foreground hover:bg-muted'"
                            >
                                <ArrowUpRight :size="18" />
                                <span class="text-sm font-medium">Income</span>
                            </button>
                            <button
                                type="button"
                                @click="form.type = 'expense'"
                                class="flex items-center gap-3 rounded-xl border px-5 py-3 transition-all duration-200"
                                :class="form.type === 'expense'
                                    ? 'border-red-500/30 bg-red-500/10 text-gold'
                                    : 'bg-popover border-border text-muted-foreground hover:bg-muted'"
                            >
                                <ArrowDownRight :size="18" />
                                <span class="text-sm font-medium">Expense</span>
                            </button>
                        </div>
                    </div>

                    <!-- Amount -->
                    <div class="space-y-2">
                        <label class="text-foreground text-sm font-medium block mb-1.5">Amount (IDR) *</label>
                        <input
                            v-model="form.amount"
                            type="number"
                            min="1"
                            placeholder="e.g. 50000"
                            class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-3 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                            :class="{ 'border-red-500/50': form.errors.amount }"
                        />
                        <p v-if="form.errors.amount" class="text-sm text-red-400">{{ form.errors.amount }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-foreground text-sm font-medium block mb-1.5">Description</label>
                        <input
                            v-model="form.description"
                            type="text"
                            placeholder="e.g. Makan siang"
                            class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-3 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                            :class="{ 'border-red-500/50': form.errors.description }"
                        />
                        <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                    </div>

                    <!-- Transaction Date -->
                    <div class="space-y-2">
                        <label class="text-foreground text-sm font-medium block mb-1.5">Date</label>
                        <input
                            v-model="form.transaction_date"
                            type="datetime-local"
                            class="bg-popover border-border text-foreground w-full rounded-xl border px-4 py-3 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                        />
                    </div>

                    <!-- Actions -->
                    <div class="border-border flex items-center justify-end gap-3 border-t pt-4">
                        <Link :href="finance.index().url">
                            <button type="button" class="bg-popover border-border text-muted-foreground hover:bg-muted hover:text-foreground flex items-center gap-2 rounded-xl border px-5 py-2.5 transition-all">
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
                            {{ form.processing ? 'Saving...' : 'Add Transaction' }}
                        </button>
                    </div>
                </div>
            </form>
    </AppLayout>
</template>
