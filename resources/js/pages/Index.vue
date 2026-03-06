<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import events from '@/routes/events'
import notes from '@/routes/notes'
import tags from '@/routes/tags'

defineProps<{
    canRegister?: boolean;
    stats?: {
        notesCount: number;
        tagsCount: number;
        eventsCount: number;
        recentNotes: Array<{
            id: string;
            name: string;
            description: string | null;
            tags: Array<{
                id: string;
                name: string;
                color: string;
            }>;
        }>;
    };
}>();

</script>

<template>

    <Head title="Soul" />
    <div class="min-h-screen bg-gray-50">
        <div class="flex flex items-center justify-center px-4 sm:px-6 lg:px-8">
            <div class="w-full max-w-7xl">
                <div class="bg-white dark:bg-gray-800 dark:dark:bg-gray-700 rounded-lg shadow-lg overflow-hidden">
                    <div class="p-8">
                        <div class="mb-6">
                            <div class="flex items-center space-x-4">
                                <div class="h-12 w-12 flex-shrink-0 items-center justify-center">
                                    <span class="text-3xl font-bold text-gray-400 dark:text-gray-200">Welcome to
                                        Soul</span>
                                </div>
                                <h2 class="text-2xl font-semibold text-gray-900 dark:text-themed-primary">Your Digital Workspace
                                </h2>
                            </div>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300 text-center max-w-2xl">
                            A simple, clean workspace for managing your notes, events, tags, and more. Built with
                            Laravel and Inertia.
                        </p>
                    </div>

                    <!-- Stats Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mt-12">
                        <!-- Total Notes -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-3xl font-bold text-gray-900 dark:text-themed-primary">Total Notes</div>
                                    <div class="text-4xl font-semibold text-blue-600 dark:text-blue-400">{{
                                        stats?.notesCount || 0 }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Tags -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-3xl font-bold text-gray-900 dark:text-themed-primary">Total Tags</div>
                                    <div class="text-4xl font-semibold text-purple-600 dark:text-purple-400">{{
                                        stats?.tagsCount || 0 }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Events -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-3xl font-bold text-gray-900 dark:text-themed-primary">Total Events</div>
                                    <div class="text-4xl font-semibold text-green-600 dark:text-green-400">{{
                                        stats?.eventsCount || 0 }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mt-12">
                        <Link :href="notes.index().url"
                            class="flex items-center justify-center p-4 bg-blue-500 hover:bg-blue-600 transition-colors duration-200 rounded-lg shadow">
                            <div class="text-2xl font-semibold text-themed-primary">Notes</div>
                        </Link>
                        <Link :href="tags.index().url"
                            class="flex items-center justify-center p-4 bg-purple-500 hover:bg-purple-600 transition-colors duration-200 rounded-lg shadow">
                            <div class="text-2xl font-semibold text-themed-primary">Tags</div>
                        </Link>
                        <Link :href="events.index().url"
                            class="flex items-center justify-center p-4 bg-green-500 hover:bg-green-600 transition-colors duration-200 rounded-lg shadow">
                            <div class="text-2xl font-semibold text-themed-primary">Events</div>
                        </Link>
                    </div>

                    <!-- Recent Activity -->
                    <div v-if="stats?.recentNotes && stats.recentNotes.length > 0" class="mt-12">
                        <h3 class="text-xl font-semibold text-gray-900 dark:text-themed-primary">Recent Activity</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div v-for="note in stats.recentNotes" :key="note.id"
                                class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                                <div class="text-lg font-medium text-blue-600 dark:text-blue-400">{{ note.name }}</div>
                                <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-2">
                                    {{ note.description || 'No description' }}
                                </p>
                                <div class="flex flex gap-2 mt-2">
                                    <div v-for="tag in note.tags" :key="tag.id"
                                        class="px-3 py-1 text-xs font-medium rounded-full"
                                        :style="{ backgroundColor: tag.color }">
                                        {{ tag.name }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="mt-12 text-center text-gray-500 dark:text-gray-300">
                        No recent activity found.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
