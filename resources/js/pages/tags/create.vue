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
    '#14B8A6', '#A855F7',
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
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-2xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center gap-4 py-6">
                    <Link :href="tagsRoute.index().url" class="shrink-0">
                        <div class="card-themed border-themed hover:bg-themed-hover flex h-10 w-10 items-center justify-center rounded-xl border transition-colors">
                            <ArrowLeft :size="18" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50" />
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <Folder :size="22" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-2xl font-black tracking-tight">Create Tag</h1>
                            <p class="text-themed-secondary text-sm">Add a new tag to organize your content</p>
                        </div>
                    </div>
                </header>

                <!-- Form -->
                <form @submit.prevent="submit" class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl" style="--delay: 0.1s">
                    <div class="space-y-5">
                        <!-- Tag ID -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Tag ID *</label>
                            <input
                                v-model="form.tag"
                                type="text"
                                placeholder="e.g., work, personal, ideas"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 font-mono text-sm transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.tag }"
                            />
                            <p v-if="form.errors.tag" class="text-sm text-red-400">{{ form.errors.tag }}</p>
                            <p class="text-themed-quaternary text-xs">Unique identifier (lowercase, no spaces)</p>
                        </div>

                        <!-- Display Name -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Display Name *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                placeholder="e.g., Work, Personal, Ideas"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 text-sm transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="text-sm text-red-400">{{ form.errors.name }}</p>
                        </div>

                        <!-- Color -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Color</label>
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
                            <label class="text-themed-primary text-sm font-medium">Quick Select</label>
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
                                class="flex items-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-6 py-2.5 text-sm font-semibold text-white transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Save :size="14" />
                                {{ form.processing ? 'Creating...' : 'Create Tag' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
