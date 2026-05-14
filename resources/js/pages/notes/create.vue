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
    Tag as TagIcon,
    Check,
} from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
    { title: 'Create', href: notesRoute.create().url },
];

const props = defineProps<{
    allTags?: Array<{ id: string; tag: string; name: string; color: string }>;
}>();

const form = useForm({
    name: '',
    link: '',
    description: '',
    is_public: true,
    is_favorite: false,
    tag_ids: [] as string[],
});

const toggleTag = (tagId: string) => {
    const index = form.tag_ids.indexOf(tagId);
    if (index > -1) {
        form.tag_ids.splice(index, 1);
    } else {
        form.tag_ids.push(tagId);
    }
};

const isTagSelected = (tagId: string) => form.tag_ids.includes(tagId);

const submit = () => {
    form.post(notesRoute.store().url, {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Create Note" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-3xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center gap-4 py-6">
                    <Link :href="notesRoute.index().url" class="shrink-0">
                        <div class="card-themed border-themed hover:bg-themed-hover flex h-10 w-10 items-center justify-center rounded-xl border transition-colors">
                            <ArrowLeft :size="18" class="text-themed-secondary" />
                        </div>
                    </Link>
                    <div class="flex items-center gap-3">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50" />
                            <div class="relative flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <BookOpen :size="22" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-2xl font-black tracking-tight">Create Note</h1>
                            <p class="text-themed-secondary text-sm">Add a new note to your collection</p>
                        </div>
                    </div>
                </header>

                <!-- Form -->
                <form @submit.prevent="submit" class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl" style="--delay: 0.1s">
                    <div class="space-y-5">
                        <!-- Name -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Name *</label>
                            <input
                                v-model="form.name"
                                type="text"
                                placeholder="Enter note name"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.name }"
                            />
                            <p v-if="form.errors.name" class="text-sm text-red-400">{{ form.errors.name }}</p>
                        </div>

                        <!-- Link -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Link (URL)</label>
                            <input
                                v-model="form.link"
                                type="url"
                                placeholder="https://example.com"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.link }"
                            />
                            <p v-if="form.errors.link" class="text-sm text-red-400">{{ form.errors.link }}</p>
                        </div>

                        <!-- Description -->
                        <div class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Description</label>
                            <textarea
                                v-model="form.description"
                                rows="5"
                                placeholder="Enter note description (HTML supported)"
                                class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full resize-y rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                                :class="{ 'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20': form.errors.description }"
                            ></textarea>
                            <p v-if="form.errors.description" class="text-sm text-red-400">{{ form.errors.description }}</p>
                            <p class="text-themed-quaternary text-xs">HTML tags are supported for formatting</p>
                        </div>

                        <!-- Tags -->
                        <div v-if="allTags && allTags.length > 0" class="space-y-2">
                            <label class="text-themed-primary text-sm font-medium">Tags</label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="tag in allTags"
                                    :key="tag.id"
                                    type="button"
                                    @click="toggleTag(tag.id)"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all duration-200"
                                    :class="isTagSelected(tag.id)
                                        ? 'ring-1 ring-offset-0'
                                        : 'border-themed bg-themed-input hover:bg-themed-hover'"
                                    :style="isTagSelected(tag.id)
                                        ? { backgroundColor: tag.color + '20', color: tag.color, borderColor: tag.color + '40', '--tw-ring-color': tag.color + '30' }
                                        : {}"
                                >
                                    <Check v-if="isTagSelected(tag.id)" :size="10" />
                                    <TagIcon v-else :size="10" />
                                    {{ tag.name }}
                                </button>
                            </div>
                        </div>

                        <!-- Toggles -->
                        <div class="flex flex-wrap gap-3">
                            <button
                                type="button"
                                @click="form.is_public = !form.is_public"
                                class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm transition-all duration-200"
                                :class="form.is_public
                                    ? 'border-[#A855F7]/30 bg-[#A855F7]/10 text-[#A855F7]'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                            >
                                <Globe v-if="form.is_public" :size="16" />
                                <Lock v-else :size="16" />
                                {{ form.is_public ? 'Public' : 'Private' }}
                            </button>

                            <button
                                type="button"
                                @click="form.is_favorite = !form.is_favorite"
                                class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm transition-all duration-200"
                                :class="form.is_favorite
                                    ? 'border-amber-500/30 bg-amber-500/10 text-amber-500'
                                    : 'bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover'"
                            >
                                <Star :size="16" :class="form.is_favorite ? 'fill-amber-500' : ''" />
                                {{ form.is_favorite ? 'Favorite' : 'Not Favorite' }}
                            </button>
                        </div>

                        <!-- Actions -->
                        <div class="border-themed flex items-center justify-end gap-3 border-t pt-4">
                            <Link :href="notesRoute.index().url">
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
                                {{ form.processing ? 'Creating...' : 'Create Note' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
