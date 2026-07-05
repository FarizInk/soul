<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpen,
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
import AppLayout from '@/layouts/AppLayout.vue';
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

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Top bar: back + actions -->
        <div class="flex items-center justify-between gap-4 py-6">
            <Link
                :href="notesRoute.index().url"
                class="text-muted-foreground hover:text-foreground inline-flex items-center gap-1.5 text-sm font-medium transition-colors"
            >
                <ArrowLeft :size="15" />
                Notes
            </Link>

            <div class="flex items-center gap-2">
                <Link :href="notesRoute.edit(pageProps.note.id).url">
                    <Button variant="outline" size="sm" class="h-8 gap-1.5">
                        <Edit :size="14" />
                        Edit
                    </Button>
                </Link>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-red-400 hover:bg-red-500/10 hover:text-red-300"
                    @click="deleteNote"
                >
                    <Trash2 :size="14" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- Hero -->
        <header class="animate-fade-in border-border border-b pb-6">
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold tracking-wide uppercase"
                    :class="
                        pageProps.note.is_public
                            ? 'bg-primary/10 text-primary'
                            : 'border-border bg-popover text-muted-foreground/70 border'
                    "
                >
                    <Globe v-if="pageProps.note.is_public" :size="10" />
                    <Lock v-else :size="10" />
                    {{ pageProps.note.is_public ? 'Public' : 'Private' }}
                </span>
                <span
                    v-if="pageProps.note.is_favorite"
                    class="inline-flex items-center gap-1 text-xs font-medium text-gold"
                >
                    <Star :size="12" class="fill-gold" />
                    Favorite
                </span>
            </div>

            <h1
                class="text-foreground text-3xl font-bold tracking-tight sm:text-4xl"
            >
                {{ pageProps.note.name }}
            </h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2">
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
                        <TagIcon :size="10" />
                        {{ tag.name }}
                    </span>
                </div>
                <span
                    class="text-muted-foreground/70 ml-auto inline-flex items-center gap-1 text-xs"
                >
                    <Clock :size="11" />
                    Updated {{ formatDate(pageProps.note.updated_at) }}
                </span>
            </div>
        </header>

        <!-- Body -->
        <div class="animate-fade-in space-y-8 py-8" style="--delay: 0.1s">
            <!-- Source link -->
            <a
                v-if="pageProps.note.link"
                :href="pageProps.note.link"
                target="_blank"
                rel="noopener noreferrer"
                class="bg-card border border-border rounded-lg group hover:bg-muted flex items-center gap-3 p-4 transition-colors"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10"
                >
                    <ExternalLink :size="16" class="text-primary" />
                </div>
                <div class="min-w-0 flex-1">
                    <p
                        class="text-muted-foreground/70 text-[10px] font-semibold tracking-wide uppercase"
                    >
                        Source
                    </p>
                    <p class="text-foreground truncate text-sm font-medium">
                        {{ pageProps.note.link }}
                    </p>
                </div>
                <ExternalLink
                    :size="15"
                    class="text-muted-foreground/70 shrink-0 transition-transform group-hover:translate-x-0.5"
                />
            </a>

            <!-- Description (reading prose, no box) -->
            <section v-if="pageProps.note.description">
                <div
                    class="prose prose-invert text-foreground/80 max-w-none"
                    v-html="pageProps.note.description"
                ></div>
            </section>

            <!-- AI Summary (tinted panel with lime accent edge) -->
            <section
                v-if="pageProps.note.link_summarize"
                class="border-l-4 border-primary bg-popover rounded-xl p-5"
            >
                <div class="mb-2 flex items-center gap-1.5">
                    <Sparkles :size="13" class="text-primary" />
                    <span
                        class="text-[11px] font-semibold tracking-wide text-primary uppercase"
                        >AI Summary</span
                    >
                </div>
                <div
                    class="prose prose-invert prose-sm text-foreground/70 max-w-none"
                    v-html="pageProps.note.link_summarize"
                ></div>
            </section>

            <!-- Files -->
            <section
                v-if="pageProps.note.files && pageProps.note.files.length > 0"
            >
                <h3
                    class="text-foreground mb-3 flex items-center gap-2 text-sm font-semibold"
                >
                    <Paperclip :size="14" class="text-muted-foreground/70" />
                    Attachments
                    <span class="text-muted-foreground/70 font-normal"
                        >({{ pageProps.note.files.length }})</span
                    >
                </h3>
                <div class="space-y-2">
                    <div
                        v-for="file in pageProps.note.files"
                        :key="file.id"
                        class="border-border bg-popover flex items-center justify-between gap-3 rounded-lg border p-3"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10"
                            >
                                <component
                                    :is="getFileIcon(file.mime_type)"
                                    :size="16"
                                    class="text-primary"
                                />
                            </div>
                            <div class="min-w-0">
                                <p
                                    class="text-foreground truncate text-sm font-medium"
                                >
                                    {{ file.original_name }}
                                </p>
                                <p class="text-muted-foreground/70 text-xs">
                                    {{ formatFileSize(file.size) }}
                                </p>
                            </div>
                        </div>
                        <a
                            v-if="file.presigned_url"
                            :href="file.presigned_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex shrink-0 items-center gap-1 rounded-lg p-2 text-primary transition-colors hover:bg-primary/10"
                        >
                            <ExternalLink :size="14" />
                        </a>
                    </div>
                </div>
            </section>

            <!-- Empty state -->
            <div
                v-if="
                    !pageProps.note.description &&
                    !pageProps.note.link_summarize &&
                    (!pageProps.note.files ||
                        pageProps.note.files.length === 0) &&
                    !pageProps.note.link
                "
                class="border-border rounded-xl border border-dashed py-14 text-center"
            >
                <div
                    class="bg-popover mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl"
                >
                    <BookOpen :size="22" class="text-muted-foreground/70" />
                </div>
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

        <!-- Footer meta -->
        <footer
            class="border-border text-muted-foreground/70 flex flex-wrap gap-x-6 gap-y-1 border-t py-6 text-xs"
        >
            <span class="inline-flex items-center gap-1.5">
                <Calendar :size="12" />
                Created {{ formatDate(pageProps.note.created_at) }}
            </span>
            <span class="inline-flex items-center gap-1.5">
                <Clock :size="12" />
                Updated {{ formatDate(pageProps.note.updated_at) }}
            </span>
        </footer>
    </AppLayout>
</template>
