<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import notes from '@/routes/notes';
import tags from '@/routes/tags';

defineProps<{
    canRegister?: boolean;
    stats?: {
        notesCount: number;
        tagsCount: number;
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
        <div class="flex items-center justify-center px-4 sm:px-6 lg:px-8">
            <div class="w-full max-w-7xl">
                <div
                    class="overflow-hidden rounded-lg bg-white shadow-lg dark:bg-gray-800 dark:dark:bg-gray-700"
                >
                    <div class="p-8">
                        <div class="mb-6">
                            <div class="flex items-center space-x-4">
                                <div
                                    class="h-12 w-12 flex-shrink-0 items-center justify-center"
                                >
                                    <span
                                        class="text-3xl font-bold text-gray-400 dark:text-gray-200"
                                        >Welcome to Soul</span
                                    >
                                </div>
                                <h2
                                    class="dark:text-themed-primary text-2xl font-semibold text-gray-900"
                                >
                                    Your Digital Workspace
                                </h2>
                            </div>
                        </div>
                        <p
                            class="max-w-2xl text-center text-gray-600 dark:text-gray-300"
                        >
                            A simple, clean workspace for managing your notes,
                            tags, and more. Built with Laravel and Inertia.
                        </p>
                    </div>

                    <!-- Stats Grid -->
                    <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Total Notes -->
                        <div
                            class="rounded-lg bg-white p-6 shadow dark:bg-gray-800"
                        >
                            <div class="flex items-center justify-between flex-wrap gap-4">
                                <div>
                                    <div
                                        class="dark:text-themed-primary text-3xl font-bold text-gray-900"
                                    >
                                        Total Notes
                                    </div>
                                    <div
                                        class="text-4xl font-semibold text-blue-600 dark:text-blue-400"
                                    >
                                        {{ stats?.notesCount || 0 }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Tags -->
                        <div
                            class="rounded-lg bg-white p-6 shadow dark:bg-gray-800"
                        >
                            <div class="flex items-center justify-between flex-wrap gap-4">
                                <div>
                                    <div
                                        class="dark:text-themed-primary text-3xl font-bold text-gray-900"
                                    >
                                        Total Tags
                                    </div>
                                    <div
                                        class="text-4xl font-semibold text-purple-600 dark:text-purple-400"
                                    >
                                        {{ stats?.tagsCount || 0 }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <Link
                            :href="notes.index().url"
                            class="flex items-center justify-center rounded-lg bg-blue-500 p-4 shadow transition-colors duration-200 hover:bg-blue-600"
                        >
                            <div
                                class="text-themed-primary text-2xl font-semibold"
                            >
                                Notes
                            </div>
                        </Link>
                        <Link
                            :href="tags.index().url"
                            class="flex items-center justify-center rounded-lg bg-purple-500 p-4 shadow transition-colors duration-200 hover:bg-purple-600"
                        >
                            <div
                                class="text-themed-primary text-2xl font-semibold"
                            >
                                Tags
                            </div>
                        </Link>
                    </div>

                    <!-- Recent Activity -->
                    <div
                        v-if="
                            stats?.recentNotes && stats.recentNotes.length > 0
                        "
                        class="mt-12"
                    >
                        <h3
                            class="dark:text-themed-primary text-xl font-semibold text-gray-900"
                        >
                            Recent Activity
                        </h3>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div
                                v-for="note in stats.recentNotes"
                                :key="note.id"
                                class="rounded-lg bg-white p-4 shadow dark:bg-gray-800"
                            >
                                <div
                                    class="text-lg font-medium text-blue-600 dark:text-blue-400"
                                >
                                    {{ note.name }}
                                </div>
                                <p
                                    class="line-clamp-2 text-sm text-gray-600 dark:text-gray-300"
                                >
                                    {{ note.description || 'No description' }}
                                </p>
                                <div class="mt-2 flex gap-2">
                                    <div
                                        v-for="tag in note.tags"
                                        :key="tag.id"
                                        class="rounded-full px-3 py-1 text-xs font-medium"
                                        :style="{ backgroundColor: tag.color }"
                                    >
                                        {{ tag.name }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        v-else
                        class="mt-12 text-center text-gray-500 dark:text-gray-300"
                    >
                        No recent activity found.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
