<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Save, Calendar, MapPin, Clock, Palette } from 'lucide-vue-next'
import events from '@/routes/events'

const form = useForm({
    title: '',
    description: '',
    date: '',
    end_date: '',
    location: '',
    is_all_day: false,
    priority: 'normal',
    status: 'upcoming',
    color: '#FFD700',
    reminder_at: '',
    reminder_type: '',
    every: '',
    tag_ids: [] as string[],
})

const priorities = ['low', 'normal', 'high', 'urgent']
const statuses = ['upcoming', 'ongoing', 'completed', 'cancelled']
const recurrences = ['daily', 'weekly', 'monthly', 'yearly', 'weekdays', 'weekends']
const reminderTypes = ['email', 'push', 'notification']

const submit = () => {
    form.post(events.store().url, {
        onSuccess: () => form.reset(),
    })
}
</script>

<template>
    <Head title="Create Event - Soul" />
    <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="gradient-blob blob-1 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
            <div class="gradient-blob blob-2 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
            <div class="gradient-blob blob-3 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
        </div>

        <div class="relative z-10 max-w-3xl mx-auto p-6 sm:p-8">
            <!-- Header -->
            <header class="flex items-center gap-4 py-8 mb-6 animate-fade-in">
                <Link :href="events.index().url" class="shrink-0">
                    <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                        <ArrowLeft :size="20" class="text-themed-secondary" />
                    </div>
                </Link>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 opacity-50 animate-pulse" />
                        <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl bg-gradient-to-br from-purple-500 to-purple-600 shadow-lg shadow-purple-500/30">
                            <Calendar :size="24" class="text-themed-primary" />
                        </div>
                    </div>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">Create Event</h1>
                        <p class="text-themed-secondary">Add a new event to your schedule</p>
                    </div>
                </div>
            </header>

            <!-- Form Card -->
            <form @submit.prevent="submit" class="p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                <div class="space-y-5">
                    <!-- Title -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Title *</label>
                        <input
                            v-model="form.title"
                            type="text"
                            placeholder="Enter event title"
                            class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            :class="{ 'border-red-500/50': form.errors.title }"
                        />
                        <p v-if="form.errors.title" class="text-sm text-red-400">{{ form.errors.title }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Description</label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Enter event description"
                            class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all resize-y"
                            :class="{ 'border-red-500/50': form.errors.description }"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                    </div>

                    <!-- Date Fields -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Start Date *</label>
                            <input
                                v-model="form.date"
                                type="datetime-local"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                                :class="{ 'border-red-500/50': form.errors.date }"
                            />
                            <p v-if="form.errors.date" class="text-sm text-red-400">{{ form.errors.date }}</p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">End Date</label>
                            <input
                                v-model="form.end_date"
                                type="datetime-local"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                                :class="{ 'border-red-500/50': form.errors.end_date }"
                            />
                            <p v-if="form.errors.end_date" class="text-sm text-red-400">{{ form.errors.end_date }}</p>
                        </div>
                    </div>

                    <!-- Location & Color -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Location</label>
                            <div class="relative">
                                <MapPin :size="16" class="absolute left-4 top-1/2 -translate-y-1/2 text-themed-quaternary pointer-events-none" />
                                <input
                                    v-model="form.location"
                                    type="text"
                                    placeholder="Event location"
                                    class="w-full pl-11 pr-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                                    :class="{ 'border-red-500/50': form.errors.location }"
                                />
                            </div>
                            <p v-if="form.errors.location" class="text-sm text-red-400">{{ form.errors.location }}</p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Color</label>
                            <div class="flex items-center gap-3">
                                <input
                                    v-model="form.color"
                                    type="color"
                                    class="w-20 h-11 rounded-xl border-2 border-themed cursor-pointer bg-themed-input focus:outline-none focus:border-purple-500/50 transition-all"
                                    :class="{ 'border-red-500/50': form.errors.color }"
                                />
                                <div class="flex-1 flex items-center gap-2 px-3 py-2.5 rounded-xl bg-themed-input border border-themed">
                                    <div class="w-8 h-8 rounded-lg border border-white/10" :style="{ backgroundColor: form.color }"></div>
                                    <span class="font-mono text-sm text-themed-secondary">{{ form.color }}</span>
                                </div>
                            </div>
                            <p v-if="form.errors.color" class="text-sm text-red-400">{{ form.errors.color }}</p>
                        </div>
                    </div>

                    <!-- Priority & Status -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Priority</label>
                            <select
                                v-model="form.priority"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            >
                                <option v-for="p in priorities" :key="p" :value="p" class="bg-[#121212]">{{ p }}</option>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Status</label>
                            <select
                                v-model="form.status"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            >
                                <option v-for="s in statuses" :key="s" :value="s" class="bg-[#121212]">{{ s }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Recurrence & Reminder Type -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Recurrence</label>
                            <select
                                v-model="form.every"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            >
                                <option value="" class="bg-[#121212]">None</option>
                                <option v-for="r in recurrences" :key="r" :value="r" class="bg-[#121212]">{{ r }}</option>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Reminder Type</label>
                            <select
                                v-model="form.reminder_type"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                            >
                                <option value="" class="bg-[#121212]">None</option>
                                <option v-for="rt in reminderTypes" :key="rt" :value="rt" class="bg-[#121212]">{{ rt }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Reminder & All Day -->
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium text-themed-primary">Reminder At</label>
                            <input
                                v-model="form.reminder_at"
                                type="datetime-local"
                                class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary focus:outline-none focus:border-purple-500/50 focus:ring-2 focus:ring-purple-500/20 transition-all"
                                :class="{ 'border-red-500/50': form.errors.reminder_at }"
                            />
                            <p v-if="form.errors.reminder_at" class="text-sm text-red-400">{{ form.errors.reminder_at }}</p>
                        </div>

                        <div class="flex items-end">
                            <button
                                type="button"
                                @click="form.is_all_day = !form.is_all_day"
                                class="w-full flex items-center justify-center gap-3 px-4 py-3 rounded-xl border transition-all duration-200"
                                :class="form.is_all_day
                                    ? 'bg-purple-500/10 border-purple-500/30 text-purple-400'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                            >
                                <Clock :size="18" />
                                <span class="text-sm font-medium">{{ form.is_all_day ? 'All Day Event' : 'Not All Day' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-themed">
                        <Link :href="events.index().url">
                            <button type="button" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-themed-input border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                                Cancel
                            </button>
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex items-center gap-2 px-6 py-2.5 rounded-xl font-semibold bg-gradient-to-br from-purple-500 to-purple-600 text-themed-primary hover:-translate-y-0.5 hover:shadow-xl hover:shadow-purple-500/30 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                        >
                            <Save :size="16" />
                            {{ form.processing ? 'Creating...' : 'Create Event' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
