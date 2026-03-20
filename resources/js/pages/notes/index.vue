<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BookOpen,
    Plus,
    Star,
    ExternalLink,
    Tag as TagIcon,
    Image,
    Video,
    Music,
    FileText,
    Paperclip,
} from 'lucide-vue-next';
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
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div
                    class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Header -->
                <header
                    class="animate-fade-in mb-6 flex items-center justify-between py-8"
                >
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div
                                class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                            />
                            <div
                                class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30"
                            >
                                <BookOpen
                                    :size="28"
                                    class="text-themed-primary"
                                />
                            </div>
                        </div>
                        <div>
                            <h1
                                class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl"
                            >
                                Notes
                            </h1>
                            <p class="text-themed-secondary">
                                Manage and organize your notes
                            </p>
                        </div>
                    </div>
                    <Link :href="notesRoute.create().url">
                        <Button
                            class="text-themed-primary border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30"
                        >
                            <Plus class="mr-2 size-4" />
                            Create Note
                        </Button>
                    </Link>
                </header>

                <!-- Notes Grid -->
                <div
                    v-if="notes && notes.length > 0"
                    class="animate-fade-in grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    style="--delay: 0.1s"
                >
                    <Link
                        v-for="note in notes"
                        :key="note.id"
                        :href="notesRoute.show(note.id).url"
                        class="group card-themed hover:bg-themed-hover hover:border-themed overflow-hidden rounded-2xl p-6 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <div
                            class="flex min-w-0 items-start justify-between gap-4"
                        >
                            <div
                                class="min-w-0 flex-1 space-y-3 overflow-hidden"
                            >
                                <div class="flex items-center gap-2">
                                    <h3
                                        class="text-themed-primary truncate font-semibold transition-colors group-hover:text-[#A855F7]"
                                    >
                                        {{ note.name }}
                                    </h3>
                                    <Star
                                        v-if="note.is_favorite"
                                        class="size-4 shrink-0 fill-purple-500 text-purple-500"
                                    />
                                </div>

                                <div
                                    v-if="note.description"
                                    class="text-themed-tertiary line-clamp-2 text-sm"
                                    v-html="note.description"
                                ></div>
                                <p
                                    v-else
                                    class="text-themed-tertiary text-sm italic"
                                >
                                    No description
                                </p>

                                <!-- Tags -->
                                <div
                                    v-if="getTagsForNote(note).length > 0"
                                    class="flex flex-wrap gap-2"
                                >
                                    <span
                                        v-for="tag in getTagsForNote(note)"
                                        :key="tag.id"
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-medium"
                                        :style="{
                                            backgroundColor: tag.color + '20',
                                            color: tag.color,
                                        }"
                                    >
                                        <TagIcon class="size-3" />
                                        <span class="max-w-[120px] truncate">{{
                                            tag.name
                                        }}</span>
                                    </span>
                                </div>

                                <!-- Link -->
                                <div
                                    v-if="note.link"
                                    class="text-themed-tertiary flex items-center gap-1 text-xs"
                                >
                                    <ExternalLink class="size-3 shrink-0" />
                                    <span class="min-w-0 truncate">{{
                                        note.link
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="card-themed animate-fade-in flex flex-col items-center justify-center rounded-2xl p-12 backdrop-blur-xl"
                    style="--delay: 0.1s"
                >
                    <div
                        class="bg-themed-input border-themed mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border"
                    >
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-themed-primary mb-2 text-xl font-bold">
                        No notes yet
                    </h3>
                    <p class="text-themed-tertiary mb-6">
                        Get started by creating your first note
                    </p>
                    <Link :href="notesRoute.create().url">
                        <Button
                            class="text-themed-primary border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30"
                        >
                            <Plus class="mr-2 size-4" />
                            Create Note
                        </Button>
                    </Link>
                </div>

                <!-- Pagination -->
                <div
                    v-if="pagination && pagination.totalPages > 1"
                    class="animate-fade-in mt-8 flex items-center justify-center gap-2"
                    style="--delay: 0.2s"
                >
                    <Link
                        v-for="page in pagination.totalPages"
                        :key="page"
                        :href="notesRoute.index({ query: { page } }).url"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-medium transition-all duration-200"
                        :class="
                            pagination.page === page
                                ? 'text-themed-primary bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/20'
                                : 'card-themed border-themed text-themed-secondary hover:bg-themed-hover hover:border-themed border'
                        "
                    >
                        {{ page }}
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
