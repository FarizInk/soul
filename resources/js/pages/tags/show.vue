<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ArrowLeft, Edit, Trash2, BookOpen, Star, Palette, Lock, Globe, Clock } from 'lucide-vue-next'
import notesRoute from '@/routes/notes'
import tagsRoute from '@/routes/tags'

const pageProps = defineProps<{
    tag: {
        tag: string
        name: string
        color: string
        created_at: string
    }
    notes: Array<{
        id: string
        name: string
        link: string | null
        description: string | null
        is_public: boolean
        is_favorite: boolean
    }>
}>()

const deleteTag = async () => {
    if (confirm('Are you sure you want to delete this tag?')) {
        await router.delete(tagsRoute.destroy(pageProps.tag.tag).url)
    }
}
</script>

<template>
    <Head :title="`${pageProps.tag.name} - Tag - Soul`" />
    <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="gradient-blob blob-1 blob-blue blob-blue-light blob-blue-dark light-blob" />
            <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
            <div class="gradient-blob blob-3 blob-blue blob-blue-light blob-blue-dark light-blob" />
        </div>

        <div class="relative z-10 max-w-4xl mx-auto p-6 sm:p-8">
            <!-- Header -->
            <header class="flex items-center justify-between py-8 mb-6 animate-fade-in">
                <div class="flex items-center gap-4">
                    <Link :href="tagsRoute.index().url">
                        <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                            <ArrowLeft :size="20" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl opacity-50 animate-pulse" :style="{ backgroundColor: pageProps.tag.color }" />
                            <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl shadow-lg" :style="{ backgroundColor: pageProps.tag.color }">
                                <Palette :size="24" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">{{ pageProps.tag.name }}</h1>
                            <p class="text-themed-secondary font-mono text-sm">{{ pageProps.tag.tag }}</p>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Link :href="tagsRoute.edit(pageProps.tag.tag).url">
                        <button class="flex items-center gap-2 px-4 py-2.5 rounded-xl card-themed border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                            <Edit :size="16" />
                            Edit
                        </button>
                    </Link>
                    <button @click="deleteTag" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-500/5 border border-red-500/10 text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all">
                        <Trash2 :size="16" />
                        Delete
                    </button>
                </div>
            </header>

            <!-- Metadata Card -->
            <div class="p-6 rounded-2xl card-themed backdrop-blur-xl mb-6 animate-fade-in" style="--delay: 0.1s">
                <div class="flex items-center gap-2 mb-4">
                    <Clock :size="18" class="text-themed-quaternary" />
                    <h2 class="text-lg font-semibold text-themed-primary">Tag Information</h2>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex items-center gap-3 p-4 rounded-xl bg-themed-input border border-themed">
                        <div class="w-10 h-10 flex items-center justify-center rounded-lg bg-blue-500/10 border border-blue-500/20">
                            <Palette :size="18" class="text-blue-400" />
                        </div>
                        <div>
                            <p class="text-xs text-themed-quaternary">Color</p>
                            <div class="flex items-center gap-2">
                                <div class="w-5 h-5 rounded-md border border-white/10" :style="{ backgroundColor: pageProps.tag.color }"></div>
                                <span class="font-mono text-sm text-themed-primary">{{ pageProps.tag.color }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-4 rounded-xl bg-themed-input border border-themed">
                        <div class="w-10 h-10 flex items-center justify-center rounded-lg bg-orange-500/10 border border-orange-500/20">
                            <Clock :size="18" class="text-orange-400" />
                        </div>
                        <div>
                            <p class="text-xs text-themed-quaternary">Created</p>
                            <p class="text-sm text-themed-primary">{{ new Date(pageProps.tag.created_at).toLocaleDateString() }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes with this tag -->
            <div class="p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.15s">
                <div class="flex items-center gap-2 mb-4">
                    <BookOpen :size="18" class="text-[#FFD700]" />
                    <h2 class="text-lg font-semibold text-themed-primary">Notes with this tag ({{ pageProps.notes?.length || 0 }})</h2>
                </div>

                <div v-if="pageProps.notes && pageProps.notes.length > 0" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="note in pageProps.notes"
                        :key="note.id"
                        :href="notesRoute.show(note.id).url"
                        class="group rounded-xl bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed hover:-translate-y-0.5 transition-all duration-300"
                    >
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-themed-primary group-hover:text-[#FFD700] transition-colors truncate">{{ note.name }}</span>
                                        <Star v-if="note.is_favorite" :size="14" class="fill-yellow-500 text-yellow-500 shrink-0" />
                                    </div>
                                </div>
                                <div class="flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium" :class="note.is_public ? 'bg-[#FFD700]/10 text-[#FFD700]' : 'bg-themed-hover text-themed-tertiary'">
                                    <Globe v-if="note.is_public" :size="10" />
                                    <Lock v-else :size="10" />
                                </div>
                            </div>
                            <p class="text-sm text-themed-tertiary line-clamp-2">
                                {{ note.description?.substring(0, 100) || 'No description' }}
                            </p>
                        </div>
                    </Link>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-12">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mx-auto mb-4">
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <p class="text-themed-tertiary mb-6">No notes with this tag yet</p>
                    <Link :href="notesRoute.create().url">
                        <button class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-semibold bg-gradient-to-br from-[#FFD700] to-[#EAB308] text-themed-primary hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#FFD700]/30 transition-all">
                            <BookOpen :size="18" />
                            Create a note with this tag
                        </button>
                    </Link>
                </div>
            </div>

            <!-- Back Button -->
            <div class="mt-6 animate-fade-in" style="--delay: 0.2s">
                <Link :href="tagsRoute.index().url">
                    <button class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl card-themed border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                        <ArrowLeft :size="16" />
                        Back to Tags
                    </button>
                </Link>
            </div>
        </div>
    </div>
</template>
