<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import tags from '@/routes/tags'

const pageProps = defineProps<{
    tag: {
        tag: string
        name: string
        color: string
    }
}>()

const form = useForm({
    name: pageProps.tag.name,
    color: pageProps.tag.color,
})

const submit = () => {
    form.put(tags.update(pageProps.tag.tag).url, {
        onSuccess: () => router.visit(tags.show(pageProps.tag.tag).url),
    })
}
</script>

<template>
    <Head :title="`${pageProps.tag.name} - Edit Tag - Soul`" />
    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-2xl">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-8">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Edit Tag</h1>
                            </div>
                            <Link :href="tags.show(pageProps.tag.tag).url" class="text-sm text-gray-500 hover:underline">
                                ← Cancel
                            </Link>
                        </div>

                        <form @submit.prevent="submit" class="space-y-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Display Name</label>
                                <input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-purple-500 focus:ring-purple-500"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.name }"
                                />
                                <p v-if="form.errors.name" class="mt-2 text-sm text-red-600">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label for="color" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Color</label>
                                <div class="mt-1 flex items-center space-x-3">
                                    <input
                                        id="color"
                                        v-model="form.color"
                                        type="color"
                                        class="h-12 w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.color }"
                                    />
                                    <div
                                        class="w-12 h-12 rounded-md border-2 border-gray-300 dark:border-gray-600"
                                        :style="{ backgroundColor: form.color }"
                                    ></div>
                                    <span class="text-sm text-gray-500 dark:text-gray-300">{{ form.color }}</span>
                                </div>
                                <p v-if="form.errors.color" class="mt-2 text-sm text-red-600">{{ form.errors.color }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tag ID</label>
                                <input
                                    :value="pageProps.tag.tag"
                                    type="text"
                                    disabled
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm bg-gray-50 dark:bg-gray-600"
                                />
                                <p class="mt-1 text-xs text-gray-500">Tag ID cannot be changed</p>
                            </div>

                            <div class="flex justify-between">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                                >
                                    {{ form.processing ? 'Updating...' : 'Update Tag' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
