<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Save,
    X,
    Globe,
    Lock,
    Star,
    Tag as TagIcon,
    BookOpen,
    Check,
    ExternalLink,
    Trash2,
    File,
} from 'lucide-vue-next';
import TiptapEditor from '@/components/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    note: {
        id: string;
        name: string;
        link: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        tags: Array<{ id: string; name: string; color: string }>;
        files: Array<{
            id: string;
            original_name: string;
            mime_type: string;
            size: number;
            presigned_url: string | null;
        }>;
    };
    allTags?: Array<{ id: string; tag: string; name: string; color: string }>;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
    {
        title: pageProps.note.name,
        href: notesRoute.show(pageProps.note.id).url,
    },
    { title: 'Edit', href: notesRoute.edit(pageProps.note.id).url },
];

const form = useForm({
    name: pageProps.note.name,
    link: pageProps.note.link ?? '',
    description: pageProps.note.description ?? '',
    is_public: pageProps.note.is_public,
    is_favorite: pageProps.note.is_favorite,
    tag_ids: pageProps.note.tags.map((t) => t.id),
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
    form.put(notesRoute.update(pageProps.note.id).url, {
        onSuccess: () => router.visit(notesRoute.show(pageProps.note.id).url),
    });
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};
</script>

<template>
    <Head :title="`Edit ${pageProps.note.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Header -->
        <header class="animate-fade-in mb-6 flex items-center gap-4 py-6">
            <Link
                :href="notesRoute.show(pageProps.note.id).url"
                class="shrink-0"
            >
                <div
                    class="bg-popover border-border hover:bg-muted flex h-10 w-10 items-center justify-center rounded-xl border transition-colors"
                >
                    <ArrowLeft :size="18" class="text-muted-foreground" />
                </div>
            </Link>
            <div class="flex items-center gap-3">
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary"
                >
                    <BookOpen :size="22" class="text-primary-foreground" />
                </div>
                <div>
                    <h1
                        class="text-foreground text-2xl font-black tracking-tight sm:text-3xl"
                    >
                        Edit Note
                    </h1>
                    <p
                        class="text-muted-foreground max-w-[200px] truncate text-sm sm:max-w-none"
                    >
                        {{ pageProps.note.name }}
                    </p>
                </div>
            </div>
        </header>

        <!-- Form -->
        <form
            @submit.prevent="submit"
            class="bg-card border border-border rounded-lg animate-fade-in p-6"
            style="--delay: 0.1s"
        >
            <div class="space-y-5">
                <!-- Name -->
                <div class="space-y-2">
                    <label
                        class="text-foreground mb-1.5 block text-sm font-medium"
                        >Name *</label
                    >
                    <input
                        v-model="form.name"
                        type="text"
                        placeholder="Enter note name"
                        class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-3 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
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
                    <label
                        class="text-foreground mb-1.5 block text-sm font-medium"
                        >Link (URL)</label
                    >
                    <input
                        v-model="form.link"
                        type="url"
                        placeholder="https://example.com"
                        class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-3 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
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
                    <label
                        class="text-foreground mb-1.5 block text-sm font-medium"
                        >Description</label
                    >
                    <TiptapEditor
                        v-model="form.description"
                        placeholder="Write your note description…"
                        :class="{
                            'ring-2 ring-red-500/20': form.errors.description,
                        }"
                    />
                    <p
                        v-if="form.errors.description"
                        class="text-sm text-red-400"
                    >
                        {{ form.errors.description }}
                    </p>
                    <p class="text-muted-foreground/70 text-xs">
                        Formatting supported — bold, headings, lists, links
                    </p>
                </div>

                <!-- Tags -->
                <div v-if="allTags && allTags.length > 0" class="space-y-2">
                    <label
                        class="text-foreground mb-1.5 block text-sm font-medium"
                        >Tags</label
                    >
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="tag in allTags"
                            :key="tag.id"
                            type="button"
                            @click="toggleTag(tag.id)"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all duration-200"
                            :class="
                                isTagSelected(tag.id)
                                    ? 'ring-1 ring-offset-0'
                                    : 'border-border bg-popover hover:bg-muted'
                            "
                            :style="
                                isTagSelected(tag.id)
                                    ? {
                                          backgroundColor: tag.color + '20',
                                          color: tag.color,
                                          borderColor: tag.color + '40',
                                          '--tw-ring-color': tag.color + '30',
                                      }
                                    : {}
                            "
                        >
                            <Check v-if="isTagSelected(tag.id)" :size="10" />
                            <TagIcon v-else :size="10" />
                            {{ tag.name }}
                        </button>
                    </div>
                </div>

                <!-- Existing Files -->
                <div
                    v-if="
                        pageProps.note.files && pageProps.note.files.length > 0
                    "
                    class="space-y-2"
                >
                    <label
                        class="text-foreground mb-1.5 block text-sm font-medium"
                        >Attached Files</label
                    >
                    <div class="space-y-2">
                        <div
                            v-for="file in pageProps.note.files"
                            :key="file.id"
                            class="bg-popover border-border flex flex-wrap items-center justify-between gap-4 rounded-xl border p-3"
                        >
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary/10"
                                >
                                    <File :size="14" class="text-primary" />
                                </div>
                                <div>
                                    <p
                                        class="text-foreground text-xs font-medium"
                                    >
                                        {{ file.original_name }}
                                    </p>
                                    <p
                                        class="text-muted-foreground/70 text-[10px]"
                                    >
                                        {{ formatFileSize(file.size) }}
                                    </p>
                                </div>
                            </div>
                            <a
                                v-if="file.presigned_url"
                                :href="file.presigned_url"
                                target="_blank"
                                class="text-muted-foreground/70 hover:text-muted-foreground transition-colors"
                            >
                                <ExternalLink :size="14" />
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Toggles -->
                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        @click="form.is_public = !form.is_public"
                        class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm transition-all duration-200"
                        :class="
                            form.is_public
                                ? 'border-primary/30 bg-primary/10 text-primary'
                                : 'bg-popover border-border text-muted-foreground hover:bg-muted'
                        "
                    >
                        <Globe v-if="form.is_public" :size="16" />
                        <Lock v-else :size="16" />
                        {{ form.is_public ? 'Public' : 'Private' }}
                    </button>

                    <button
                        type="button"
                        @click="form.is_favorite = !form.is_favorite"
                        class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm transition-all duration-200"
                        :class="
                            form.is_favorite
                                ? 'border-amber-500/30 bg-amber-500/10 text-amber-500'
                                : 'bg-popover border-border text-muted-foreground hover:bg-muted'
                        "
                    >
                        <Star
                            :size="16"
                            :class="form.is_favorite ? 'fill-amber-500' : ''"
                        />
                        {{ form.is_favorite ? 'Favorite' : 'Not Favorite' }}
                    </button>
                </div>

                <!-- Actions -->
                <div
                    class="border-border flex items-center justify-end gap-3 border-t pt-4"
                >
                    <Link :href="notesRoute.show(pageProps.note.id).url">
                        <button
                            type="button"
                            class="bg-popover border-border text-muted-foreground hover:bg-muted hover:text-foreground flex items-center gap-2 rounded-xl border px-5 py-2.5 transition-all"
                        >
                            <X :size="16" />
                            Cancel
                        </button>
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex items-center gap-2 rounded-xl bg-primary px-6 py-2.5 font-semibold text-white transition-all disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Save :size="16" />
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </button>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
