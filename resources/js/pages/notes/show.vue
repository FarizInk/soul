<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import notes from '@/routes/notes'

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
            tag: string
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

const deleteNote = async () => {
    if (confirm('Are you sure you want to delete this note?')) {
        await router.delete(notes.destroy(pageProps.note.id).url)
    }
}

const getTagsForNote = (note: any) => {
    return note.tags ?? []
}
</script>

<template>
    <Head :title="`${pageProps.note.name} - Note - Soul`" />
    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-4xl">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-8">
                        <!-- Header -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <h1 class="text-3xl font-bold text-gray-900 dark:text-white flex items-center">
                                    {{ pageProps.note.name }}
                                    <span v-if="pageProps.note.is_favorite" class="text-yellow-500 ml-2">★</span>
                                </h1>
                                <span v-if="!pageProps.note.is_public" class="px-2 py-1 text-xs font-medium rounded-full bg-gray-200 text-gray-700">
                                    Private
                                </span>
                            </div>
                            <div class="flex items-center space-x-3">
                                <Link :href="notes.edit(pageProps.note.id).url" class="text-sm text-gray-500 hover:underline">
                                    Edit
                                </Link>
                                <button @click="deleteNote" class="text-sm text-red-500 hover:text-red-700">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <!-- Tags -->
                        <div v-if="getTagsForNote(pageProps.note).length > 0" class="flex flex-wrap gap-2 mb-6">
                            <div
                                v-for="tag in getTagsForNote(pageProps.note)"
                                :key="tag.id"
                                class="px-3 py-1 text-sm font-medium rounded-full"
                                :style="{ backgroundColor: tag.color }"
                            >
                                {{ tag.name }}
                            </div>
                        </div>

                        <!-- Link -->
                        <div v-if="pageProps.note.link" class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Link</label>
                            <a
                                :href="pageProps.note.link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-blue-600 hover:text-blue-800 underline break-all"
                            >
                                {{ pageProps.note.link }}
                            </a>
                        </div>

                        <!-- Description -->
                        <div v-if="pageProps.note.description" class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                            <p class="text-gray-900 dark:text-white whitespace-pre-wrap">{{ pageProps.note.description }}</p>
                        </div>

                        <!-- Files -->
                        <div v-if="pageProps.files && pageProps.files.length > 0" class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Files</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div
                                    v-for="file in pageProps.files"
                                    :key="file.id"
                                    class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4"
                                >
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ file.original_name }}</span>
                                        <span class="text-xs text-gray-500">{{ (file.size / 1024).toFixed(2) }} KB</span>
                                    </div>
                                    <a
                                        v-if="file.presigned_url"
                                        :href="file.presigned_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium inline-block"
                                    >
                                        Download
                                    </a>
                                    <span v-else class="px-4 py-2 bg-gray-300 text-gray-600 rounded-lg text-sm">
                                        No preview available
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Metadata -->
                        <div class="pt-6 border-t border-gray-200 dark:border-gray-700">
                            <p class="text-sm text-gray-500 dark:text-gray-300">
                                Created: {{ new Date(pageProps.note.created_at).toLocaleString() }}
                            </p>
                            <p class="text-sm text-gray-500 dark:text-gray-300">
                                Updated: {{ new Date(pageProps.note.updated_at).toLocaleString() }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Back Button -->
                <div class="mt-6">
                    <Link :href="notes.index().url" class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        ← Back to Notes
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
