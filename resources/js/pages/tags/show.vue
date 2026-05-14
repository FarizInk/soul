<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Edit,
    Trash2,
    BookOpen,
    Star,
    Palette,
    Lock,
    Globe,
    Clock,
    Calendar,
    Tag as TagIcon,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import notesRoute from '@/routes/notes';
import tagsRoute from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    tag: {
        tag: string;
        name: string;
        color: string;
        created_at: string;
        notes?: Array<{
            id: string;
            name: string;
            description: string | null;
            is_public: boolean;
            is_favorite: boolean;
            updated_at: string;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tags', href: tagsRoute.index().url },
    { title: pageProps.tag.name, href: tagsRoute.show(pageProps.tag.tag).url },
];

const deleteTag = async () => {
    if (confirm('Are you sure you want to delete this tag?')) {
        await router.delete(tagsRoute.destroy(pageProps.tag.tag).url);
    }
};

const stripHtml = (html: string | null): string => {
    if (!html) return '';
    return html.replace(/<[^>]*>/g, '').slice(0, 100);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <Head :title="`${pageProps.tag.name} - Tag`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-5xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between py-4">
                    <div class="flex items-center gap-3">
                        <Link :href="tagsRoute.index().url" class="shrink-0">
                            <div class="card-themed border-themed hover:bg-themed-hover flex h-10 w-10 items-center justify-center rounded-xl border transition-colors">
                                <ArrowLeft :size="18" class="text-themed-secondary" />
                            </div>
                        </Link>
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="absolute inset-0 animate-pulse rounded-2xl opacity-50" :style="{ backgroundColor: pageProps.tag.color }" />
                                <div class="relative flex h-12 w-12 items-center justify-center rounded-2xl shadow-lg" :style="{ backgroundColor: pageProps.tag.color }">
                                    <TagIcon :size="22" class="text-white" />
                                </div>
                            </div>
                            <div>
                                <h1 class="text-themed-primary text-2xl font-black tracking-tight">{{ pageProps.tag.name }}</h1>
                                <p class="text-themed-secondary font-mono text-xs">@{{ pageProps.tag.tag }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link :href="tagsRoute.edit(pageProps.tag.tag).url">
                            <Button variant="outline" size="sm" class="card-themed border-themed text-themed-primary/80 hover:bg-themed-hover hover:text-themed-primary">
                                <Edit :size="14" class="mr-1.5" /> Edit
                            </Button>
                        </Link>
                        <Button variant="outline" size="sm" @click="deleteTag" class="border-red-500/20 text-red-400 hover:bg-red-500/10 hover:text-red-300">
                            <Trash2 :size="14" class="mr-1.5" /> Delete
                        </Button>
                    </div>
                </header>

                <div class="animate-fade-in grid gap-6 lg:grid-cols-3" style="--delay: 0.1s">
                    <!-- Left: Notes -->
                    <div class="space-y-4 lg:col-span-2">
                        <!-- Notes Grid -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-4 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg" :style="{ backgroundColor: pageProps.tag.color + '15' }">
                                    <BookOpen :size="14" :style="{ color: pageProps.tag.color }" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">
                                    Notes ({{ pageProps.tag.notes?.length ?? 0 }})
                                </h2>
                            </div>

                            <div v-if="pageProps.tag.notes && pageProps.tag.notes.length > 0" class="grid gap-3 sm:grid-cols-2">
                                <Link
                                    v-for="note in pageProps.tag.notes"
                                    :key="note.id"
                                    :href="notesRoute.show(note.id).url"
                                    class="bg-themed-input border-themed hover:bg-themed-hover hover:border-themed group rounded-xl border p-4 transition-all duration-200 hover:-translate-y-0.5"
                                >
                                    <div class="mb-2 flex items-start justify-between gap-2">
                                        <span class="text-themed-primary truncate text-sm font-semibold">{{ note.name }}</span>
                                        <Star v-if="note.is_favorite" :size="12" class="shrink-0 fill-amber-500 text-amber-500" />
                                    </div>
                                    <p class="text-themed-tertiary mb-2 line-clamp-2 text-xs">
                                        {{ stripHtml(note.description) || 'No description' }}
                                    </p>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[10px] font-medium"
                                            :class="note.is_public
                                                ? 'bg-blue-500/10 text-blue-500'
                                                : 'bg-themed-hover text-themed-tertiary'"
                                        >
                                            <Globe v-if="note.is_public" :size="8" />
                                            <Lock v-else :size="8" />
                                        </span>
                                        <span class="text-themed-quaternary ml-auto text-[10px]">{{ formatDate(note.updated_at) }}</span>
                                    </div>
                                </Link>
                            </div>

                            <!-- Empty -->
                            <div v-else class="py-8 text-center">
                                <p class="text-themed-tertiary text-sm">No notes with this tag</p>
                                <Link :href="notesRoute.create().url" class="mt-2 inline-block">
                                    <span class="text-xs font-medium text-[#A855F7] hover:text-[#9333EA]">Create a note →</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Info -->
                    <div class="space-y-4">
                        <!-- Tag Info -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-orange-500/20 bg-orange-500/10">
                                    <Palette :size="14" class="text-orange-400" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">Details</h2>
                            </div>

                            <div class="space-y-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-themed-tertiary">Color</span>
                                    <div class="flex items-center gap-2">
                                        <div class="h-4 w-4 rounded-md" :style="{ backgroundColor: pageProps.tag.color }" />
                                        <span class="text-themed-secondary font-mono">{{ pageProps.tag.color }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-themed-tertiary">Slug</span>
                                    <span class="text-themed-secondary font-mono">@{{ pageProps.tag.tag }}</span>
                                </div>
                                <div class="flex items-center justify-between text-xs">
                                    <Calendar :size="10" class="text-themed-quaternary" />
                                    <span class="text-themed-tertiary">Created</span>
                                    <span class="text-themed-primary font-medium">{{ formatDate(pageProps.tag.created_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
