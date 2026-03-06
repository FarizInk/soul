<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import { ArrowLeft, Save, X, Palette, Folder } from 'lucide-vue-next'
import tags from '@/routes/tags'

const pageProps = defineProps<{
    tag: {
        tag: string
        name: string
        color: string
    }
}>()

const form = useForm({
    name: pageProps.tag.name,
    color: pageProps.tag.color,
})

const submit = () => {
    form.put(tags.update(pageProps.tag.tag).url, {
        onSuccess: () => router.visit(tags.show(pageProps.tag.tag).url),
    })
}
</script>

<template>
    <Head :title="`${pageProps.tag.name} - Edit Tag - Soul`" />
    <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
        <!-- Animated Background Blobs -->
        <div class="fixed inset-0 overflow-hidden pointer-events-none">
            <div class="gradient-blob blob-1 blob-blue blob-blue-light blob-blue-dark light-blob" />
            <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
            <div class="gradient-blob blob-3 blob-blue blob-blue-light blob-blue-dark light-blob" />
        </div>

        <div class="relative z-10 max-w-2xl mx-auto p-6 sm:p-8">
            <!-- Header -->
            <header class="flex items-center gap-4 py-8 mb-6 animate-fade-in">
                <Link :href="tags.show(pageProps.tag.tag).url">
                    <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                        <ArrowLeft :size="20" class="text-themed-secondary" />
                    </div>
                </Link>
                <div class="flex items-center gap-4">
                    <div class="relative">
                        <div class="absolute inset-0 rounded-2xl opacity-50 animate-pulse" :style="{ backgroundColor: pageProps.tag.color }" />
                        <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl shadow-lg" :style="{ backgroundColor: pageProps.tag.color }">
                            <Folder :size="24" class="text-themed-primary" />
                        </div>
                    </div>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">Edit Tag</h1>
                        <p class="text-themed-secondary">Update "{{ pageProps.tag.name }}"</p>
                    </div>
                </div>
            </header>

            <!-- Form Card -->
            <form @submit.prevent="submit" class="p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                <div class="space-y-6">
                    <!-- Display Name -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Display Name *</label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Enter display name"
                            class="w-full px-4 py-3 rounded-xl bg-themed-input border border-themed text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-blue-500/50 focus:ring-2 focus:ring-blue-500/20 transition-all"
                            :class="{ 'border-red-500/50': form.errors.name }"
                        />
                        <p v-if="form.errors.name" class="text-sm text-red-400">{{ form.errors.name }}</p>
                    </div>

                    <!-- Color -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-primary">Color</label>
                        <div class="flex items-center gap-4">
                            <input
                                v-model="form.color"
                                type="color"
                                class="w-20 h-12 rounded-xl border-2 border-themed cursor-pointer bg-themed-input focus:outline-none focus:border-blue-500/50 transition-all"
                                :class="{ 'border-red-500/50': form.errors.color }"
                            />
                            <div
                                class="flex-1 flex items-center gap-3 px-4 py-3 rounded-xl bg-themed-input border border-themed"
                            >
                                <div
                                    class="w-10 h-10 rounded-xl border-2 border-themed"
                                    :style="{ backgroundColor: form.color }"
                                ></div>
                                <span class="font-mono text-sm text-themed-secondary">{{ form.color }}</span>
                            </div>
                        </div>
                        <p v-if="form.errors.color" class="text-sm text-red-400">{{ form.errors.color }}</p>
                    </div>

                    <!-- Color Preview -->
                    <div class="p-4 rounded-xl bg-themed-input border border-themed">
                        <div class="flex items-center gap-3">
                            <Palette :size="20" class="text-themed-quaternary" />
                            <span class="text-sm text-themed-secondary">Preview:</span>
                            <div
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2"
                                :style="{ backgroundColor: form.color + '20', border: `1px solid ${form.color}40` }"
                            >
                                <Palette :size="14" :style="{ color: form.color }" />
                                <span class="font-medium text-sm" :style="{ color: form.color }">{{ form.name }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tag ID (Read-only) -->
                    <div class="space-y-2">
                        <label class="text-sm font-medium text-themed-secondary">Tag ID</label>
                        <div class="px-4 py-3 rounded-xl bg-themed-input border border-themed">
                            <span class="font-mono text-themed-quaternary">{{ pageProps.tag.tag }}</span>
                        </div>
                        <p class="text-xs text-themed-quaternary">Tag ID cannot be changed</p>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-between pt-4 border-t border-themed">
                        <Link :href="tags.show(pageProps.tag.tag).url">
                            <button type="button" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-themed-input border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                                <X :size="16" />
                                Cancel
                            </button>
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex items-center gap-2 px-6 py-2.5 rounded-xl font-semibold bg-gradient-to-br from-blue-500 to-blue-600 text-themed-primary hover:-translate-y-0.5 hover:shadow-xl hover:shadow-blue-500/30 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                        >
                            <Save :size="16" />
                            {{ form.processing ? 'Updating...' : 'Update Tag' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
