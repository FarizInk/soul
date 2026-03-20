<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Save,
    X,
    Globe,
    Lock,
    Star,
    BookOpen,
} from 'lucide-vue-next';
import notes from '@/routes/notes';

const form = useForm({
    name: '',
    link: '',
    description: '',
    is_public: true,
    is_favorite: false,
    tag_ids: [] as string[],
});

const submit = () => {
    form.post(notes.store().url, {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Create Note" />
    <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
        <!-- Animated Background Blobs -->
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div
                class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob"
            />
            <div
                class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob"
            />
            <div
                class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob"
            />
        </div>

        <div class="relative z-10 mx-auto max-w-3xl p-6 sm:p-8">
            <!-- Header -->
            <header class="animate-fade-in mb-6 flex items-center gap-4 py-8">
                <Link :href="notes.index().url" class="shrink-0">
                    <div
                        class="card-themed border-themed hover:bg-themed-hover flex h-12 w-12 items-center justify-center rounded-xl border transition-colors"
                    >
                        <ArrowLeft :size="20" class="text-themed-secondary" />
                    </div>
                </Link>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div
                            class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                        />
                        <div
                            class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30"
                        >
                            <BookOpen :size="24" class="text-themed-primary" />
                        </div>
                    </div>
                    <div>
                        <h1
                            class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl"
                        >
                            Create Note
                        </h1>
                        <p class="text-themed-secondary">
                            Add a new note to your collection
                        </p>
                    </div>
                </div>
            </header>

            <!-- Form Card -->
            <form
                @submit.prevent="submit"
                class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl"
                style="--delay: 0.1s"
            >
                <div class="space-y-6">
                    <!-- Name -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Name *</label
                        >
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Enter note name"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                            :class="{
                                'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20':
                                    form.errors.name,
                            }"
                        />
                        <p v-if="form.errors.name" class="text-sm text-red-400">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Link -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Link (URL)</label
                        >
                        <input
                            v-model="form.link"
                            type="url"
                            placeholder="https://example.com"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                            :class="{
                                'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20':
                                    form.errors.link,
                            }"
                        />
                        <p v-if="form.errors.link" class="text-sm text-red-400">
                            {{ form.errors.link }}
                        </p>
                    </div>

                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Description</label
                        >
                        <textarea
                            v-model="form.description"
                            rows="6"
                            placeholder="Enter note description (HTML supported)"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full resize-y rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                            :class="{
                                'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20':
                                    form.errors.description,
                            }"
                        ></textarea>
                        <p
                            v-if="form.errors.description"
                            class="text-sm text-red-400"
                        >
                            {{ form.errors.description }}
                        </p>
                        <p class="text-themed-quaternary text-xs">
                            HTML tags are supported for formatting
                        </p>
                    </div>

                    <!-- Toggles -->
                    <div class="flex flex-wrap gap-4">
                        <button
                            type="button"
                            @click="form.is_public = !form.is_public"
                            class="flex items-center gap-3 rounded-xl border px-4 py-3 transition-all duration-200"
                            :class="
                                form.is_public
                                    ? 'border-[#A855F7]/30 bg-[#A855F7]/10 text-[#A855F7]'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'
                            "
                        >
                            <Globe v-if="form.is_public" :size="18" />
                            <Lock v-else :size="18" />
                            <span class="text-sm font-medium">{{
                                form.is_public ? 'Public' : 'Private'
                            }}</span>
                        </button>

                        <button
                            type="button"
                            @click="form.is_favorite = !form.is_favorite"
                            class="flex items-center gap-3 rounded-xl border px-4 py-3 transition-all duration-200"
                            :class="
                                form.is_favorite
                                    ? 'border-purple-500/30 bg-purple-500/10 text-purple-500'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'
                            "
                        >
                            <Star
                                :size="18"
                                :class="
                                    form.is_favorite ? 'fill-purple-500' : ''
                                "
                            />
                            <span class="text-sm font-medium">{{
                                form.is_favorite ? 'Favorite' : 'Not Favorite'
                            }}</span>
                        </button>
                    </div>

                    <!-- Actions -->
                    <div
                        class="border-themed flex items-center justify-end gap-3 border-t pt-4"
                    >
                        <Link :href="notes.index().url">
                            <button
                                type="button"
                                class="bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary flex items-center gap-2 rounded-xl border px-5 py-2.5 transition-all"
                            >
                                <X :size="16" />
                                Cancel
                            </button>
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex items-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-6 py-2.5 font-semibold text-white transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Save :size="16" />
                            {{
                                form.processing ? 'Creating...' : 'Create Note'
                            }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
