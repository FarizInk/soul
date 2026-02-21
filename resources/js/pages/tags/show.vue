<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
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
    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-4xl">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-8">
                        <!-- Header -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <div
                                    class="px-4 py-2 text-lg font-semibold rounded-full text-white"
                                    :style="{ backgroundColor: pageProps.tag.color }"
                                >
                                    {{ pageProps.tag.name }}
                                </div>
                                <div
                                    class="w-8 h-8 rounded-full border-2 border-gray-300 dark:border-gray-600"
                                    :style="{ backgroundColor: pageProps.tag.color }"
                                ></div>
                            </div>
                            <div class="flex items-center space-x-3">
                                <Link :href="tagsRoute.edit(pageProps.tag.tag).url" class="text-sm text-gray-500 hover:underline">
                                    Edit
                                </Link>
                                <button @click="deleteTag" class="text-sm text-red-500 hover:text-red-700">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <!-- Metadata -->
                        <div class="mb-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                            <p class="text-sm text-gray-500 dark:text-gray-300">
                                Tag ID: {{ pageProps.tag.tag }}
                            </p>
                            <p class="text-sm text-gray-500 dark:text-gray-300">
                                Created: {{ new Date(pageProps.tag.created_at).toLocaleString() }}
                            </p>
                        </div>

                        <!-- Notes with this tag -->
                        <div class="mt-6">
                            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">Notes with this tag</h2>

                            <div v-if="pageProps.notes && pageProps.notesRoute.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                                <Link
                                    v-for="note in pageProps.notes"
                                    :key="note.id"
                                    :href="notesRoute.show(note.id).url"
                                    class="block"
                                >
                                    <div class="bg-white dark:bg-gray-700 rounded-lg shadow p-6 hover:shadow-lg transition h-full">
                                        <div class="p-4">
                                            <div class="flex items-center justify-between mb-3">
                                                <div>
                                                    <span class="text-lg font-semibold text-gray-900 dark:text-white">{{ note.name }}</span>
                                                    <span v-if="note.is_favorite" class="text-yellow-500 ml-2">★</span>
                                                </div>
                                                <span v-if="!note.is_public" class="px-2 py-1 text-xs font-medium rounded-full bg-gray-200 text-gray-700">
                                                    Private
                                                </span>
                                            </div>
                                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                                {{ note.description?.substring(0, 100) || 'No description' }}
                                            </p>
                                        </div>
                                    </div>
                                </Link>
                            </div>

                            <div v-else class="text-center py-12">
                                <p class="text-gray-500 dark:text-gray-300">No notes with this tag yet.</p>
                                <Link :href="notesRoute.create().url" class="inline-flex items-center justify-center px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700">
                                    Create a note with this tag
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Back Button -->
                <div class="mt-6">
                    <Link :href="tagsRoute.index().url" class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                        ← Back to Tags
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
