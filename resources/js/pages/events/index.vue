<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus, Calendar, MapPin, Clock, Badge } from 'lucide-vue-next';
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

const getPriorityVariant = (priority: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    const variants: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        low: 'secondary',
        normal: 'default',
        high: 'outline',
        urgent: 'destructive',
    };
    return variants[priority] || 'default';
};

const getStatusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    const variants: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        upcoming: 'secondary',
        ongoing: 'default',
        completed: 'outline',
        cancelled: 'destructive',
    };
    return variants[status] || 'secondary';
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
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Events</h1>
                    <p class="text-muted-foreground">
                        Manage your upcoming events and schedule
                    </p>
                </div>
                <Link :href="eventsRoute.create().url">
                    <Button>
                        <Plus class="mr-2 size-4" />
                        Create Event
                    </Button>
                </Link>
            </div>

            <!-- Events Grid -->
            <div v-if="pageProps.events && pageProps.eventsRoute.length > 0" class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="event in pageProps.events"
                    :key="event.id"
                    :href="eventsRoute.show(event.id).url"
                    class="group rounded-xl border border-sidebar-border/70 bg-card p-6 transition-all hover:shadow-md"
                >
                    <div class="space-y-4">
                        <!-- Title & Priority -->
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-semibold group-hover:text-primary transition-colors">
                                {{ event.title }}
                            </h3>
                            <span
                                class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="{
                                    'bg-secondary text-secondary-foreground': getPriorityVariant(event.priority) === 'secondary',
                                    'bg-primary/10 text-primary': getPriorityVariant(event.priority) === 'default',
                                    'bg-destructive/10 text-destructive': getPriorityVariant(event.priority) === 'destructive',
                                    'border border-border': getPriorityVariant(event.priority) === 'outline',
                                }"
                            >
                                {{ event.priority }}
                            </span>
                        </div>

                        <!-- Date -->
                        <div class="flex items-center gap-2 text-sm text-muted-foreground">
                            <Calendar class="size-4" />
                            <span>{{ formatDate(event.date) }}</span>
                            <span v-if="event.end_date" class="text-muted-foreground/60">→</span>
                            <span v-if="event.end_date" class="text-muted-foreground">{{ formatDate(event.end_date) }}</span>
                        </div>

                        <!-- All Day Badge -->
                        <div v-if="event.is_all_day" class="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-1 text-xs">
                            <Clock class="size-3" />
                            All day
                        </div>

                        <!-- Location -->
                        <div v-if="event.location" class="flex items-center gap-2 text-sm text-muted-foreground">
                            <MapPin class="size-4" />
                            <span class="truncate">{{ event.location }}</span>
                        </div>

                        <!-- Description -->
                        <p v-if="event.description" class="text-sm text-muted-foreground line-clamp-2">
                            {{ event.description }}
                        </p>

                        <!-- Tags -->
                        <div v-if="getTagsForEvent(event).length > 0" class="flex flex-wrap gap-2">
                            <span
                                v-for="tag in getTagsForEvent(event)"
                                :key="tag.tag"
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                            >
                                <Badge class="size-3 mr-1" />
                                {{ tag.name }}
                            </span>
                        </div>

                        <!-- Status -->
                        <div
                            class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                            :class="{
                                'bg-secondary text-secondary-foreground': getStatusVariant(event.status) === 'secondary',
                                'bg-primary/10 text-primary': getStatusVariant(event.status) === 'default',
                                'bg-destructive/10 text-destructive': getStatusVariant(event.status) === 'destructive',
                                'border border-border': getStatusVariant(event.status) === 'outline',
                            }"
                        >
                            {{ event.status }}
                        </div>
                    </div>
                </Link>
            </div>

            <!-- Empty State -->
            <div v-else class="flex flex-1 items-center justify-center rounded-xl border border-sidebar-border/70 bg-card p-12">
                <div class="text-center">
                    <Calendar class="mx-auto size-12 text-muted-foreground" />
                    <h3 class="mt-4 text-lg font-semibold">No events yet</h3>
                    <p class="text-muted-foreground">Create events to track your schedule.</p>
                    <Link :href="eventsRoute.create().url">
                        <Button class="mt-4">
                            <Plus class="mr-2 size-4" />
                            Create Event
                        </Button>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
