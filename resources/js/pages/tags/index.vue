<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import { Plus, Folder, Trash2, Pencil, Palette } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import tagsRoute from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tags',
        href: tagsRoute.index().url,
    },
];

defineProps<{
    tags?: Array<{
        id: string;
        name: string;
        color: string;
    }>;
}>();

const deleteTag = async (tag: any) => {
    if (confirm('Are you sure you want to delete this tag?')) {
        await router.delete(tagsRoute.destroy(tag.id).url);
    }
};
</script>

<template>
    <Head title="Tags" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-3 blob-blue blob-blue-light blob-blue-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-6xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center justify-between py-8 mb-6 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 opacity-50 animate-pulse" />
                            <div class="relative w-16 h-16 flex items-center justify-center rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30">
                                <Folder :size="28" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-themed-primary">Tags</h1>
                            <p class="text-themed-secondary">Organize your content with tags</p>
                        </div>
                    </div>
                    <Link :href="tagsRoute.create().url">
                        <Button class="bg-gradient-to-br from-blue-500 to-blue-600 hover:shadow-xl hover:shadow-blue-500/30 text-themed-primary border-0">
                            <Plus class="mr-2 size-4" />
                            Create Tag
                        </Button>
                    </Link>
                </header>

                <!-- Tags Grid -->
                <div v-if="tags && tags.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 animate-fade-in" style="--delay: 0.1s">
                    <div
                        v-for="tag in tags"
                        :key="tag.id"
                        class="group rounded-2xl card-themed backdrop-blur-xl p-6 transition-all duration-300 hover:bg-themed-hover hover:border-themed hover:-translate-y-0.5"
                    >
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex-1">
                                <div
                                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 mb-2"
                                    :style="{ backgroundColor: tag.color + '20', border: `1px solid ${tag.color}30` }"
                                >
                                    <Palette :size="16" :style="{ color: tag.color }" />
                                    <span class="font-bold" :style="{ color: tag.color }">
                                        {{ tag.name }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-6 h-6 rounded-md border-2 border-white/10"
                                        :style="{ backgroundColor: tag.color }"
                                    ></div>
                                    <p class="text-xs text-themed-quaternary font-mono">{{ tag.color }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <Link :href="tagsRoute.edit(tag.id).url" class="flex-1">
                                <button class="w-full flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-themed-input border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all text-sm">
                                    <Pencil :size="14" />
                                    Edit
                                </button>
                            </Link>
                            <button
                                @click="deleteTag(tag)"
                                class="flex-1 flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-red-500/5 border border-red-500/10 text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all text-sm"
                            >
                                <Trash2 :size="14" />
                                Delete
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center p-12 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mb-4">
                        <Folder :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-xl font-bold text-themed-primary mb-2">No tags yet</h3>
                    <p class="text-themed-tertiary mb-6">Create tags to organize your notes</p>
                    <Link :href="tagsRoute.create().url">
                        <Button class="bg-gradient-to-br from-blue-500 to-blue-600 hover:shadow-xl hover:shadow-blue-500/30 text-themed-primary border-0">
                            <Plus class="mr-2 size-4" />
                            Create Tag
                        </Button>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
