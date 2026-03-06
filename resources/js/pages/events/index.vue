<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Calendar, MapPin, Clock, Tag as TagIcon } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import eventsRoute from '@/routes/events';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Events',
        href: eventsRoute.index().url,
    },
];

const pageProps = defineProps<{
    events: Array<{
        id: string;
        title: string;
        description: string | null;
        date: string;
        end_date: string | null;
        is_all_day: boolean;
        priority: string;
        status: string;
        location: string | null;
        color: string | null;
        tags: Array<{
            tag: string;
            name: string;
            color: string;
        }>;
    }>;
}>();

const getTagsForEvent = (event: any) => {
    return event.tags ?? [];
};

const getPriorityBadge = (priority: string) => {
    const badges = {
        low: 'bg-green-500/10 text-green-400 border-green-500/20',
        normal: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
        high: 'bg-orange-500/10 text-orange-400 border-orange-500/20',
        urgent: 'bg-red-500/10 text-red-400 border-red-500/20',
    };
    return badges[priority] || badges.normal;
};

const getStatusBadge = (status: string) => {
    const badges = {
        upcoming: 'bg-themed-hover text-themed-secondary border-white/10',
        ongoing: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
        completed: 'bg-green-500/10 text-green-400 border-green-500/20',
        cancelled: 'bg-red-500/10 text-red-400 border-red-500/20',
    };
    return badges[status] || badges.upcoming;
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};
</script>

<template>
    <Head title="Events" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
                <div class="gradient-blob blob-2 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
                <div class="gradient-blob blob-3 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-6xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center justify-between py-8 mb-6 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 opacity-50 animate-pulse" />
                            <div class="relative w-16 h-16 flex items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                                <Calendar :size="28" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-themed-primary">Events</h1>
                            <p class="text-themed-secondary">Manage your upcoming events and schedule</p>
                        </div>
                    </div>
                    <Link :href="eventsRoute.create().url">
                        <Button class="bg-gradient-to-br from-purple-500 to-purple-600 hover:shadow-xl hover:shadow-purple-500/30 text-themed-primary border-0">
                            <Plus class="mr-2 size-4" />
                            Create Event
                        </Button>
                    </Link>
                </header>

                <!-- Events Grid -->
                <div v-if="pageProps.events && pageProps.events.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 animate-fade-in" style="--delay: 0.1s">
                    <Link
                        v-for="event in pageProps.events"
                        :key="event.id"
                        :href="eventsRoute.show(event.id).url"
                        class="group rounded-2xl card-themed backdrop-blur-xl p-6 transition-all duration-300 hover:bg-themed-hover hover:border-themed hover:-translate-y-0.5"
                    >
                        <div class="space-y-4">
                            <!-- Title & Priority -->
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-semibold text-themed-primary group-hover:text-purple-400 transition-colors">
                                    {{ event.title }}
                                </h3>
                                <span
                                    class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium border"
                                    :class="getPriorityBadge(event.priority)"
                                >
                                    {{ event.priority }}
                                </span>
                            </div>

                            <!-- Date -->
                            <div class="flex items-center gap-2 text-sm text-themed-tertiary">
                                <Calendar :size="14" />
                                <span>{{ formatDate(event.date) }}</span>
                                <span v-if="event.end_date" class="text-themed-quaternary">→</span>
                                <span v-if="event.end_date" class="text-themed-quaternary">{{ formatDate(event.end_date) }}</span>
                            </div>

                            <!-- All Day Badge -->
                            <div v-if="event.is_all_day" class="inline-flex items-center gap-1 rounded-lg bg-themed-input border border-themed px-2 py-1 text-xs text-themed-secondary">
                                <Clock :size="12" />
                                All day
                            </div>

                            <!-- Location -->
                            <div v-if="event.location" class="flex items-center gap-2 text-sm text-themed-tertiary">
                                <MapPin :size="14" />
                                <span class="truncate">{{ event.location }}</span>
                            </div>

                            <!-- Description -->
                            <p v-if="event.description" class="text-sm text-themed-tertiary line-clamp-2">
                                {{ event.description }}
                            </p>

                            <!-- Tags -->
                            <div v-if="getTagsForEvent(event).length > 0" class="flex flex-wrap gap-2">
                                <span
                                    v-for="tag in getTagsForEvent(event)"
                                    :key="tag.tag"
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-medium"
                                    :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                                >
                                    <TagIcon :size="10" />
                                    {{ tag.name }}
                                </span>
                            </div>

                            <!-- Status -->
                            <div
                                class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium border"
                                :class="getStatusBadge(event.status)"
                            >
                                {{ event.status }}
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center p-12 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                    <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mb-4">
                        <Calendar :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-xl font-bold text-themed-primary mb-2">No events yet</h3>
                    <p class="text-themed-tertiary mb-6">Create events to track your schedule</p>
                    <Link :href="eventsRoute.create().url">
                        <Button class="bg-gradient-to-br from-purple-500 to-purple-600 hover:shadow-xl hover:shadow-purple-500/30 text-themed-primary border-0">
                            <Plus class="mr-2 size-4" />
                            Create Event
                        </Button>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
