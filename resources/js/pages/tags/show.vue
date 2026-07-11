<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Edit,
    Trash2,
    BookOpen,
    Star,
    Globe,
    Calendar,
    Hash,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import notesRoute from '@/routes/notes';
import tagsRoute from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

const pageProps = defineProps<{
    tag: {
        tag: string;
        name: string;
        color: string;
        created_at: string;
        notes?: Array<{
            id: string;
            name: string;
            description: string | null;
            is_public: boolean;
            is_favorite: boolean;
            updated_at: string;
        }>;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tags', href: tagsRoute.index().url },
    { title: pageProps.tag.name, href: tagsRoute.show(pageProps.tag.tag).url },
];

const deleteTag = async () => {
    if (confirm('Are you sure you want to delete this tag?')) {
        await router.delete(tagsRoute.destroy(pageProps.tag.tag).url);
    }
};

const stripHtml = (html: string | null): string => {
    if (!html) return '';
    const text = html
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<\/p>/gi, '\n')
        .replace(/<\/h[1-6]>/gi, '\n')
        .replace(/<li[^>]*>/gi, '- ')
        .replace(/<\/li>/gi, '\n')
        .replace(/<\/div>/gi, '\n')
        .replace(/<[^>]*>/g, '')
        .replace(/&amp;/g, '&')
        .replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>')
        .replace(/&nbsp;/g, ' ')
        .replace(/\n{2,}/g, '\n')
        .trim();
    return text.slice(0, 100);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <Head :title="`${pageProps.tag.name} - Tag`" />

    <FluidAppLayout
        :breadcrumbs="breadcrumbs"
        :show-meta-panel="true"
        meta-panel-title="Tag Details"
    >
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex items-center justify-between rounded-lg p-3 border border-border">
            <div class="flex items-center gap-3">
                <div
                    class="flex size-8 items-center justify-center rounded-lg"
                    :style="{ backgroundColor: pageProps.tag.color + '20' }"
                >
                    <Hash :size="14" :style="{ color: pageProps.tag.color }" />
                </div>
                <div>
                    <h1 class="text-ink text-base font-bold">{{ pageProps.tag.name }}</h1>
                    <span class="text-ink-muted font-mono text-xs tabular-nums">@{{ pageProps.tag.tag }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <Link :href="tagsRoute.edit(pageProps.tag.tag).url">
                    <Button variant="outline" size="sm">
                        <Edit :size="13" />
                        Edit
                    </Button>
                </Link>
                <Button
                    variant="outline"
                    size="sm"
                    @click="deleteTag"
                    class="border-destructive/20 text-destructive hover:bg-destructive/10"
                >
                    <Trash2 :size="13" />
                    Delete
                </Button>
            </div>
        </div>

        <!-- Notes with this tag (dense rows) -->
        <div v-if="pageProps.tag.notes && pageProps.tag.notes.length > 0" class="divide-border divide-y rounded-lg border border-border">
            <div
                v-for="note in pageProps.tag.notes"
                :key="note.id"
                class="tv-row group flex items-center gap-3 px-3 py-2.5"
            >
                <Star
                    v-if="note.is_favorite"
                    :size="13"
                    class="fill-gold text-gold shrink-0"
                />
                <div v-else class="w-3.5 shrink-0" />

                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <h3 class="text-foreground truncate text-sm font-medium">
                            <Link
                                :href="notesRoute.show(note.id).url"
                                class="after:absolute after:inset-0 hover:text-primary"
                            >
                                {{ note.name }}
                            </Link>
                        </h3>
                        <Globe v-if="note.is_public" :size="10" class="text-primary shrink-0" />
                    </div>
                    <p class="text-muted-foreground/70 truncate text-xs">
                        {{ stripHtml(note.description) || 'No description' }}
                    </p>
                </div>

                <span class="text-muted-foreground/70 hidden shrink-0 font-mono text-xs tabular-nums sm:block">
                    {{ formatDate(note.updated_at) }}
                </span>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="bg-card mt-2 flex flex-col items-center justify-center rounded-lg p-12 border border-border"
        >
            <div class="border-border bg-popover mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                <BookOpen :size="22" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No notes with this tag</h3>
            <p class="text-muted-foreground/70 mb-4 text-sm">
                Notes tagged with {{ pageProps.tag.name }} will appear here
            </p>
            <Link :href="notesRoute.create().url">
                <Button size="sm">
                    Create Note
                </Button>
            </Link>
        </div>

        <!-- Meta panel content (tag details) -->
        <template #metaPanel>
            <div class="space-y-4">
                <!-- Color badge -->
                <div>
                    <p class="text-muted-foreground/70 mb-2 text-xs">Color</p>
                    <div class="flex items-center gap-2">
                        <div
                            class="size-8 rounded-md border"
                            :style="{ backgroundColor: pageProps.tag.color, borderColor: pageProps.tag.color }"
                        />
                        <span class="text-foreground font-mono text-sm">{{ pageProps.tag.color }}</span>
                    </div>
                </div>

                <!-- Slug -->
                <div>
                    <p class="text-muted-foreground/70 mb-1 text-xs">Slug</p>
                    <p class="text-ink-muted font-mono text-sm">@{{ pageProps.tag.tag }}</p>
                </div>

                <!-- Created date -->
                <div>
                    <p class="text-muted-foreground/70 mb-1 text-xs flex items-center gap-1">
                        <Calendar :size="10" />
                        Created
                    </p>
                    <p class="text-foreground text-sm">{{ formatDate(pageProps.tag.created_at) }}</p>
                </div>

                <!-- Notes count -->
                <div class="border-border border-t pt-3">
                    <p class="text-ink-muted text-xs">{{ pageProps.tag.notes?.length ?? 0 }} notes with this tag</p>
                </div>
            </div>
        </template>
    </FluidAppLayout>
</template>
