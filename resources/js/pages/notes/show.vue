<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { BookOpen, Edit, Trash2, ExternalLink, Star, Tag as TagIcon, File, Calendar, Clock, Lock, Globe, ArrowLeft, Image, Video, Music, FileText, Paperclip } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import notes from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    note: {
        id: string
        name: string
        link: string | null
        description: string | null
        is_public: boolean
        is_favorite: boolean
        created_at: string
        updated_at: string
        tags: Array<{
            id: string
            name: string
            color: string
        }>
        files: Array<{
            id: string
            original_name: string
            filename: string
            mime_type: string
            size: number
            presigned_url: string
        }>
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Notes',
        href: notes.index().url,
    },
    {
        title: pageProps.note.name,
        href: notes.show(pageProps.note.id).url,
    },
]

const deleteNote = async () => {
    if (confirm('Are you sure you want to delete this note?')) {
        await router.delete(notes.destroy(pageProps.note.id).url)
    }
}

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B'
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(2) + ' KB'
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB'
}

const getFileIcon = (mimeType: string) => {
    if (mimeType.startsWith('image/')) return Image
    if (mimeType.startsWith('video/')) return Video
    if (mimeType.startsWith('audio/')) return Music
    if (mimeType.includes('pdf')) return FileText
    return Paperclip
}
</script>

<template>
    <Head :title="`${pageProps.note.name} - Note`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-5xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center justify-between py-8 mb-6 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <Link :href="notes.index().url">
                            <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                                <ArrowLeft :size="20" class="text-themed-secondary" />
                            </div>
                        </Link>
                        <div class="flex items-center gap-3">
                            <div class="relative">
                                <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50 animate-pulse" />
                                <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                    <BookOpen :size="24" class="text-themed-primary" />
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center gap-3">
                                    <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">
                                        {{ pageProps.note.name }}
                                    </h1>
                                    <Star v-if="pageProps.note.is_favorite" :size="24" class="fill-purple-500 text-purple-500" />
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span v-if="!pageProps.note.is_public" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-full bg-themed-hover border border-white/10 text-themed-secondary">
                                        <Lock :size="12" />
                                        Private
                                    </span>
                                    <span v-else class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium rounded-full bg-[#A855F7]/10 border border-[#A855F7]/20 text-[#A855F7]">
                                        <Globe :size="12" />
                                        Public
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link :href="notes.edit(pageProps.note.id).url">
                            <Button variant="outline" size="sm" class="card-themed border-themed text-themed-primary/80 hover:bg-themed-hover hover:text-themed-primary">
                                <Edit :size="16" class="mr-2" />
                                Edit
                            </Button>
                        </Link>
                        <Button variant="outline" size="sm" @click="deleteNote" class="card-themed border-red-500/20 text-red-400 hover:bg-red-500/10 hover:text-red-300">
                            <Trash2 :size="16" class="mr-2" />
                            Delete
                        </Button>
                    </div>
                </header>

                <!-- Main Content Grid -->
                <div class="grid gap-6 lg:grid-cols-3 animate-fade-in" style="--delay: 0.1s">
                    <!-- Left Column: Main Info -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Description Card -->
                        <div v-if="pageProps.note.description" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                            <div class="flex items-center gap-2 mb-4">
                                <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-[#A855F7]/10 border border-[#A855F7]/20">
                                    <BookOpen :size="16" class="text-[#A855F7]" />
                                </div>
                                <h2 class="text-lg font-semibold text-themed-primary">Description</h2>
                            </div>
                            <div class="prose prose-invert prose-sm max-w-none text-themed-primary/70" v-html="pageProps.note.description"></div>
                        </div>

                        <!-- Files Card -->
                        <div v-if="pageProps.note.files && pageProps.note.files.length > 0" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                            <div class="flex items-center gap-2 mb-4">
                                <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-500/10 border border-blue-500/20">
                                    <File :size="16" class="text-blue-400" />
                                </div>
                                <h2 class="text-lg font-semibold text-themed-primary">Files</h2>
                                <span class="text-sm text-themed-tertiary">({{ pageProps.note.files.length }})</span>
                            </div>
                            <div class="grid gap-3">
                                <div
                                    v-for="file in pageProps.note.files"
                                    :key="file.id"
                                    class="flex items-center justify-between p-4 rounded-xl bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed transition-colors"
                                >
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 flex items-center justify-center rounded-lg bg-themed-input border border-themed">
                                            <component :is="getFileIcon(file.mime_type)" :size="20" class="text-themed-secondary" />
                                        </div>
                                        <div>
                                            <p class="font-medium text-themed-primary">{{ file.original_name }}</p>
                                            <p class="text-sm text-themed-tertiary">{{ formatFileSize(file.size) }}</p>
                                        </div>
                                    </div>
                                    <a
                                        v-if="file.presigned_url"
                                        :href="file.presigned_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-sm text-[#A855F7] hover:text-[#1ed760] transition-colors"
                                    >
                                        Download <ExternalLink :size="14" />
                                    </a>
                                    <span v-else class="text-sm text-themed-quaternary">No preview</span>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State if no description or files -->
                        <div v-if="!pageProps.note.description && (!pageProps.note.files || pageProps.note.files.length === 0)" class="p-12 rounded-2xl border border-dashed border-themed">
                            <div class="text-center">
                                <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mx-auto mb-4">
                                    <BookOpen :size="32" class="text-themed-quaternary" />
                                </div>
                                <p class="text-themed-tertiary">No additional details for this note</p>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Sidebar -->
                    <div class="space-y-6">
                        <!-- Tags Card -->
                        <div class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                            <div class="flex items-center gap-2 mb-4">
                                <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-purple-500/10 border border-purple-500/20">
                                    <TagIcon :size="16" class="text-purple-400" />
                                </div>
                                <h2 class="text-lg font-semibold text-themed-primary">Tags</h2>
                            </div>
                            <div v-if="pageProps.note.tags && pageProps.note.tags.length > 0" class="flex flex-wrap gap-2">
                                <span
                                    v-for="tag in pageProps.note.tags"
                                    :key="tag.id"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium"
                                    :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                                >
                                    <TagIcon :size="12" />
                                    {{ tag.name }}
                                </span>
                            </div>
                            <p v-else class="text-sm text-themed-tertiary">No tags</p>
                        </div>

                        <!-- Link Card -->
                        <div v-if="pageProps.note.link" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                            <div class="flex items-center gap-2 mb-4">
                                <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-500/10 border border-blue-500/20">
                                    <ExternalLink :size="16" class="text-blue-400" />
                                </div>
                                <h2 class="text-lg font-semibold text-themed-primary">External Link</h2>
                            </div>
                            <a
                                :href="pageProps.note.link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-sm text-[#A855F7] hover:text-[#1ed760] break-all line-clamp-2 transition-colors"
                            >
                                {{ pageProps.note.link }}
                            </a>
                        </div>

                        <!-- Metadata Card -->
                        <div class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                            <div class="flex items-center gap-2 mb-4">
                                <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-orange-500/10 border border-orange-500/20">
                                    <Clock :size="16" class="text-orange-400" />
                                </div>
                                <h2 class="text-lg font-semibold text-themed-primary">Metadata</h2>
                            </div>
                            <div class="space-y-3">
                                <div class="flex items-center gap-2 text-sm">
                                    <Calendar :size="14" class="text-themed-quaternary" />
                                    <span class="text-themed-tertiary">Created:</span>
                                    <span class="font-medium text-themed-primary/80">{{ new Date(pageProps.note.created_at).toLocaleString() }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-sm">
                                    <Clock :size="14" class="text-themed-quaternary" />
                                    <span class="text-themed-tertiary">Updated:</span>
                                    <span class="font-medium text-themed-primary/80">{{ new Date(pageProps.note.updated_at).toLocaleString() }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
