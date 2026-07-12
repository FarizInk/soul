<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Edit,
    Trash2,
    ExternalLink,
    Loader2,
    RotateCcw,
    Star,
    Pin,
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
import { ref, onUnmounted, watch } from 'vue';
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
        is_pinned: boolean;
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
    summarize_status: string | null;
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

const togglePin = () => {
    router.patch(notesRoute.togglePin(pageProps.note.id).url, {}, {
        preserveScroll: true,
    });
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

// --- Summarize status polling ---
let pollTimer: ReturnType<typeof setInterval> | null = null;
const pollCount = ref(0);
const retrying = ref(false);
const MAX_POLLS = 180; // ~15 min at 5s

const stopPolling = () => {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const startPolling = () => {
    if (pollTimer !== null) return;
    pollCount.value = 0;
    pollTimer = setInterval(() => {
        pollCount.value += 1;
        if (pollCount.value > MAX_POLLS) {
            stopPolling();
            return;
        }
        router.reload({ only: ['note', 'summarize_status'] });
    }, 5000);
};

watch(
    () => [pageProps.summarize_status, pageProps.note.link_summarize] as const,
    ([status, linkSummarize]) => {
        if (linkSummarize) {
            stopPolling();
        } else if (status === 'pending') {
            startPolling();
        } else {
            stopPolling();
        }
    },
    { immediate: true },
);

onUnmounted(stopPolling);

const retrySummarize = () => {
    retrying.value = true;
    router.post(notesRoute.summarize(pageProps.note.id).url, {}, {
        onFinish: () => {
            retrying.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`${pageProps.note.name} - Note`" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Reading-quiet: single column, prose forward, borderless. Separation
             via spacing + color, not hairlines. -->
        <article class="mx-auto max-w-3xl">
            <!-- Slim toolbar: back + actions -->
            <div class="flex items-center justify-between gap-4 py-4">
                <Link
                    :href="notesRoute.index().url"
                    class="text-muted-foreground hover:text-foreground inline-flex items-center gap-1.5 text-sm transition-colors"
                >
                    <ArrowLeft :size="14" />
                    Notes
                </Link>

                <div class="flex items-center gap-1">
                    <Link :href="notesRoute.edit(pageProps.note.id).url">
                        <Button variant="ghost" size="sm" class="hover:bg-muted h-8 px-2.5">
                            <Edit :size="14" />
                        </Button>
                    </Link>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-8 px-2.5"
                        :class="pageProps.note.is_pinned ? 'text-primary' : 'hover:bg-muted'"
                        :title="pageProps.note.is_pinned ? 'Unpin' : 'Pin'"
                        @click="togglePin"
                    >
                        <Pin :size="14" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-destructive hover:bg-destructive/10 h-8 px-2.5"
                        @click="deleteNote"
                    >
                        <Trash2 :size="14" />
                    </Button>
                </div>
            </div>

            <!-- Title block (no border) -->
            <header class="pb-2">
                <h1 class="text-ink text-2xl font-bold tracking-tight sm:text-3xl">
                    {{ pageProps.note.name }}
                </h1>

                <!-- Meta row: visibility + favorite + tags + date -->
                <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-2">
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
                    <Pin
                        v-if="pageProps.note.is_pinned"
                        :size="13"
                        class="text-primary"
                    />
                    <template v-if="pageProps.note.tags && pageProps.note.tags.length > 0">
                        <span class="text-ink-subdued">·</span>
                        <span
                            v-for="tag in pageProps.note.tags"
                            :key="tag.id"
                            class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium"
                            :style="{ backgroundColor: tag.color + '1a', color: tag.color }"
                        >
                            <TagIcon :size="9" />
                            {{ tag.name }}
                        </span>
                    </template>
                    <span class="text-muted-foreground/60 ml-auto text-xs">
                        {{ formatDate(pageProps.note.updated_at) }}
                    </span>
                </div>
            </header>

            <!-- Body: prose-forward, no borders -->
            <div class="prose prose-invert prose-p:text-muted-foreground/80 max-w-none py-8">
                <!-- Source link as an elevated chip (no border) -->
                <a
                    v-if="pageProps.note.link"
                    :href="pageProps.note.link"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="bg-card hover:bg-muted mb-8 flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm transition-colors"
                >
                    <ExternalLink :size="14" class="text-primary shrink-0" />
                    <span class="text-muted-foreground truncate">{{ pageProps.note.link }}</span>
                </a>

                <!-- Description (reading prose) -->
                <div
                    v-if="pageProps.note.description"
                    v-html="pageProps.note.description"
                />

                <!-- AI Summary (done) -->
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

                <!-- Summarizing (pending) -->
                <div
                    v-else-if="pageProps.note.link && pageProps.summarize_status === 'pending'"
                    class="border-l-2 border-primary/40 bg-muted/20 my-6 flex items-center gap-2 rounded-r-lg p-4"
                >
                    <Loader2 :size="14" class="text-primary animate-spin" />
                    <span class="text-muted-foreground text-sm">Summarizing…</span>
                </div>

                <!-- Idle: not ready, retry -->
                <div
                    v-else-if="pageProps.note.link && pageProps.summarize_status === 'idle'"
                    class="border-border bg-muted/20 my-6 flex items-center justify-between gap-3 rounded-lg border p-4"
                >
                    <div class="flex items-center gap-2">
                        <Sparkles :size="14" class="text-muted-foreground/60" />
                        <span class="text-muted-foreground text-sm">Summary not ready</span>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="h-7"
                        :disabled="retrying"
                        @click="retrySummarize"
                    >
                        <Loader2 v-if="retrying" :size="13" class="animate-spin" />
                        <RotateCcw v-else :size="13" />
                        <span>Retry</span>
                    </Button>
                </div>

                <!-- Files (no border-t, spacing + hover rows) -->
                <div
                    v-if="pageProps.note.files && pageProps.note.files.length > 0"
                    class="mt-8"
                >
                    <h3 class="text-foreground mb-2 text-sm font-semibold">
                        Attachments
                        <span class="text-muted-foreground/60 font-normal">({{ pageProps.note.files.length }})</span>
                    </h3>
                    <div class="space-y-1">
                        <a
                            v-for="file in pageProps.note.files"
                            :key="file.id"
                            :href="file.presigned_url || '#'"
                            :target="file.presigned_url ? '_blank' : undefined"
                            rel="noopener noreferrer"
                            class="hover:bg-muted flex items-center gap-3 rounded-lg p-2.5 transition-colors"
                        >
                            <span class="bg-muted flex size-8 shrink-0 items-center justify-center rounded-lg">
                                <component
                                    :is="getFileIcon(file.mime_type)"
                                    :size="14"
                                    class="text-muted-foreground"
                                />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-foreground truncate text-sm">{{ file.original_name }}</p>
                                <p class="text-muted-foreground/60 text-xs">{{ formatFileSize(file.size) }}</p>
                            </div>
                            <ExternalLink :size="13" class="text-muted-foreground/60 shrink-0" />
                        </a>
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
                    class="py-16 text-center"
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

            <!-- Footer meta (no border-t, just muted text) -->
            <footer class="text-muted-foreground/50 flex flex-wrap gap-x-4 gap-y-1 py-6 text-xs">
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
