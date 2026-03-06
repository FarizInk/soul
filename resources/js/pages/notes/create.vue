<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Save, X, Globe, Lock, Star, BookOpen } from 'lucide-vue-next'
import notes from '@/routes/notes'

const form = useForm({
    name: '',
    link: '',
    description: '',
    is_public: true,
    is_favorite: false,
    tag_ids: [] as string[],
})

const submit = () => {
    form.post(notes.store().url, {
        onSuccess: () => form.reset(),
    })
}
</script>

<template>
    <Head title="Create Note - Soul" />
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
                <Link :href="notes.index().url" class="shrink-0">
                    <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                        <ArrowLeft :size="20" class="text-themed-secondary" />
                    </div>
                </Link>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] opacity-50 animate-pulse" />
                        <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] shadow-lg shadow-[#FFD700]/30">
                            <BookOpen :size="24" class="text-themed-primary" />
                        </div>
                    </div>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">Create Note</h1>
                        <p class="text-themed-secondary">Add a new note to your collection</p>
                    </div>
                </div>
            </header>

            <!-- Form Card -->
            <form @submit.prevent="submit" class="p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                <div class="space-y-6">
                    <!-- Name -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Name *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Enter note name"
                            class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-[#FFD700]/50 focus:ring-2 focus:ring-[#FFD700]/20 transition-all"
                            :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.name }"
                        />
                        <p v-if="form.errors.name" class="text-sm text-red-400">{{ form.errors.name }}</p>
                    </div>

                    <!-- Link -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Link (URL)</label>
                        <input
                            v-model="form.link"
                            type="url"
                            placeholder="https://example.com"
                            class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-[#FFD700]/50 focus:ring-2 focus:ring-[#FFD700]/20 transition-all"
                            :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.link }"
                        />
                        <p v-if="form.errors.link" class="text-sm text-red-400">{{ form.errors.link }}</p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Description</label>
                        <textarea
                            v-model="form.description"
                            rows="6"
                            placeholder="Enter note description (HTML supported)"
                            class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-[#FFD700]/50 focus:ring-2 focus:ring-[#FFD700]/20 transition-all resize-y"
                            :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.description }"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                        <p class="text-xs text-themed-quaternary">HTML tags are supported for formatting</p>
                    </div>

                    <!-- Toggles -->
                    <div class="flex flex-wrap gap-4">
                        <button
                            type="button"
                            @click="form.is_public = !form.is_public"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl border transition-all duration-200"
                            :class="form.is_public
                                ? 'bg-[#FFD700]/10 border-[#FFD700]/30 text-[#FFD700]'
                                : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                        >
                            <Globe v-if="form.is_public" :size="18" />
                            <Lock v-else :size="18" />
                            <span class="text-sm font-medium">{{ form.is_public ? 'Public' : 'Private' }}</span>
                        </button>

                        <button
                            type="button"
                            @click="form.is_favorite = !form.is_favorite"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl border transition-all duration-200"
                            :class="form.is_favorite
                                ? 'bg-yellow-500/10 border-yellow-500/30 text-yellow-500'
                                : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                        >
                            <Star :size="18" :class="form.is_favorite ? 'fill-yellow-500' : ''" />
                            <span class="text-sm font-medium">{{ form.is_favorite ? 'Favorite' : 'Not Favorite' }}</span>
                        </button>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-themed">
                        <Link :href="notes.index().url">
                            <button type="button" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-themed-input border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                                <X :size="16" />
                                Cancel
                            </button>
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex items-center gap-2 px-6 py-2.5 rounded-xl font-semibold bg-gradient-to-br from-[#FFD700] to-[#EAB308] text-themed-primary hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#FFD700]/30 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                        >
                            <Save :size="16" />
                            {{ form.processing ? 'Creating...' : 'Create Note' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
