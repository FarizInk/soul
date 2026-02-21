<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BookOpen, Plus, Star, ExternalLink, Tag as TagIcon } from 'lucide-vue-next';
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
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Notes</h1>
                    <p class="text-muted-foreground">
                        Manage and organize your notes
                    </p>
                </div>
                <Link :href="notesRoute.create().url">
                    <Button>
                        <Plus class="mr-2 size-4" />
                        Create Note
                    </Button>
                </Link>
            </div>

            <!-- Notes Grid -->
            <div v-if="notes && notesRoute.length > 0" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="note in notes"
                    :key="note.id"
                    :href="notesRoute.show(note.id).url"
                    class="group rounded-xl border border-sidebar-border/70 bg-card p-6 transition-colors hover:bg-accent"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 space-y-3">
                            <div class="flex items-center gap-2">
                                <h3 class="font-semibold group-hover:text-primary transition-colors">
                                    {{ note.name }}
                                </h3>
                                <Star
                                    v-if="note.is_favorite"
                                    class="size-4 fill-yellow-500 text-yellow-500"
                                />
                            </div>

                            <p
                                v-if="note.description"
                                class="text-sm text-muted-foreground line-clamp-2"
                            >
                                {{ note.description }}
                            </p>
                            <p v-else class="text-sm text-muted-foreground italic">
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
                                    {{ tag.name }}
                                </span>
                            </div>

                            <!-- Link -->
                            <div v-if="note.link" class="flex items-center gap-1 text-xs text-muted-foreground">
                                <ExternalLink class="size-3" />
                                <span class="truncate">{{ note.link }}</span>
                            </div>
                        </div>
                    </div>
                </Link>
            </div>

            <!-- Empty State -->
            <div v-else class="flex flex-1 items-center justify-center rounded-xl border border-sidebar-border/70 bg-card p-12">
                <div class="text-center">
                    <BookOpen class="mx-auto size-12 text-muted-foreground" />
                    <h3 class="mt-4 text-lg font-semibold">No notes yet</h3>
                    <p class="text-muted-foreground">Get started by creating your first note.</p>
                    <Link :href="notesRoute.create().url">
                        <Button class="mt-4">
                            <Plus class="mr-2 size-4" />
                            Create Note
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="pagination && pagination.totalPages > 1" class="flex items-center justify-center gap-2">
                <Link
                    v-for="page in pagination.totalPages"
                    :key="page"
                    :href="notesRoute.index({ query: { page } }).url"
                    class="rounded-md px-3 py-2 text-sm"
                    :class="pagination.page === page
                        ? 'bg-primary text-primary-foreground'
                        : 'bg-card text-muted-foreground hover:bg-accent'"
                >
                    {{ page }}
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
