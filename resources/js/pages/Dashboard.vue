<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Folder, Calendar } from 'lucide-vue-next';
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
        }>;
    };
}>();
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Welcome Section -->
            <div>
                <h1 class="text-3xl font-bold tracking-tight">
                    Welcome to {{ appName }}
                </h1>
                <p class="text-muted-foreground">
                    Manage your notes, tags, and events in one place.
                </p>
            </div>

            <!-- Stats Cards -->
            <div class="grid gap-4 md:grid-cols-3">
                <Link :href="notes.index().url">
                    <div class="rounded-xl border border-sidebar-border/70 bg-card p-6 transition-colors hover:bg-accent">
                        <div class="flex items-center gap-4">
                            <div class="flex size-12 items-center justify-center rounded-lg bg-primary/10">
                                <BookOpen class="size-6 text-primary" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Total Notes</p>
                                <p class="text-2xl font-bold">{{ stats?.notes_count ?? 0 }}</p>
                            </div>
                        </div>
                    </div>
                </Link>

                <Link :href="tags.index().url">
                    <div class="rounded-xl border border-sidebar-border/70 bg-card p-6 transition-colors hover:bg-accent">
                        <div class="flex items-center gap-4">
                            <div class="flex size-12 items-center justify-center rounded-lg bg-primary/10">
                                <Folder class="size-6 text-primary" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Total Tags</p>
                                <p class="text-2xl font-bold">{{ stats?.tags_count ?? 0 }}</p>
                            </div>
                        </div>
                    </div>
                </Link>

                <Link :href="events.index().url">
                    <div class="rounded-xl border border-sidebar-border/70 bg-card p-6 transition-colors hover:bg-accent">
                        <div class="flex items-center gap-4">
                            <div class="flex size-12 items-center justify-center rounded-lg bg-primary/10">
                                <Calendar class="size-6 text-primary" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-muted-foreground">Total Events</p>
                                <p class="text-2xl font-bold">{{ stats?.events_count ?? 0 }}</p>
                            </div>
                        </div>
                    </div>
                </Link>
            </div>

            <!-- Recent Notes -->
            <div v-if="stats?.recent_notes && stats.recent_notes.length > 0" class="rounded-xl border border-sidebar-border/70 bg-card p-6">
                <h2 class="mb-4 text-xl font-semibold">Recent Notes</h2>
                <div class="space-y-2">
                    <Link
                        v-for="note in stats.recent_notes"
                        :key="note.id"
                        :href="notes.show(note.id).url"
                        class="block rounded-lg p-3 transition-colors hover:bg-accent"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-medium">{{ note.name }}</span>
                            <span class="text-sm text-muted-foreground">
                                {{ new Date(note.updated_at).toLocaleDateString() }}
                            </span>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- Empty State -->
            <div v-else class="flex flex-1 items-center justify-center rounded-xl border border-sidebar-border/70 bg-card p-12">
                <div class="text-center">
                    <BookOpen class="mx-auto size-12 text-muted-foreground" />
                    <h3 class="mt-4 text-lg font-semibold">No notes yet</h3>
                    <p class="text-muted-foreground">Get started by creating your first note.</p>
                    <Link
                        :href="notes.create().url"
                        class="mt-4 inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Create Note
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
