<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import notes from '@/routes/notes'

const form = useForm({
    name: '',
    link: '',
    description: '',
    is_public: true,
    is_favorite: false,
    tag_ids: [] as string[],
})

const submit = () => {
    form.post(notes.store().url, {
        onSuccess: () => form.reset(),
    })
}
</script>

<template>
    <Head title="Create Note - Soul" />
    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-3xl">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-8">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Create Note</h1>
                            </div>
                            <Link :href="notes.index().url" class="text-sm text-gray-500 hover:underline">
                                ← Back to Notes
                            </Link>
                        </div>

                        <form @submit.prevent="submit" class="space-y-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Name</label>
                                <input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.name }"
                                />
                                <p v-if="form.errors.name" class="mt-2 text-sm text-red-600">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label for="link" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Link (URL)</label>
                                <input
                                    id="link"
                                    v-model="form.link"
                                    type="url"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.link }"
                                />
                                <p v-if="form.errors.link" class="mt-2 text-sm text-red-600">{{ form.errors.link }}</p>
                            </div>

                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                                <textarea
                                    id="description"
                                    v-model="form.description"
                                    rows="4"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.description }"
                                />
                                <p v-if="form.errors.description" class="mt-2 text-sm text-red-600">{{ form.errors.description }}</p>
                            </div>

                            <div class="flex items-center space-x-6">
                                <div class="flex items-center">
                                    <input
                                        id="is_public"
                                        v-model="form.is_public"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <label for="is_public" class="ml-2 block text-sm text-gray-700 dark:text-gray-300">Public</label>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="is_favorite"
                                        v-model="form.is_favorite"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-gray-300 text-yellow-600 focus:ring-yellow-500"
                                    />
                                    <label for="is_favorite" class="ml-2 block text-sm text-gray-700 dark:text-gray-300">Favorite</label>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                                >
                                    {{ form.processing ? 'Creating...' : 'Create Note' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
