<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Folder, Calendar, ArrowRight, Star, Ghost } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import events from '@/routes/events';
import notes from '@/routes/notes';
import tags from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

// Use runtime app name from shared props (config('app.name'))
const appName = usePage().props.name as string || import.meta.env.VITE_APP_NAME || 'Laravel';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

defineProps<{
    stats?: {
        notes_count: number;
        tags_count: number;
        events_count: number;
        recent_notes: Array<{
            id: string;
            name: string;
            updated_at: string;
            is_favorite?: boolean;
        }>;
    };
}>();
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
                <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-3 blob-purple blob-purple-light blob-purple-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-6xl mx-auto p-6 sm:p-8">
                <!-- Hero Header -->
                <header class="flex items-center gap-4 py-8 mb-8 animate-fade-in">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] opacity-50 animate-pulse" />
                        <div class="relative w-16 h-16 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] shadow-lg shadow-[#FFD700]/30">
                            <Ghost :size="28" class="text-themed-primary" />
                        </div>
                    </div>
                    <div class="flex-1">
                        <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-themed-primary">
                            Welcome to {{ appName }}
                        </h1>
                        <p class="mt-1 text-themed-secondary">Manage your notes, tags, and events in one place</p>
                    </div>
                </header>

                <!-- Stats Cards -->
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 mb-8 animate-fade-in" style="--delay: 0.1s">
                    <Link :href="notes.index().url">
                        <div class="p-6 rounded-2xl card-themed backdrop-blur-xl hover:bg-themed-hover hover:border-themed transition-all duration-300 -translate-y-0 hover:-translate-y-0.5 group cursor-pointer">
                            <div class="flex items-center gap-4">
                                <div class="w-14 h-14 flex items-center justify-center rounded-xl bg-gradient-to-br from-[#FFD700]/20 to-[#EAB308]/20 border border-[#FFD700]/30">
                                    <BookOpen :size="24" class="text-[#FFD700]" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-themed-secondary">Total Notes</p>
                                    <p class="text-3xl font-bold text-themed-primary">{{ stats?.notes_count ?? 0 }}</p>
                                </div>
                                <ArrowRight :size="20" class="text-themed-quaternary group-hover:text-[#FFD700] transition-colors" />
                            </div>
                        </div>
                    </Link>

                    <Link :href="tags.index().url">
                        <div class="p-6 rounded-2xl card-themed backdrop-blur-xl hover:bg-themed-hover hover:border-themed transition-all duration-300 -translate-y-0 hover:-translate-y-0.5 group cursor-pointer">
                            <div class="flex items-center gap-4">
                                <div class="w-14 h-14 flex items-center justify-center rounded-xl bg-gradient-to-br from-blue-500/20 to-blue-600/20 border border-blue-500/30">
                                    <Folder :size="24" class="text-blue-400" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-themed-secondary">Total Tags</p>
                                    <p class="text-3xl font-bold text-themed-primary">{{ stats?.tags_count ?? 0 }}</p>
                                </div>
                                <ArrowRight :size="20" class="text-themed-quaternary group-hover:text-blue-400 transition-colors" />
                            </div>
                        </div>
                    </Link>

                    <Link :href="events.index().url">
                        <div class="p-6 rounded-2xl card-themed backdrop-blur-xl hover:bg-themed-hover hover:border-themed transition-all duration-300 -translate-y-0 hover:-translate-y-0.5 group cursor-pointer">
                            <div class="flex items-center gap-4">
                                <div class="w-14 h-14 flex items-center justify-center rounded-xl bg-gradient-to-br from-purple-500/20 to-purple-600/20 border border-purple-500/30">
                                    <Calendar :size="24" class="text-purple-400" />
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-themed-secondary">Total Events</p>
                                    <p class="text-3xl font-bold text-themed-primary">{{ stats?.events_count ?? 0 }}</p>
                                </div>
                                <ArrowRight :size="20" class="text-themed-quaternary group-hover:text-purple-400 transition-colors" />
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Recent Notes -->
                <div v-if="stats?.recent_notes && stats.recent_notes.length > 0" class="p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.2s">
                    <div class="flex items-center gap-2 mb-4">
                        <BookOpen class="w-5 h-5 text-[#FFD700]" />
                        <h2 class="text-xl font-bold text-themed-primary">Recent Notes</h2>
                    </div>
                    <div class="space-y-2">
                        <Link
                            v-for="note in stats.recent_notes"
                            :key="note.id"
                            :href="notes.show(note.id).url"
                            class="block rounded-xl p-4 transition-all duration-200 bg-themed-input border border-themed hover:bg-themed-hover hover:border-themed hover:-translate-y-0.5 group"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 flex items-center justify-center rounded-lg bg-[#FFD700]/10 border border-[#FFD700]/20">
                                        <BookOpen :size="16" class="text-[#FFD700]" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-medium text-themed-primary truncate">{{ note.name }}</span>
                                            <Star v-if="note.is_favorite" :size="14" class="fill-yellow-500 text-yellow-500 shrink-0" />
                                        </div>
                                    </div>
                                </div>
                                <span class="text-sm text-themed-tertiary whitespace-nowrap">
                                    {{ new Date(note.updated_at).toLocaleDateString() }}
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center p-12 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.2s">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mb-4">
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-xl font-bold text-themed-primary mb-2">No notes yet</h3>
                    <p class="text-themed-tertiary mb-6">Get started by creating your first note</p>
                    <Link
                        :href="notes.create().url"
                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-semibold text-themed-primary bg-gradient-to-br from-[#FFD700] to-[#EAB308] hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#FFD700]/30 transition-all duration-300"
                    >
                        <BookOpen :size="18" />
                        Create Note
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
