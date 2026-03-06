<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ArrowLeft, Edit, Trash2, Calendar, Clock, MapPin, Info, Tag as TagIcon, Repeat, Bell } from 'lucide-vue-next'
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

const getPriorityBadge = (priority: string) => {
    const badges = {
        low: 'bg-green-500/10 text-green-400 border-green-500/20',
        normal: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
        high: 'bg-orange-500/10 text-orange-400 border-orange-500/20',
        urgent: 'bg-red-500/10 text-red-400 border-red-500/20',
    }
    return badges[priority] || badges.normal
}

const getStatusBadge = (status: string) => {
    const badges = {
        upcoming: 'bg-themed-hover text-themed-secondary border-white/10',
        ongoing: 'bg-blue-500/10 text-blue-400 border-blue-500/20',
        completed: 'bg-green-500/10 text-green-400 border-green-500/20',
        cancelled: 'bg-red-500/10 text-red-400 border-red-500/20',
    }
    return badges[status] || badges.upcoming
}
</script>

<template>
    <Head :title="`${pageProps.event.title} - Event - Soul`" />
    <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="gradient-blob blob-1 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
            <div class="gradient-blob blob-2 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
            <div class="gradient-blob blob-3 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
        </div>

        <div class="relative z-10 max-w-4xl mx-auto p-6 sm:p-8">
            <!-- Header -->
            <header class="flex items-center justify-between py-8 mb-6 animate-fade-in">
                <div class="flex items-center gap-4">
                    <Link :href="events.index().url">
                        <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                            <ArrowLeft :size="20" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl opacity-50 animate-pulse" :style="{ backgroundColor: pageProps.event.color || '#FFD700' }" />
                            <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl shadow-lg" :style="{ backgroundColor: pageProps.event.color || '#FFD700' }">
                                <Calendar :size="24" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">{{ pageProps.event.title }}</h1>
                            <div class="flex items-center gap-2 mt-1">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium border"
                                    :class="getPriorityBadge(pageProps.event.priority)"
                                >
                                    {{ pageProps.event.priority }}
                                </span>
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium border"
                                    :class="getStatusBadge(pageProps.event.status)"
                                >
                                    {{ pageProps.event.status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Link :href="events.edit(pageProps.event.id).url">
                        <button class="flex items-center gap-2 px-4 py-2.5 rounded-xl card-themed border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                            <Edit :size="16" />
                            Edit
                        </button>
                    </Link>
                    <button @click="deleteEvent" class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-500/5 border border-red-500/10 text-red-400 hover:bg-red-500/10 hover:text-red-300 transition-all">
                        <Trash2 :size="16" />
                        Delete
                    </button>
                </div>
            </header>

            <!-- Tags -->
            <div v-if="getTagsForEvent(pageProps.event).length > 0" class="flex flex-wrap gap-2 mb-6 animate-fade-in" style="--delay: 0.05s">
                <div v-for="tag in getTagsForEvent(pageProps.event)" :key="tag.tag"
                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium border"
                    :style="{ backgroundColor: tag.color + '20', color: tag.color, borderColor: tag.color + '40' }">
                    <TagIcon :size="12" />
                    {{ tag.name }}
                </div>
            </div>

            <!-- Main Content -->
            <div class="grid gap-6 lg:grid-cols-3 animate-fade-in" style="--delay: 0.1s">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Date & Time -->
                    <div class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                        <div class="flex items-center gap-2 mb-4">
                            <Clock :size="18" class="text-purple-400" />
                            <h2 class="text-lg font-semibold text-themed-primary">Date & Time</h2>
                        </div>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3 text-themed-primary">
                                <Calendar :size="18" class="text-themed-quaternary" />
                                <span class="text-lg">{{ new Date(pageProps.event.date).toLocaleString() }}</span>
                            </div>
                            <div v-if="pageProps.event.end_date" class="flex items-center gap-3 text-themed-secondary">
                                <span class="w-[18px]"></span>
                                <span>→ {{ new Date(pageProps.event.end_date).toLocaleString() }}</span>
                            </div>
                            <div v-if="pageProps.event.is_all_day" class="inline-flex items-center gap-1.5 rounded-lg bg-purple-500/10 border border-purple-500/20 px-3 py-1.5 text-sm text-purple-400">
                                <Clock :size="14" />
                                All day event
                            </div>
                        </div>
                    </div>

                    <!-- Location -->
                    <div v-if="pageProps.event.location" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                        <div class="flex items-center gap-2 mb-4">
                            <MapPin :size="18" class="text-red-400" />
                            <h2 class="text-lg font-semibold text-themed-primary">Location</h2>
                        </div>
                        <div class="flex items-center gap-3 text-themed-primary">
                            <MapPin :size="20" class="text-themed-quaternary" />
                            <span>{{ pageProps.event.location }}</span>
                        </div>
                    </div>

                    <!-- Description -->
                    <div v-if="pageProps.event.description" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                        <div class="flex items-center gap-2 mb-4">
                            <Info :size="18" class="text-blue-400" />
                            <h2 class="text-lg font-semibold text-themed-primary">Description</h2>
                        </div>
                        <p class="text-themed-primary/70 whitespace-pre-wrap">{{ pageProps.event.description }}</p>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-6">
                    <!-- Recurrence -->
                    <div v-if="pageProps.event.every" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                        <div class="flex items-center gap-2 mb-4">
                            <Repeat :size="18" class="text-green-400" />
                            <h2 class="text-lg font-semibold text-themed-primary">Recurrence</h2>
                        </div>
                        <div class="inline-flex items-center gap-1.5 rounded-lg bg-green-500/10 border border-green-500/20 px-3 py-1.5 text-sm text-green-400">
                            <Repeat :size="14" />
                            <span class="capitalize">{{ pageProps.event.every }}</span>
                        </div>
                    </div>

                    <!-- Reminder -->
                    <div v-if="pageProps.event.reminder_at" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                        <div class="flex items-center gap-2 mb-4">
                            <Bell :size="18" class="text-yellow-400" />
                            <h2 class="text-lg font-semibold text-themed-primary">Reminder</h2>
                        </div>
                        <div class="space-y-2">
                            <p class="text-themed-primary">{{ new Date(pageProps.event.reminder_at).toLocaleString() }}</p>
                            <span v-if="pageProps.event.reminder_type" class="inline-flex items-center gap-1.5 rounded-lg bg-yellow-500/10 border border-yellow-500/20 px-2 py-1 text-xs text-yellow-400">
                                <Bell :size="10" />
                                {{ pageProps.event.reminder_type }}
                            </span>
                        </div>
                    </div>

                    <!-- Color -->
                    <div v-if="pageProps.event.color" class="p-6 rounded-2xl card-themed backdrop-blur-xl">
                        <div class="flex items-center gap-2 mb-4">
                            <div class="w-5 h-5 rounded-full border-2 border-white/10" :style="{ backgroundColor: pageProps.event.color }"></div>
                            <h2 class="text-lg font-semibold text-themed-primary">Event Color</h2>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl border-2 border-white/10" :style="{ backgroundColor: pageProps.event.color }"></div>
                            <span class="font-mono text-sm text-themed-secondary">{{ pageProps.event.color }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Back Button -->
            <div class="mt-8 animate-fade-in" style="--delay: 0.15s">
                <Link :href="events.index().url">
                    <button class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl card-themed border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                        <ArrowLeft :size="16" />
                        Back to Events
                    </button>
                </Link>
            </div>
        </div>
    </div>
</template>
