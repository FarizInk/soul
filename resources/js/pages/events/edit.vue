<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3'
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

const priorities = ['low', 'normal', 'high', 'urgent']
const statuses = ['upcoming', 'ongoing', 'completed', 'cancelled']
const recurrences = ['daily', 'weekly', 'monthly', 'yearly', 'weekdays', 'weekends']
const reminderTypes = ['email', 'push', 'notification']

const form = useForm({
    title: pageProps.event.title,
    description: pageProps.event.description ?? '',
    date: pageProps.event.date.substring(0, 16),
    end_date: pageProps.event.end_date ? pageProps.event.end_date.substring(0, 16) : '',
    location: pageProps.event.location ?? '',
    is_all_day: pageProps.event.is_all_day,
    priority: pageProps.event.priority,
    status: pageProps.event.status,
    color: pageProps.event.color ?? '#3B82F6',
    reminder_at: pageProps.event.reminder_at ? pageProps.event.reminder_at.substring(0, 16) : '',
    reminder_type: pageProps.event.reminder_type ?? '',
    every: pageProps.event.every ?? '',
    tag_ids: pageProps.event.tags.map((t: any) => t.tag),
})

const submit = () => {
    form.put(events.update(pageProps.event.id).url, {
        onSuccess: () => router.visit(events.show(pageProps.event.id).url),
    })
}

const getTagsForEvent = (event: any) => {
    return event.tags ?? []
}
</script>

<template>
    <Head :title="`${pageProps.event.title} - Edit Event - Soul`" />
    <div class="min-h-screen bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12">
            <div class="w-full max-w-3xl">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-8">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-4">
                                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Edit Event</h1>
                            </div>
                            <Link :href="events.show(pageProps.event.id).url" class="text-sm text-gray-500 hover:underline">
                                ← Cancel
                            </Link>
                        </div>

                        <form @submit.prevent="submit" class="space-y-6">
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Title</label>
                                <input
                                    id="title"
                                    v-model="form.title"
                                    type="text"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.title }"
                                />
                                <p v-if="form.errors.title" class="mt-2 text-sm text-red-600">{{ form.errors.title }}</p>
                            </div>

                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                                <textarea
                                    id="description"
                                    v-model="form.description"
                                    rows="3"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.description }"
                                />
                                <p v-if="form.errors.description" class="mt-2 text-sm text-red-600">{{ form.errors.description }}</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date</label>
                                    <input
                                        id="date"
                                        v-model="form.date"
                                        type="datetime-local"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.date }"
                                    />
                                    <p v-if="form.errors.date" class="mt-2 text-sm text-red-600">{{ form.errors.date }}</p>
                                </div>

                                <div>
                                    <label for="end_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Date</label>
                                    <input
                                        id="end_date"
                                        v-model="form.end_date"
                                        type="datetime-local"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.end_date }"
                                    />
                                    <p v-if="form.errors.end_date" class="mt-2 text-sm text-red-600">{{ form.errors.end_date }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="location" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Location</label>
                                    <input
                                        id="location"
                                        v-model="form.location"
                                        type="text"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.location }"
                                    />
                                    <p v-if="form.errors.location" class="mt-2 text-sm text-red-600">{{ form.errors.location }}</p>
                                </div>

                                <div>
                                    <label for="color" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Color</label>
                                    <div class="mt-1 flex items-center space-x-3">
                                        <input
                                            id="color"
                                            v-model="form.color"
                                            type="color"
                                            class="h-10 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                            :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.color }"
                                        />
                                    </div>
                                    <p v-if="form.errors.color" class="mt-2 text-sm text-red-600">{{ form.errors.color }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Priority</label>
                                    <select
                                        id="priority"
                                        v-model="form.priority"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option v-for="p in priorities" :key="p" :value="p">{{ p }}</option>
                                    </select>
                                    <p v-if="form.errors.priority" class="mt-2 text-sm text-red-600">{{ form.errors.priority }}</p>
                                </div>

                                <div>
                                    <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                                    <select
                                        id="status"
                                        v-model="form.status"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
                                    </select>
                                    <p v-if="form.errors.status" class="mt-2 text-sm text-red-600">{{ form.errors.status }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="every" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Recurrence</label>
                                    <select
                                        id="every"
                                        v-model="form.every"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="">None</option>
                                        <option v-for="r in recurrences" :key="r" :value="r">{{ r }}</option>
                                    </select>
                                    <p v-if="form.errors.every" class="mt-2 text-sm text-red-600">{{ form.errors.every }}</p>
                                </div>

                                <div>
                                    <label for="reminder_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reminder Type</label>
                                    <select
                                        id="reminder_type"
                                        v-model="form.reminder_type"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    >
                                        <option value="">None</option>
                                        <option v-for="rt in reminderTypes" :key="rt" :value="rt">{{ rt }}</option>
                                    </select>
                                    <p v-if="form.errors.reminder_type" class="mt-2 text-sm text-red-600">{{ form.errors.reminder_type }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="reminder_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reminder At</label>
                                    <input
                                        id="reminder_at"
                                        v-model="form.reminder_at"
                                        type="datetime-local"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        :class="{ 'border-red-500 focus:border-red-500 focus:ring-red-500': form.errors.reminder_at }"
                                    />
                                    <p v-if="form.errors.reminder_at" class="mt-2 text-sm text-red-600">{{ form.errors.reminder_at }}</p>
                                </div>

                                <div class="flex items-center pt-6">
                                    <input
                                        id="is_all_day"
                                        v-model="form.is_all_day"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <label for="is_all_day" class="ml-2 block text-sm text-gray-700 dark:text-gray-300">All Day Event</label>
                                </div>
                            </div>

                            <div class="flex items-center mb-6">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Tags</label>
                                <div v-if="getTagsForEvent(pageProps.event).length > 0" class="mt-2 flex flex-wrap gap-2">
                                    <div
                                        v-for="tag in getTagsForEvent(pageProps.event)"
                                        :key="tag.id"
                                        class="px-2 py-1 text-sm font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                                    >
                                        {{ tag.name }}
                                    </div>
                                </div>
                                <p v-else class="mt-2 text-sm text-gray-500">No tags assigned</p>
                            </div>

                            <div class="flex justify-between">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                                >
                                    {{ form.processing ? 'Updating...' : 'Update Event' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
