<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpen,
    Edit,
    Trash2,
    ExternalLink,
    Star,
    Tag as TagIcon,
    File,
    Calendar,
    Clock,
    Lock,
    Globe,
    ArrowLeft,
    Image,
    Video,
    Music,
    FileText,
    Paperclip,
    Sparkles,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    note: {
        id: string;
        name: string;
        link: string | null;
        link_summarize: string | null;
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
        files: Array<{
            id: string;
            original_name: string;
            filename: string;
            mime_type: string;
            size: number;
            presigned_url: string | null;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
    { title: pageProps.note.name, href: notesRoute.show(pageProps.note.id).url },
];

const deleteNote = async () => {
    if (confirm('Are you sure you want to delete this note?')) {
        await router.delete(notesRoute.destroy(pageProps.note.id).url);
    }
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const getFileIcon = (mimeType: string) => {
    if (mimeType.startsWith('image/')) return Image;
    if (mimeType.startsWith('video/')) return Video;
    if (mimeType.startsWith('audio/')) return Music;
    if (mimeType.includes('pdf')) return FileText;
    return Paperclip;
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head :title="`${pageProps.note.name} - Note`" />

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
                        <Link :href="notesRoute.index().url" class="shrink-0">
                            <div class="card-themed border-themed hover:bg-themed-hover flex h-10 w-10 items-center justify-center rounded-xl border transition-colors">
                                <ArrowLeft :size="18" class="text-themed-secondary" />
                            </div>
                        </Link>
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50" />
                                <div class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                    <BookOpen :size="22" class="text-white" />
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h1 class="text-themed-primary text-2xl font-black tracking-tight">{{ pageProps.note.name }}</h1>
                                    <Star v-if="pageProps.note.is_favorite" :size="20" class="fill-amber-500 text-amber-500" />
                                </div>
                                <div class="mt-0.5 flex items-center gap-2">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium"
                                        :class="pageProps.note.is_public
                                            ? 'border border-blue-500/20 bg-blue-500/10 text-blue-500'
                                            : 'border border-themed bg-themed-input text-themed-secondary'"
                                    >
                                        <Globe v-if="pageProps.note.is_public" :size="10" />
                                        <Lock v-else :size="10" />
                                        {{ pageProps.note.is_public ? 'Public' : 'Private' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link :href="notesRoute.edit(pageProps.note.id).url">
                            <Button
                                variant="outline"
                                size="sm"
                                class="card-themed border-themed text-themed-primary/80 hover:bg-themed-hover hover:text-themed-primary"
                            >
                                <Edit :size="14" class="mr-1.5" />
                                Edit
                            </Button>
                        </Link>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="deleteNote"
                            class="border-red-500/20 text-red-400 hover:bg-red-500/10 hover:text-red-300"
                        >
                            <Trash2 :size="14" class="mr-1.5" />
                            Delete
                        </Button>
                    </div>
                </header>

                <!-- Content -->
                <div class="animate-fade-in grid gap-6 lg:grid-cols-3" style="--delay: 0.1s">
                    <!-- Left Column -->
                    <div class="space-y-6 lg:col-span-2">
                        <!-- Description -->
                        <div v-if="pageProps.note.description" class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-[#A855F7]/20 bg-[#A855F7]/10">
                                    <BookOpen :size="14" class="text-[#A855F7]" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">Description</h2>
                            </div>
                            <div
                                class="prose prose-invert prose-sm text-themed-primary/70 max-w-none"
                                v-html="pageProps.note.description"
                            ></div>
                        </div>

                        <!-- Link Summary -->
                        <div v-if="pageProps.note.link_summarize" class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-emerald-500/20 bg-emerald-500/10">
                                    <Sparkles :size="14" class="text-emerald-500" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">Link Summary</h2>
                            </div>
                            <div
                                class="prose prose-invert prose-sm text-themed-primary/70 max-w-none"
                                v-html="pageProps.note.link_summarize"
                            ></div>
                        </div>

                        <!-- Files -->
                        <div v-if="pageProps.note.files && pageProps.note.files.length > 0" class="card-themed rounded-2xl p-6 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-cyan-500/20 bg-cyan-500/10">
                                    <Paperclip :size="14" class="text-cyan-500" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">
                                    Files ({{ pageProps.note.files.length }})
                                </h2>
                            </div>
                            <div class="space-y-2">
                                <div
                                    v-for="file in pageProps.note.files"
                                    :key="file.id"
                                    class="bg-themed-input border-themed flex items-center justify-between rounded-xl border p-3"
                                >
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-purple-500/10">
                                            <component :is="getFileIcon(file.mime_type)" :size="16" class="text-purple-500" />
                                        </div>
                                        <div>
                                            <p class="text-themed-primary text-sm font-medium">{{ file.original_name }}</p>
                                            <p class="text-themed-quaternary text-xs">{{ formatFileSize(file.size) }}</p>
                                        </div>
                                    </div>
                                    <a
                                        v-if="file.presigned_url"
                                        :href="file.presigned_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-[#A855F7] transition-colors hover:bg-[#A855F7]/10"
                                    >
                                        Download <ExternalLink :size="12" />
                                    </a>
                                    <span v-else class="text-themed-quaternary text-xs">No preview</span>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-if="!pageProps.note.description && !pageProps.note.link_summarize && (!pageProps.note.files || pageProps.note.files.length === 0)"
                            class="border-themed rounded-2xl border border-dashed p-10"
                        >
                            <div class="text-center">
                                <div class="bg-themed-input border-themed mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl border">
                                    <BookOpen :size="24" class="text-themed-quaternary" />
                                </div>
                                <p class="text-themed-tertiary text-sm">No additional details for this note</p>
                                <Link :href="notesRoute.edit(pageProps.note.id).url" class="mt-3 inline-block">
                                    <span class="text-xs font-medium text-[#A855F7] hover:text-[#9333EA]">Add details →</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Sidebar -->
                    <div class="space-y-4">
                        <!-- Tags -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-purple-500/20 bg-purple-500/10">
                                    <TagIcon :size="14" class="text-purple-400" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">Tags</h2>
                            </div>
                            <div v-if="pageProps.note.tags && pageProps.note.tags.length > 0" class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="tag in pageProps.note.tags"
                                    :key="tag.id"
                                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium"
                                    :style="{ backgroundColor: tag.color + '15', color: tag.color }"
                                >
                                    <TagIcon :size="10" />
                                    {{ tag.name }}
                                </span>
                            </div>
                            <p v-else class="text-themed-tertiary text-xs">No tags assigned</p>
                        </div>

                        <!-- External Link -->
                        <div v-if="pageProps.note.link" class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-blue-500/20 bg-blue-500/10">
                                    <ExternalLink :size="14" class="text-blue-400" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">Source Link</h2>
                            </div>
                            <a
                                :href="pageProps.note.link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="line-clamp-2 text-xs break-all text-[#A855F7] transition-colors hover:text-[#9333EA]"
                            >
                                {{ pageProps.note.link }}
                            </a>
                        </div>

                        <!-- Metadata -->
                        <div class="card-themed rounded-2xl p-5 backdrop-blur-xl">
                            <div class="mb-3 flex items-center gap-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg border border-orange-500/20 bg-orange-500/10">
                                    <Clock :size="14" class="text-orange-400" />
                                </div>
                                <h2 class="text-themed-primary text-sm font-semibold">Info</h2>
                            </div>
                            <div class="space-y-2">
                                <div class="flex items-center gap-2 text-xs">
                                    <Calendar :size="12" class="text-themed-quaternary shrink-0" />
                                    <span class="text-themed-tertiary">Created</span>
                                    <span class="text-themed-primary ml-auto font-medium">{{ formatDate(pageProps.note.created_at) }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <Clock :size="12" class="text-themed-quaternary shrink-0" />
                                    <span class="text-themed-tertiary">Updated</span>
                                    <span class="text-themed-primary ml-auto font-medium">{{ formatDate(pageProps.note.updated_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
