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
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import notes from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    note: {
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
        files: Array<{
            id: string;
            original_name: string;
            filename: string;
            mime_type: string;
            size: number;
            presigned_url: string;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Notes',
        href: notes.index().url,
    },
    {
        title: pageProps.note.name,
        href: notes.show(pageProps.note.id).url,
    },
];

const deleteNote = async () => {
    if (confirm('Are you sure you want to delete this note?')) {
        await router.delete(notes.destroy(pageProps.note.id).url);
    }
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(2) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
};

const getFileIcon = (mimeType: string) => {
    if (mimeType.startsWith('image/')) return Image;
    if (mimeType.startsWith('video/')) return Video;
    if (mimeType.startsWith('audio/')) return Music;
    if (mimeType.includes('pdf')) return FileText;
    return Paperclip;
};
</script>

<template>
    <Head :title="`${pageProps.note.name} - Note`" />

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

            <div class="relative z-10 mx-auto max-w-5xl p-6 sm:p-8">
                <!-- Header -->
                <header
                    class="animate-fade-in mb-6 flex items-center justify-between py-8"
                >
                    <div class="flex items-center gap-4">
                        <Link :href="notes.index().url">
                            <div
                                class="card-themed border-themed hover:bg-themed-hover flex h-12 w-12 items-center justify-center rounded-xl border transition-colors"
                            >
                                <ArrowLeft
                                    :size="20"
                                    class="text-themed-secondary"
                                />
                            </div>
                        </Link>
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div
                                    class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                                />
                                <div
                                    class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30"
                                >
                                    <BookOpen
                                        :size="24"
                                        class="text-themed-primary"
                                    />
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center gap-3">
                                    <h1
                                        class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl"
                                    >
                                        {{ pageProps.note.name }}
                                    </h1>
                                    <Star
                                        v-if="pageProps.note.is_favorite"
                                        :size="24"
                                        class="fill-purple-500 text-purple-500"
                                    />
                                </div>
                                <div class="mt-1 flex items-center gap-2">
                                    <span
                                        v-if="!pageProps.note.is_public"
                                        class="bg-themed-hover text-themed-secondary inline-flex items-center gap-1 rounded-full border border-white/10 px-2.5 py-1 text-xs font-medium"
                                    >
                                        <Lock :size="12" />
                                        Private
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full border border-[#A855F7]/20 bg-[#A855F7]/10 px-2.5 py-1 text-xs font-medium text-[#A855F7]"
                                    >
                                        <Globe :size="12" />
                                        Public
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link :href="notes.edit(pageProps.note.id).url">
                            <Button
                                variant="outline"
                                size="sm"
                                class="card-themed border-themed text-themed-primary/80 hover:bg-themed-hover hover:text-themed-primary"
                            >
                                <Edit :size="16" class="mr-2" />
                                Edit
                            </Button>
                        </Link>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="deleteNote"
                            class="card-themed border-red-500/20 text-red-400 hover:bg-red-500/10 hover:text-red-300"
                        >
                            <Trash2 :size="16" class="mr-2" />
                            Delete
                        </Button>
                    </div>
                </header>

                <!-- Main Content Grid -->
                <div
                    class="animate-fade-in grid gap-6 lg:grid-cols-3"
                    style="--delay: 0.1s"
                >
                    <!-- Left Column: Main Info -->
                    <div class="space-y-6 lg:col-span-2">
                        <!-- Description Card -->
                        <div
                            v-if="pageProps.note.description"
                            class="card-themed rounded-2xl p-6 backdrop-blur-xl"
                        >
                            <div class="mb-4 flex items-center gap-2">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#A855F7]/20 bg-[#A855F7]/10"
                                >
                                    <BookOpen
                                        :size="16"
                                        class="text-[#A855F7]"
                                    />
                                </div>
                                <h2
                                    class="text-themed-primary text-lg font-semibold"
                                >
                                    Description
                                </h2>
                            </div>
                            <div
                                class="prose prose-invert prose-sm text-themed-primary/70 max-w-none"
                                v-html="pageProps.note.description"
                            ></div>
                        </div>

                        <!-- Files Card -->
                        <div
                            v-if="
                                pageProps.note.files &&
                                pageProps.note.files.length > 0
                            "
                            class="card-themed rounded-2xl p-6 backdrop-blur-xl"
                        >
                            <div class="mb-4 flex items-center gap-2">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-blue-500/20 bg-blue-500/10"
                                >
                                    <File :size="16" class="text-blue-400" />
                                </div>
                                <h2
                                    class="text-themed-primary text-lg font-semibold"
                                >
                                    Files
                                </h2>
                                <span class="text-themed-tertiary text-sm"
                                    >({{ pageProps.note.files.length }})</span
                                >
                            </div>
                            <div class="grid gap-3">
                                <div
                                    v-for="file in pageProps.note.files"
                                    :key="file.id"
                                    class="bg-themed-input border-themed hover:bg-themed-hover hover:border-themed flex items-center justify-between rounded-xl border p-4 transition-colors"
                                >
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="bg-themed-input border-themed flex h-10 w-10 items-center justify-center rounded-lg border"
                                        >
                                            <component
                                                :is="
                                                    getFileIcon(file.mime_type)
                                                "
                                                :size="20"
                                                class="text-themed-secondary"
                                            />
                                        </div>
                                        <div>
                                            <p
                                                class="text-themed-primary font-medium"
                                            >
                                                {{ file.original_name }}
                                            </p>
                                            <p
                                                class="text-themed-tertiary text-sm"
                                            >
                                                {{ formatFileSize(file.size) }}
                                            </p>
                                        </div>
                                    </div>
                                    <a
                                        v-if="file.presigned_url"
                                        :href="file.presigned_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-sm text-[#A855F7] transition-colors hover:text-[#1ed760]"
                                    >
                                        Download <ExternalLink :size="14" />
                                    </a>
                                    <span
                                        v-else
                                        class="text-themed-quaternary text-sm"
                                        >No preview</span
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Empty State if no description or files -->
                        <div
                            v-if="
                                !pageProps.note.description &&
                                (!pageProps.note.files ||
                                    pageProps.note.files.length === 0)
                            "
                            class="border-themed rounded-2xl border border-dashed p-12"
                        >
                            <div class="text-center">
                                <div
                                    class="bg-themed-input border-themed mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border"
                                >
                                    <BookOpen
                                        :size="32"
                                        class="text-themed-quaternary"
                                    />
                                </div>
                                <p class="text-themed-tertiary">
                                    No additional details for this note
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Sidebar -->
                    <div class="space-y-6">
                        <!-- Tags Card -->
                        <div
                            class="card-themed rounded-2xl p-6 backdrop-blur-xl"
                        >
                            <div class="mb-4 flex items-center gap-2">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-purple-500/20 bg-purple-500/10"
                                >
                                    <TagIcon
                                        :size="16"
                                        class="text-purple-400"
                                    />
                                </div>
                                <h2
                                    class="text-themed-primary text-lg font-semibold"
                                >
                                    Tags
                                </h2>
                            </div>
                            <div
                                v-if="
                                    pageProps.note.tags &&
                                    pageProps.note.tags.length > 0
                                "
                                class="flex flex-wrap gap-2"
                            >
                                <span
                                    v-for="tag in pageProps.note.tags"
                                    :key="tag.id"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium"
                                    :style="{
                                        backgroundColor: tag.color + '20',
                                        color: tag.color,
                                    }"
                                >
                                    <TagIcon :size="12" />
                                    {{ tag.name }}
                                </span>
                            </div>
                            <p v-else class="text-themed-tertiary text-sm">
                                No tags
                            </p>
                        </div>

                        <!-- Link Card -->
                        <div
                            v-if="pageProps.note.link"
                            class="card-themed rounded-2xl p-6 backdrop-blur-xl"
                        >
                            <div class="mb-4 flex items-center gap-2">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-blue-500/20 bg-blue-500/10"
                                >
                                    <ExternalLink
                                        :size="16"
                                        class="text-blue-400"
                                    />
                                </div>
                                <h2
                                    class="text-themed-primary text-lg font-semibold"
                                >
                                    External Link
                                </h2>
                            </div>
                            <a
                                :href="pageProps.note.link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="line-clamp-2 text-sm break-all text-[#A855F7] transition-colors hover:text-[#1ed760]"
                            >
                                {{ pageProps.note.link }}
                            </a>
                        </div>

                        <!-- Metadata Card -->
                        <div
                            class="card-themed rounded-2xl p-6 backdrop-blur-xl"
                        >
                            <div class="mb-4 flex items-center gap-2">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-orange-500/20 bg-orange-500/10"
                                >
                                    <Clock :size="16" class="text-orange-400" />
                                </div>
                                <h2
                                    class="text-themed-primary text-lg font-semibold"
                                >
                                    Metadata
                                </h2>
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-center gap-2 text-sm">
                                    <Calendar
                                        :size="14"
                                        class="text-themed-quaternary"
                                    />
                                    <span class="text-themed-tertiary"
                                        >Created:</span
                                    >
                                    <span
                                        class="text-themed-primary/80 font-medium"
                                        >{{
                                            new Date(
                                                pageProps.note.created_at,
                                            ).toLocaleString()
                                        }}</span
                                    >
                                </div>
                                <div class="flex items-center gap-2 text-sm">
                                    <Clock
                                        :size="14"
                                        class="text-themed-quaternary"
                                    />
                                    <span class="text-themed-tertiary"
                                        >Updated:</span
                                    >
                                    <span
                                        class="text-themed-primary/80 font-medium"
                                        >{{
                                            new Date(
                                                pageProps.note.updated_at,
                                            ).toLocaleString()
                                        }}</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
