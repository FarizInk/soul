<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Save, X, ArrowUpRight, ArrowDownRight } from 'lucide-vue-next';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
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

    <FluidAppLayout>
        <!-- Toolbar -->
        <div class="bg-card mb-6 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-base font-display font-medium">Add Transaction</h1>
                <p class="text-ink-muted text-xs">Record a new income or expense</p>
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
                    placeholder="e.g. 50000"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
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
                    placeholder="e.g. Makan siang"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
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

            <!-- Actions -->
            <div class="border-border flex items-center justify-end gap-3 border-t pt-4">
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
                    {{ form.processing ? 'Saving...' : 'Add Transaction' }}
                </button>
            </div>
        </form>
    </FluidAppLayout>
</template>
