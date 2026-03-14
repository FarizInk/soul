<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, Plus, Star, ExternalLink, Tag as TagIcon, Image, Video, Music, FileText, Paperclip } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Notes',
        href: notesRoute.index().url,
    },
];

const { notes, pagination } = defineProps<{
    notes?: Array<{
        id: string;
        name: string;
        link: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        created_at: string;
        updated_at: string;
        tags: Array<{
            id: string;
            name: string;
            color: string;
        }>;
    }>;
    pagination?: {
        page: number;
        limit: number;
        total: number;
        totalPages: number;
    };
}>();

function getTagsForNote(note: any) {
    return note.tags ?? [];
}
</script>

<template>
    <Head title="Notes" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-6xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center justify-between py-8 mb-6 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50 animate-pulse" />
                            <div class="relative w-16 h-16 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <BookOpen :size="28" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-themed-primary">Notes</h1>
                            <p class="text-themed-secondary">Manage and organize your notes</p>
                        </div>
                    </div>
                    <Link :href="notesRoute.create().url">
                        <Button class="bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30 text-themed-primary border-0">
                            <Plus class="mr-2 size-4" />
                            Create Note
                        </Button>
                    </Link>
                </header>

                <!-- Notes Grid -->
                <div v-if="notes && notes.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 animate-fade-in" style="--delay: 0.1s">
                    <Link
                        v-for="note in notes"
                        :key="note.id"
                        :href="notesRoute.show(note.id).url"
                        class="group rounded-2xl card-themed backdrop-blur-xl p-6 transition-all duration-300 hover:bg-themed-hover hover:border-themed hover:-translate-y-0.5 overflow-hidden"
                    >
                        <div class="flex items-start justify-between gap-4 min-w-0">
                            <div class="flex-1 space-y-3 min-w-0 overflow-hidden">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-semibold text-themed-primary group-hover:text-[#A855F7] transition-colors truncate">
                                        {{ note.name }}
                                    </h3>
                                    <Star
                                        v-if="note.is_favorite"
                                        class="size-4 fill-purple-500 text-purple-500 shrink-0"
                                    />
                                </div>

                                <div
                                    v-if="note.description"
                                    class="text-sm text-themed-tertiary line-clamp-2"
                                    v-html="note.description"
                                ></div>
                                <p v-else class="text-sm text-themed-tertiary italic">
                                    No description
                                </p>

                                <!-- Tags -->
                                <div v-if="getTagsForNote(note).length > 0" class="flex flex-wrap gap-2">
                                    <span
                                        v-for="tag in getTagsForNote(note)"
                                        :key="tag.id"
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-medium"
                                        :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                                    >
                                        <TagIcon class="size-3" />
                                        <span class="truncate max-w-[120px]">{{ tag.name }}</span>
                                    </span>
                                </div>

                                <!-- Link -->
                                <div v-if="note.link" class="flex items-center gap-1 text-xs text-themed-tertiary">
                                    <ExternalLink class="size-3 shrink-0" />
                                    <span class="truncate min-w-0">{{ note.link }}</span>
                                </div>
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center p-12 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mb-4">
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-xl font-bold text-themed-primary mb-2">No notes yet</h3>
                    <p class="text-themed-tertiary mb-6">Get started by creating your first note</p>
                    <Link :href="notesRoute.create().url">
                        <Button class="bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30 text-themed-primary border-0">
                            <Plus class="mr-2 size-4" />
                            Create Note
                        </Button>
                    </Link>
                </div>

                <!-- Pagination -->
                <div v-if="pagination && pagination.totalPages > 1" class="flex items-center justify-center gap-2 mt-8 animate-fade-in" style="--delay: 0.2s">
                    <Link
                        v-for="page in pagination.totalPages"
                        :key="page"
                        :href="notesRoute.index({ query: { page } }).url"
                        class="w-10 h-10 flex items-center justify-center rounded-xl text-sm font-medium transition-all duration-200"
                        :class="pagination.page === page
                            ? 'bg-gradient-to-br from-[#A855F7] to-[#9333EA] text-themed-primary shadow-lg shadow-[#A855F7]/20'
                            : 'card-themed border border-themed text-themed-secondary hover:bg-themed-hover hover:border-themed'
                        "
                    >
                        {{ page }}
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
