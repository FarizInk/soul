<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Edit,
    Trash2,
    ExternalLink,
    Star,
    Tag as TagIcon,
    Calendar,
    Clock,
    Lock,
    Globe,
    ArrowLeft,
    Image,
    Video,
    Music,
    FileText,
    Paperclip,
    Sparkles,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    note: {
        id: string;
        name: string;
        link: string | null;
        link_summarize: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        created_at: string;
        updated_at: string;
        tags: Array<{
            id: string;
            name: string;
            color: string;
        }>;
        files: Array<{
            id: string;
            original_name: string;
            filename: string;
            mime_type: string;
            size: number;
            presigned_url: string | null;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
    {
        title: pageProps.note.name,
        href: notesRoute.show(pageProps.note.id).url,
    },
];

const deleteNote = async () => {
    if (confirm('Are you sure you want to delete this note?')) {
        await router.delete(notesRoute.destroy(pageProps.note.id).url);
    }
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const getFileIcon = (mimeType: string) => {
    if (mimeType.startsWith('image/')) return Image;
    if (mimeType.startsWith('video/')) return Video;
    if (mimeType.startsWith('audio/')) return Music;
    if (mimeType.includes('pdf')) return FileText;
    return Paperclip;
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head :title="`${pageProps.note.name} - Note`" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Reading-quiet: wide single column, prose forward, slim chrome -->
        <article class="mx-auto max-w-3xl">
            <!-- Slim toolbar: back + meta + actions -->
            <div class="flex items-center justify-between gap-4 py-4">
                <Link
                    :href="notesRoute.index().url"
                    class="text-muted-foreground hover:text-foreground inline-flex items-center gap-1.5 text-sm transition-colors"
                >
                    <ArrowLeft :size="14" />
                    Back
                </Link>

                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium"
                        :class="
                            pageProps.note.is_public
                                ? 'bg-primary/10 text-primary'
                                : 'bg-muted text-muted-foreground/70'
                        "
                    >
                        <Globe v-if="pageProps.note.is_public" :size="9" />
                        <Lock v-else :size="9" />
                        {{ pageProps.note.is_public ? 'Public' : 'Private' }}
                    </span>
                    <Star
                        v-if="pageProps.note.is_favorite"
                        :size="13"
                        class="fill-gold text-gold"
                    />

                    <Link :href="notesRoute.edit(pageProps.note.id).url">
                        <Button variant="ghost" size="sm" class="h-7 px-2">
                            <Edit :size="13" />
                        </Button>
                    </Link>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-destructive hover:bg-destructive/10 h-7 px-2"
                        @click="deleteNote"
                    >
                        <Trash2 :size="13" />
                    </Button>
                </div>
            </div>

            <!-- Title -->
            <header class="border-border border-b pb-6">
                <h1 class="text-ink text-2xl font-bold tracking-tight sm:text-3xl">
                    {{ pageProps.note.name }}
                </h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                    <div
                        v-if="pageProps.note.tags && pageProps.note.tags.length > 0"
                        class="flex flex-wrap items-center gap-1.5"
                    >
                        <span
                            v-for="tag in pageProps.note.tags"
                            :key="tag.id"
                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                            :style="{
                                backgroundColor: tag.color + '1a',
                                color: tag.color,
                            }"
                        >
                            <TagIcon :size="9" />
                            {{ tag.name }}
                        </span>
                    </div>
                    <span class="text-muted-foreground/70 text-xs">
                        {{ formatDate(pageProps.note.updated_at) }}
                    </span>
                </div>
            </header>

            <!-- Body: prose-forward, no boxes -->
            <div class="prose prose-invert prose-p:text-muted-foreground/80 max-w-none py-6">
                <!-- Source link (minimal) -->
                <a
                    v-if="pageProps.note.link"
                    :href="pageProps.note.link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="border-border hover:border-primary/40 text-muted-foreground/70 hover:text-foreground group mb-6 flex items-center gap-2 border-b pb-4 text-sm transition-colors"
                >
                    <ExternalLink :size="13" />
                    <span class="truncate">{{ pageProps.note.link }}</span>
                </a>

                <!-- Description (reading prose) -->
                <div
                    v-if="pageProps.note.description"
                    v-html="pageProps.note.description"
                />

                <!-- AI Summary (tinted panel with purple accent edge) -->
                <div
                    v-if="pageProps.note.link_summarize"
                    class="border-l-2 border-primary bg-muted/30 my-6 rounded-r-lg p-4"
                >
                    <div class="mb-2 flex items-center gap-1.5">
                        <Sparkles :size="12" class="text-primary" />
                        <span class="text-primary text-[10px] font-semibold tracking-wide uppercase">
                            AI Summary
                        </span>
                    </div>
                    <div
                        class="prose prose-invert prose-sm text-muted-foreground/70 max-w-none"
                        v-html="pageProps.note.link_summarize"
                    />
                </div>

                <!-- Files (list, minimal) -->
                <div
                    v-if="pageProps.note.files && pageProps.note.files.length > 0"
                    class="border-border border-t pt-6"
                >
                    <h3 class="text-foreground mb-3 text-sm font-semibold">
                        Attachments ({{ pageProps.note.files.length }})
                    </h3>
                    <div class="space-y-2">
                        <div
                            v-for="file in pageProps.note.files"
                            :key="file.id"
                            class="hover:bg-muted flex items-center justify-between gap-3 rounded-lg p-2 transition-colors"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <component
                                    :is="getFileIcon(file.mime_type)"
                                    :size="14"
                                    class="text-muted-foreground/70 shrink-0"
                                />
                                <span class="text-foreground truncate text-sm">
                                    {{ file.original_name }}
                                </span>
                                <span class="text-muted-foreground/70 text-xs">
                                    {{ formatFileSize(file.size) }}
                                </span>
                            </div>
                            <a
                                v-if="file.presigned_url"
                                :href="file.presigned_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-muted-foreground/70 hover:text-foreground p-1"
                            >
                                <ExternalLink :size="13" />
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Empty state -->
                <div
                    v-if="
                        !pageProps.note.description &&
                        !pageProps.note.link_summarize &&
                        (!pageProps.note.files ||
                            pageProps.note.files.length === 0) &&
                        !pageProps.note.link
                    "
                    class="text-center py-12"
                >
                    <p class="text-muted-foreground/70 text-sm">
                        No additional details for this note
                    </p>
                    <Link
                        :href="notesRoute.edit(pageProps.note.id).url"
                        class="mt-2 inline-block text-xs font-medium text-primary hover:underline"
                    >
                        Add details →
                    </Link>
                </div>
            </div>

            <!-- Footer meta (minimal) -->
            <footer class="border-border text-muted-foreground/70 flex flex-wrap gap-x-4 border-t py-4 text-xs">
                <span class="inline-flex items-center gap-1">
                    <Calendar :size="10" />
                    Created {{ formatDate(pageProps.note.created_at) }}
                </span>
                <span class="inline-flex items-center gap-1">
                    <Clock :size="10" />
                    Updated {{ formatDate(pageProps.note.updated_at) }}
                </span>
            </footer>
        </article>
    </FluidAppLayout>
</template>
