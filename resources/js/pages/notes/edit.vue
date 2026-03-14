<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ArrowLeft, Save, X, Globe, Lock, Star, Tag as TagIcon, BookOpen } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import notes from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    note: {
        id: string
        name: string
        link: string | null
        description: string | null
        is_public: boolean
        is_favorite: boolean
        tags: Array<{
            tag: string
            name: string
            color: string
        }>
    }
}>()

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Notes',
        href: notes.index().url,
    },
    {
        title: pageProps.note.name,
        href: notes.show(pageProps.note.id).url,
    },
    {
        title: 'Edit',
        href: notes.edit(pageProps.note.id).url,
    },
]

const form = useForm({
    name: pageProps.note.name,
    link: pageProps.note.link ?? '',
    description: pageProps.note.description ?? '',
    is_public: pageProps.note.is_public,
    is_favorite: pageProps.note.is_favorite,
    tag_ids: pageProps.note.tags.map((t: any) => t.tag),
})

const submit = () => {
    form.put(notes.update(pageProps.note.id).url, {
        onSuccess: () => router.visit(notes.show(pageProps.note.id).url),
    })
}

const getTagsForNote = (note: any) => {
    return note.tags ?? []
}
</script>

<template>
    <Head :title="`Edit ${pageProps.note.name} - Note`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-3xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center gap-4 py-8 mb-6 animate-fade-in">
                    <Link :href="notes.show(pageProps.note.id).url">
                        <div class="w-12 h-12 flex items-center justify-center rounded-xl card-themed border border-themed hover:bg-themed-hover transition-colors">
                            <ArrowLeft :size="20" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50 animate-pulse" />
                            <div class="relative w-14 h-14 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <BookOpen :size="24" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-themed-primary">Edit Note</h1>
                            <p class="text-themed-secondary">Make changes to "{{ pageProps.note.name }}"</p>
                        </div>
                    </div>
                </header>

                <!-- Form Card -->
                <form @submit.prevent="submit" class="p-6 rounded-2xl card-themed backdrop-blur-xl animate-fade-in" style="--delay: 0.1s">
                    <div class="space-y-6">
                        <!-- Name -->
                        <div class="space-y-2">
                            <Label for="name" class="text-themed-primary">Name *</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                placeholder="Enter note name"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary focus:border-[#A855F7]/50 focus:ring-[#A855F7]/20"
                                :class="{ 'border-red-500/50': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="text-sm text-red-400">{{ form.errors.name }}</p>
                        </div>

                        <!-- Link -->
                        <div class="space-y-2">
                            <Label for="link" class="text-themed-primary">Link (URL)</Label>
                            <Input
                                id="link"
                                v-model="form.link"
                                type="url"
                                placeholder="https://example.com"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary focus:border-[#A855F7]/50 focus:ring-[#A855F7]/20"
                                :class="{ 'border-red-500/50': form.errors.link }"
                            />
                            <p v-if="form.errors.link" class="text-sm text-red-400">{{ form.errors.link }}</p>
                        </div>

                        <!-- Description -->
                        <div class="space-y-2">
                            <Label for="description" class="text-themed-primary">Description</Label>
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="6"
                                placeholder="Enter note description (HTML supported)"
                                class="flex min-h-[120px] w-full rounded-xl bg-themed-input border border-themed px-4 py-3 text-sm text-themed-primary placeholder:text-themed-quaternary focus:outline-none focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 resize-y"
                                :class="{ 'border-red-500/50': form.errors.description }"
                            ></textarea>
                            <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                            <p class="text-xs text-themed-quaternary">HTML tags are supported for formatting</p>
                        </div>

                        <!-- Tags Display (Read-only for now) -->
                        <div class="space-y-2">
                            <Label class="text-themed-primary">Tags</Label>
                            <div v-if="getTagsForNote(pageProps.note).length > 0" class="flex flex-wrap gap-2">
                                <span
                                    v-for="tag in getTagsForNote(pageProps.note)"
                                    :key="tag.tag"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-sm font-medium"
                                    :style="{ backgroundColor: tag.color + '20', color: tag.color }"
                                >
                                    <TagIcon :size="12" />
                                    {{ tag.name }}
                                </span>
                            </div>
                            <p v-else class="text-sm text-themed-tertiary">No tags assigned</p>
                        </div>

                        <!-- Toggles -->
                        <div class="flex flex-wrap gap-4">
                            <button
                                type="button"
                                @click="form.is_public = !form.is_public"
                                class="flex items-center gap-3 px-4 py-3 rounded-xl border transition-all duration-200"
                                :class="form.is_public
                                    ? 'bg-[#A855F7]/10 border-[#A855F7]/30 text-[#A855F7]'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                            >
                                <Globe :size="18" />
                                <span class="text-sm font-medium">{{ form.is_public ? 'Public' : 'Private' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="form.is_favorite = !form.is_favorite"
                                class="flex items-center gap-3 px-4 py-3 rounded-xl border transition-all duration-200"
                                :class="form.is_favorite
                                    ? 'bg-purple-500/10 border-purple-500/30 text-purple-500'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                            >
                                <Star :size="18" :class="form.is_favorite ? 'fill-purple-500' : ''" />
                                <span class="text-sm font-medium">{{ form.is_favorite ? 'Favorite' : 'Not Favorite' }}</span>
                            </button>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-themed">
                            <Link :href="notes.show(pageProps.note.id).url">
                                <button type="button" class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-themed-input border border-themed text-themed-secondary hover:bg-themed-hover hover:text-themed-primary transition-all">
                                    <X :size="16" />
                                    Cancel
                                </button>
                            </Link>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="flex items-center gap-2 px-6 py-2.5 rounded-xl font-semibold text-white bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:-translate-y-0.5 hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:opacity-50 disabled:cursor-not-allowed transition-all"
                            >
                                <Save :size="16" />
                                {{ form.processing ? 'Saving...' : 'Save Changes' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
