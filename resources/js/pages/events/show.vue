<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import events from '@/routes/events'

const pageProps = defineProps<{
    event: {
        id: string
        title: string
        description: string | null
        date: string
        end_date: string | null
        is_all_day: boolean
        priority: string
        status: string
        location: string | null
        color: string | null
        every: string | null
        reminder_at: string | null
        reminder_type: string | null
        tags: Array<{
            tag: string
            name: string
            color: string
        }>
    }
}>()

const deleteEvent = async () => {
    if (confirm('Are you sure you want to delete this event?')) {
        await router.delete(events.destroy(pageProps.event.id).url)
    }
}

const getTagsForEvent = (event: any) => {
    return event.tags ?? []
}

const getPriorityColor = (priority: string) => {
    const colors = {
        low: 'bg-green-100 text-green-800',
        normal: 'bg-blue-100 text-blue-800',
        high: 'bg-orange-100 text-orange-800',
        urgent: 'bg-red-100 text-red-800',
    }
    return colors[priority] || colors.normal
}

const getStatusColor = (status: string) => {
    const colors = {
        upcoming: 'bg-gray-100 text-gray-800',
        ongoing: 'bg-blue-100 text-blue-800',
        completed: 'bg-green-100 text-green-800',
        cancelled: 'bg-red-100 text-red-800',
    }
    return colors[status] || colors.upcoming
}
</script>

<template>

    <Head :title="`${pageProps.event.title} - Event - Soul`" />
    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-4xl">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden"
                    :style="{ borderTopColor: pageProps.event.color ? `4px solid ${pageProps.event.color}` : '4px solid transparent' }">
                    <div class="p-8">
                        <!-- Header -->
                        <div class="flex items-center justify-between mb-6">
                            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">{{ pageProps.event.title }}
                            </h1>
                            <div class="flex items-center space-x-3">
                                <Link :href="events.edit(pageProps.event.id).url"
                                    class="text-sm text-gray-500 hover:underline">
                                    Edit
                                </Link>
                                <button @click="deleteEvent" class="text-sm text-red-500 hover:text-red-700">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <!-- Tags -->
                        <div v-if="getTagsForEvent(pageProps.event).length > 0" class="flex flex-wrap gap-2 mb-6">
                            <div v-for="tag in getTagsForEvent(pageProps.event)" :key="tag.id"
                                class="px-3 py-1 text-sm font-medium rounded-full"
                                :style="{ backgroundColor: tag.color }">
                                {{ tag.name }}
                            </div>
                        </div>

                        <!-- Date & Time -->
                        <div class="mb-6 flex items-center gap-4 text-gray-600 dark:text-gray-300">
                            <span class="text-lg">{{ new Date(pageProps.event.date).toLocaleString() }}</span>
                            <span v-if="pageProps.event.end_date" class="text-lg">→ {{ new
                                Date(pageProps.event.end_date).toLocaleString() }}</span>
                            <span v-if="pageProps.event.is_all_day"
                                class="bg-gray-200 dark:bg-gray-700 px-2 py-1 rounded text-sm">All day</span>
                            <span class="inline-block px-2 py-1 text-xs font-medium rounded-full"
                                :class="getPriorityColor(pageProps.event.priority)">
                                {{ pageProps.event.priority }}
                            </span>
                        </div>

                        <!-- Location -->
                        <div v-if="pageProps.event.location" class="mb-6">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Location</label>
                            <p class="text-gray-900 dark:text-white flex items-center">
                                📍 {{ pageProps.event.location }}
                            </p>
                        </div>

                        <!-- Description -->
                        <div v-if="pageProps.event.description" class="mb-6">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                            <p class="text-gray-900 dark:text-white whitespace-pre-wrap">{{ pageProps.event.description
                            }}</p>
                        </div>

                        <!-- Recurrence -->
                        <div v-if="pageProps.event.every" class="mb-6">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Recurrence</label>
                            <p class="text-gray-900 dark:text-white capitalize">{{ pageProps.event.every }}</p>
                        </div>

                        <!-- Reminder -->
                        <div v-if="pageProps.event.reminder_at" class="mb-6">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reminder</label>
                            <p class="text-gray-900 dark:text-white">
                                {{ new Date(pageProps.event.reminder_at).toLocaleString() }}
                                <span v-if="pageProps.event.reminder_type" class="ml-2 text-sm text-gray-500">({{
                                    pageProps.event.reminder_type }})</span>
                            </p>
                        </div>

                        <!--Status -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                            <span :class="`inline-block px-3 py-1 text-sm font-medium rounded-full ${getStatusColor(pageProps.event.status)}`">
                                {{ pageProps.event.status }}
                            </span>
                        </div>

                        <!-- Back Button -->
                        <div class="pt-6 border-t border-gray-200 dark:border-gray-700">
                            <Link :href="events.index().url"
                                class="inline-flex items-center px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                                ← Back to Events
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
