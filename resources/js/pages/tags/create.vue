<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Palette, Folder } from 'lucide-vue-next';
import tags from '@/routes/tags';

const form = useForm({
    tag: '',
    name: '',
    color: '#3B82F6',
});

const submit = () => {
    form.post(tags.store().url, {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Create Tag" />
    <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
        <!-- Animated Background Blobs -->
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div
                class="gradient-blob blob-1 blob-blue blob-blue-light blob-blue-dark light-blob"
            />
            <div
                class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob"
            />
            <div
                class="gradient-blob blob-3 blob-blue blob-blue-light blob-blue-dark light-blob"
            />
        </div>

        <div class="relative z-10 mx-auto max-w-2xl p-6 sm:p-8">
            <!-- Header -->
            <header class="animate-fade-in mb-6 flex items-center gap-4 py-8">
                <Link :href="tags.index().url" class="shrink-0">
                    <div
                        class="card-themed border-themed hover:bg-themed-hover flex h-12 w-12 items-center justify-center rounded-xl border transition-colors"
                    >
                        <ArrowLeft :size="20" class="text-themed-secondary" />
                    </div>
                </Link>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div
                            class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 opacity-50"
                        />
                        <div
                            class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-500 to-blue-600 shadow-lg shadow-blue-500/30"
                        >
                            <Folder :size="24" class="text-themed-primary" />
                        </div>
                    </div>
                    <div>
                        <h1
                            class="text-themed-primary text-2xl font-black tracking-tight sm:text-3xl"
                        >
                            Create Tag
                        </h1>
                        <p class="text-themed-secondary">
                            Add a new tag to organize your content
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
                    <!-- Tag (ID) -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Tag (ID) *</label
                        >
                        <input
                            v-model="form.tag"
                            type="text"
                            placeholder="e.g., work, personal, ideas"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 font-mono transition-all focus:border-blue-500/50 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            :class="{
                                'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20':
                                    form.errors.tag,
                            }"
                        />
                        <p v-if="form.errors.tag" class="text-sm text-red-400">
                            {{ form.errors.tag }}
                        </p>
                        <p class="text-themed-quaternary text-xs">
                            Unique identifier for the tag (lowercase, no spaces)
                        </p>
                    </div>

                    <!-- Display Name -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Display Name *</label
                        >
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="e.g., Work, Personal, Ideas"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-blue-500/50 focus:ring-2 focus:ring-blue-500/20 focus:outline-none"
                            :class="{
                                'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20':
                                    form.errors.name,
                            }"
                        />
                        <p v-if="form.errors.name" class="text-sm text-red-400">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Color -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Color</label
                        >
                        <div class="flex items-center gap-4">
                            <input
                                v-model="form.color"
                                type="color"
                                class="border-themed bg-themed-input h-12 w-20 cursor-pointer rounded-xl border-2 transition-all focus:border-blue-500/50 focus:outline-none"
                                :class="{
                                    'border-red-500/50': form.errors.color,
                                }"
                            />
                            <div
                                class="bg-themed-input border-themed flex flex-1 items-center gap-3 rounded-xl border px-4 py-3"
                            >
                                <div
                                    class="border-themed h-10 w-10 rounded-xl border-2"
                                    :style="{ backgroundColor: form.color }"
                                ></div>
                                <span
                                    class="text-themed-secondary font-mono text-sm"
                                    >{{ form.color }}</span
                                >
                            </div>
                        </div>
                        <p
                            v-if="form.errors.color"
                            class="text-sm text-red-400"
                        >
                            {{ form.errors.color }}
                        </p>
                    </div>

                    <!-- Color Preview -->
                    <div
                        class="bg-themed-input border-themed rounded-xl border p-4"
                    >
                        <div class="flex items-center gap-3">
                            <Palette
                                :size="20"
                                class="text-themed-quaternary"
                            />
                            <span class="text-themed-secondary text-sm"
                                >Preview:</span
                            >
                            <div
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2"
                                :style="{
                                    backgroundColor: form.color + '20',
                                    border: `1px solid ${form.color}40`,
                                }"
                            >
                                <Palette
                                    :size="14"
                                    :style="{ color: form.color }"
                                />
                                <span
                                    class="text-sm font-medium"
                                    :style="{ color: form.color }"
                                    >{{ form.name || 'Tag Name' }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div
                        class="border-themed flex items-center justify-end gap-3 border-t pt-4"
                    >
                        <Link :href="tags.index().url">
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
                            class="text-themed-primary flex items-center gap-2 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 px-6 py-2.5 font-semibold transition-all hover:-translate-y-0.5 hover:shadow-xl hover:shadow-blue-500/30 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Save :size="16" />
                            {{ form.processing ? 'Creating...' : 'Create Tag' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
