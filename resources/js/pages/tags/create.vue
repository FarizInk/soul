<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Palette, Folder } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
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

    <AppLayout :breadcrumbs="breadcrumbs">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center gap-4 py-6">
                    <Link :href="tagsRoute.index().url" class="shrink-0">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-themed-input border border-themed transition-colors hover:bg-themed-hover">
                            <ArrowLeft :size="18" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-s-lime">
                            <Folder :size="22" class="text-s-ink" />
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl">Create Tag</h1>
                            <p class="text-themed-secondary text-sm">Add a new tag to organize your content</p>
                        </div>
                    </div>
                </header>

                <!-- Form -->
                <form @submit.prevent="submit" class="card-themed animate-fade-in rounded-xl p-6" style="--delay: 0.1s">
                    <div class="space-y-5">
                        <!-- Tag ID -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Tag ID *</label>
                            <input
                                v-model="form.tag"
                                type="text"
                                placeholder="e.g., work, personal, ideas"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 font-mono text-sm transition-all focus:border-s-lime/30 focus:ring-2 focus:ring-s-lime/10 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.tag }"
                            />
                            <p v-if="form.errors.tag" class="text-sm text-red-400">{{ form.errors.tag }}</p>
                            <p class="text-themed-quaternary text-xs">Unique identifier (lowercase, no spaces)</p>
                        </div>

                        <!-- Display Name -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Display Name *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                placeholder="e.g., Work, Personal, Ideas"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 text-sm transition-all focus:border-s-lime/30 focus:ring-2 focus:ring-s-lime/10 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="text-sm text-red-400">{{ form.errors.name }}</p>
                        </div>

                        <!-- Color -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Color</label>
                            <div class="flex items-center gap-3">
                                <input
                                    v-model="form.color"
                                    type="color"
                                    class="border-themed bg-themed-input h-11 w-16 cursor-pointer rounded-xl border-2 focus:outline-none"
                                    :class="{ 'border-red-500/50': form.errors.color }"
                                />
                                <div class="bg-themed-input border-themed flex flex-1 items-center gap-2 rounded-xl border px-3 py-2.5">
                                    <div class="h-6 w-6 rounded-md border border-themed" :style="{ backgroundColor: form.color }" />
                                    <span class="text-themed-secondary font-mono text-xs">{{ form.color }}</span>
                                </div>
                            </div>
                            <p v-if="form.errors.color" class="text-sm text-red-400">{{ form.errors.color }}</p>
                        </div>

                        <!-- Color Presets -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium block mb-1.5">Quick Select</label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="preset in colorPresets"
                                    :key="preset"
                                    type="button"
                                    @click="form.color = preset"
                                    class="h-8 w-8 rounded-lg border-2 transition-transform hover:scale-110"
                                    :class="form.color === preset ? 'ring-2 ring-white ring-offset-2 ring-offset-background border-transparent' : 'border-themed'"
                                    :style="{ backgroundColor: preset }"
                                />
                            </div>
                        </div>

                        <!-- Preview -->
                        <div class="bg-themed-input border-themed rounded-xl border p-4">
                            <div class="flex items-center gap-3">
                                <Palette :size="16" class="text-themed-quaternary" />
                                <span class="text-themed-secondary text-xs">Preview:</span>
                                <div
                                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5"
                                    :style="{ backgroundColor: form.color + '20', border: '1px solid ' + form.color + '40' }"
                                >
                                    <Palette :size="12" :style="{ color: form.color }" />
                                    <span class="text-xs font-medium" :style="{ color: form.color }">{{ form.name || 'Tag Name' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="border-themed flex items-center justify-end gap-3 border-t pt-4">
                            <Link :href="tagsRoute.index().url">
                                <button type="button" class="bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary flex items-center gap-2 rounded-xl border px-5 py-2.5 text-sm transition-all">
                                    <X :size="14" /> Cancel
                                </button>
                            </Link>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="flex items-center gap-2 rounded-xl bg-primary px-6 py-2.5 text-sm font-semibold text-white transition-all disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Save :size="14" />
                                {{ form.processing ? 'Creating...' : 'Create Tag' }}
                            </button>
                        </div>
                    </div>
                </form>
        </AppLayout>
</template>
