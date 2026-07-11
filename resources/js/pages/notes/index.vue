<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpen,
    Plus,
    Star,
    Search,
    ArrowUpDown,
    Globe,
    Lock,
    X,
    Pencil,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import notesRoute from '@/routes/notes';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notes', href: notesRoute.index().url },
];

const props = defineProps<{
    notes?: Array<{
        id: string;
        name: string;
        link: string | null;
        description: string | null;
        is_public: boolean;
        is_favorite: boolean;
        created_at: string;
        updated_at: string;
        tags: Array<{ id: string; name: string; color: string }>;
    }>;
    pagination?: {
        page: number;
        limit: number;
        total: number;
        totalPages: number;
    };
    filters?: {
        search: string;
        is_public: string | null;
        is_favorite: string | null;
        tag: string | null;
        sort_by: string;
        sort_order: string;
    };
    allTags?: Array<{ id: string; tag: string; name: string; color: string }>;
}>();

// Local search state with debounce
const searchQuery = ref(props.filters?.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const applyFilters = (overrides: Record<string, string | null> = {}) => {
    const params: Record<string, string | null> = {
        search: searchQuery.value || null,
        is_public: props.filters?.is_public ?? null,
        is_favorite: props.filters?.is_favorite ?? null,
        tag: props.filters?.tag ?? null,
        sort_by: props.filters?.sort_by ?? 'updated_at',
        sort_order: props.filters?.sort_order ?? 'desc',
        ...overrides,
    };

    const cleaned: Record<string, string> = {};
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== '') {
            cleaned[key] = value;
        }
    }

    router.get(notesRoute.index().url, cleaned, {
        preserveState: true,
        preserveScroll: true,
    });
};

watch(searchQuery, () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
});

const toggleFilter = (key: 'is_public' | 'is_favorite', value: string) => {
    const current = props.filters?.[key];
    applyFilters({ [key]: current === value ? null : value });
};

const toggleTag = (tagId: string) => {
    const current = props.filters?.tag;
    applyFilters({ tag: current === tagId ? null : tagId });
};

const toggleSort = () => {
    const current = props.filters?.sort_order ?? 'desc';
    applyFilters({ sort_order: current === 'desc' ? 'asc' : 'desc' });
};

const clearFilters = () => {
    searchQuery.value = '';
    applyFilters({
        search: null,
        is_public: null,
        is_favorite: null,
        tag: null,
        sort_by: 'updated_at',
        sort_order: 'desc',
    });
};

const hasActiveFilters = computed(() => {
    const f = props.filters;
    return !!(f && (f.search || f.is_public || f.is_favorite || f.tag || f.sort_by !== 'created_at' || f.sort_order !== 'desc'));
});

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
    return text.slice(0, 120);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
};
</script>

<template>
    <Head title="Notes" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Unified toolbar: title + count + search + action in one bar -->
        <div class="bg-card mb-3 flex flex-wrap items-center gap-2 rounded-lg p-2.5">
            <div class="flex items-center gap-2 pr-1">
                <h1 class="text-ink text-base font-bold">Notes</h1>
                <span class="text-ink-muted font-mono text-xs tabular-nums">
                    {{ pagination?.total ?? 0 }}
                </span>
            </div>
            <div class="relative min-w-[160px] flex-1">
                <Search :size="15" class="text-muted-foreground/70 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search notes..."
                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border py-1.5 pr-8 pl-8 text-sm transition-colors focus:ring-2 focus:outline-none"
                />
                <button
                    v-if="searchQuery"
                    @click="searchQuery = ''; applyFilters({ search: null })"
                    class="text-muted-foreground/70 hover:text-foreground absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 transition-colors"
                >
                    <X :size="13" />
                </button>
            </div>
            <Link :href="notesRoute.create().url" class="ml-auto">
                <button class="bg-primary hover:bg-primary-hover text-on-primary flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-semibold transition-all">
                    <Plus :size="15" />
                    New Note
                </button>
            </Link>
        </div>

        <div class="mb-4 space-y-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    @click="toggleFilter('is_favorite', 'true')"
                    class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="filters?.is_favorite === 'true'
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                >
                    <Star :size="11" :class="filters?.is_favorite === 'true' ? 'fill-primary' : ''" />
                    Favorites
                </button>
                <button
                    @click="toggleFilter('is_public', 'true')"
                    class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="filters?.is_public === 'true'
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                >
                    <Globe :size="11" />
                    Public
                </button>
                <button
                    @click="toggleFilter('is_public', 'false')"
                    class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    :class="filters?.is_public === 'false'
                        ? 'border-primary/40 bg-primary/15 text-primary'
                        : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                >
                    <Lock :size="11" />
                    Private
                </button>

                <template v-if="allTags && allTags.length > 0">
                    <div class="border-border mx-0.5 h-4 w-px bg-current opacity-30" />
                    <button
                        v-for="tag in allTags"
                        :key="tag.id"
                        @click="toggleTag(tag.id)"
                        class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                        :class="filters?.tag === tag.id ? 'border-transparent' : 'border-border bg-popover text-muted-foreground hover:bg-muted'"
                        :style="filters?.tag === tag.id ? { backgroundColor: tag.color + '20', color: tag.color, borderColor: tag.color + '40' } : {}"
                    >
                        <span class="size-2 rounded-full" :style="{ backgroundColor: tag.color }" />
                        {{ tag.name }}
                    </button>
                </template>

                <div class="ml-auto flex items-center gap-1.5">
                    <button
                        @click="toggleSort"
                        class="border-border bg-popover hover:bg-muted text-muted-foreground inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                    >
                        <ArrowUpDown :size="11" />
                        {{ (filters?.sort_order ?? 'desc') === 'desc' ? 'Newest' : 'Oldest' }}
                    </button>
                    <button
                        v-if="hasActiveFilters"
                        @click="clearFilters"
                        class="text-destructive hover:text-destructive/80 inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                    >
                        <X :size="11" />
                        Clear
                    </button>
                </div>
            </div>
        </div>

        <!-- Dense rows -->
        <div v-if="notes && notes.length > 0" class="divide-border divide-y">
            <div
                v-for="note in notes"
                :key="note.id"
                class="tv-row group relative flex items-center gap-3 px-1 py-2.5"
            >
                <Star
                    v-if="note.is_favorite"
                    :size="14"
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
                        <Globe v-if="note.is_public" :size="11" class="text-primary shrink-0" />
                    </div>
                    <p class="text-muted-foreground/70 truncate text-xs">
                        {{ stripHtml(note.description) || 'No description' }}
                    </p>
                </div>

                <!-- Tags (hidden on small screens) -->
                <div class="hidden shrink-0 items-center gap-1 md:flex">
                    <span
                        v-for="tag in note.tags.slice(0, 2)"
                        :key="tag.id"
                        class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-medium"
                        :style="{ backgroundColor: tag.color + '18', color: tag.color }"
                    >
                        <span class="size-1.5 rounded-full" :style="{ backgroundColor: tag.color }" />
                        {{ tag.name }}
                    </span>
                    <span v-if="note.tags.length > 2" class="text-muted-foreground/70 text-[10px]">
                        +{{ note.tags.length - 2 }}
                    </span>
                </div>

                <!-- Date -->
                <span class="text-muted-foreground/70 hidden shrink-0 font-mono text-xs tabular-nums sm:block">
                    {{ formatDate(note.updated_at) }}
                </span>

                <!-- Revealed action: edit (above the stretched link via z-10) -->
                <div class="tv-row-actions relative z-10 flex shrink-0 items-center gap-0.5">
                    <Link
                        :href="notesRoute.edit(note.id).url"
                        class="text-muted-foreground hover:text-foreground hover:bg-popover rounded-md p-1.5 transition-colors"
                        title="Edit note"
                    >
                        <Pencil :size="13" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="bg-card mt-2 flex flex-col items-center justify-center rounded-lg p-12"
        >
            <div class="border-border bg-popover mb-4 flex h-14 w-14 items-center justify-center rounded-lg border">
                <BookOpen :size="26" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No notes found</h3>
            <p class="text-muted-foreground/70 mb-5 text-sm">
                {{ hasActiveFilters ? 'Try adjusting your filters' : 'Create your first note to get started' }}
            </p>
            <div class="flex items-center gap-2">
                <button
                    v-if="hasActiveFilters"
                    @click="clearFilters"
                    class="border-border bg-popover hover:bg-muted rounded-md border px-3 py-1.5 text-sm text-muted-foreground transition-colors"
                >
                    Clear Filters
                </button>
                <Link v-if="!hasActiveFilters" :href="notesRoute.create().url">
                    <Button size="sm">
                        <Plus :size="15" />
                        Create Note
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Pagination -->
        <div
            v-if="pagination && pagination.totalPages > 1"
            class="mt-6 flex items-center justify-center gap-1"
        >
            <Link
                v-for="page in pagination.totalPages"
                :key="page"
                :href="notesRoute.index({ query: { ...filters, page } }).url"
                class="flex h-8 w-8 items-center justify-center rounded-md text-xs font-medium transition-colors"
                :class="pagination.page === page
                    ? 'bg-primary text-white'
                    : ' bg-card text-muted-foreground hover:bg-muted '"
            >
                {{ page }}
            </Link>
        </div>
    </FluidAppLayout>
</template>
