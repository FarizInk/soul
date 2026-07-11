<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Save, X, Palette } from 'lucide-vue-next';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import tagsRoute from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tags', href: tagsRoute.index().url },
    { title: 'Create', href: tagsRoute.create().url },
];

const form = useForm({
    tag: '',
    name: '',
    color: '#3B82F6',
});

const colorPresets = [
    '#3B82F6', '#EF4444', '#10B981', '#F59E0B', '#8B5CF6',
    '#EC4899', '#06B6D4', '#84CC16', '#F97316', '#6366F1',
    '#14B8A6', '#533afd',
];

const submit = () => {
    form.post(tagsRoute.store().url, {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Create Tag" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-6 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-base font-bold">Create Tag</h1>
                <p class="text-ink-muted text-xs">Add a new tag to organize your content</p>
            </div>
        </div>

        <!-- Borderless form -->
        <form @submit.prevent="submit" class="mx-auto max-w-lg space-y-5">
            <!-- Tag ID -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Tag ID <span class="text-destructive">*</span>
                </label>
                <input
                    v-model="form.tag"
                    type="text"
                    placeholder="e.g., work, personal, ideas"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-lg border px-4 py-2.5 font-mono text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    :class="{ 'border-destructive/50 focus:border-destructive/50 focus:ring-destructive/20': form.errors.tag }"
                />
                <p v-if="form.errors.tag" class="text-destructive text-sm">{{ form.errors.tag }}</p>
                <p class="text-muted-foreground/70 text-xs">Unique identifier (lowercase, no spaces)</p>
            </div>

            <!-- Display Name -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Display Name <span class="text-destructive">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    placeholder="e.g., Work, Personal, Ideas"
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-lg border px-4 py-2.5 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                    :class="{ 'border-destructive/50 focus:border-destructive/50 focus:ring-destructive/20': form.errors.name }"
                />
                <p v-if="form.errors.name" class="text-destructive text-sm">{{ form.errors.name }}</p>
            </div>

            <!-- Color -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Color
                </label>
                <div class="flex items-center gap-3">
                    <input
                        v-model="form.color"
                        type="color"
                        class="border-border bg-popover h-10 w-14 cursor-pointer rounded-lg border-2 focus:outline-none"
                        :class="{ 'border-destructive/50': form.errors.color }"
                    />
                    <div class="border-border bg-popover flex flex-1 items-center gap-2 rounded-lg border px-3 py-2">
                        <div class="size-5 rounded-md border border-border" :style="{ backgroundColor: form.color }" />
                        <span class="text-muted-foreground font-mono text-xs">{{ form.color }}</span>
                    </div>
                </div>
                <p v-if="form.errors.color" class="text-destructive text-sm">{{ form.errors.color }}</p>
            </div>

            <!-- Color Presets -->
            <div class="space-y-2">
                <label class="text-foreground block text-sm font-medium">
                    Quick Select
                </label>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in colorPresets"
                        :key="preset"
                        type="button"
                        @click="form.color = preset"
                        class="size-8 rounded-lg border-2 transition-transform hover:scale-110"
                        :class="form.color === preset ? 'ring-2 ring-white ring-offset-2 ring-offset-background border-transparent' : 'border-border'"
                        :style="{ backgroundColor: preset }"
                    />
                </div>
            </div>

            <!-- Preview -->
            <div class="border-border bg-popover rounded-lg border p-4">
                <div class="flex items-center gap-3">
                    <Palette :size="14" class="text-muted-foreground/70" />
                    <span class="text-muted-foreground text-xs">Preview:</span>
                    <div
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5"
                        :style="{ backgroundColor: form.color + '20', border: '1px solid ' + form.color + '40' }"
                    >
                        <Palette :size="11" :style="{ color: form.color }" />
                        <span class="text-xs font-medium" :style="{ color: form.color }">{{ form.name || 'Tag Name' }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="border-border flex items-center justify-end gap-3 border-t pt-4">
                <Link :href="tagsRoute.index().url">
                    <button type="button" class="border-border bg-popover text-muted-foreground hover:bg-muted flex items-center gap-2 rounded-lg border px-4 py-2 text-sm transition-all">
                        <X :size="14" /> Cancel
                    </button>
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-primary hover:bg-primary-hover text-on-primary flex items-center gap-2 rounded-lg px-5 py-2 text-sm font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <Save :size="14" />
                    {{ form.processing ? 'Creating...' : 'Create Tag' }}
                </button>
            </div>
        </form>
    </FluidAppLayout>
</template>
