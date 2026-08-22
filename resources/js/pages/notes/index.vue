<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpen,
    Plus,
    Star,
    Search,
    X,
    Pin,
    Tag as TagIcon,
    ChevronDown,
    Check,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import NoteCard from '@/components/NoteCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { Select, SelectItem } from '@/components/ui/select';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import { resolveTagColor } from '@/lib/tagColor';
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
        is_pinned: boolean;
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

// --- Filter state -----------------------------------------------------------

// Scope: mutually-exclusive All/Public/Private (single param `is_public`).
// 'all' → no is_public param; 'true'/'false' → the literal sent to backend.
const scope = computed({
    get: () => {
        const v = props.filters?.is_public;
        return v === 'true' ? 'public' : v === 'false' ? 'private' : 'all';
    },
    set: (val: string) => {
        const mapped = val === 'public' ? 'true' : val === 'private' ? 'false' : null;
        applyFilters({ is_public: mapped });
    },
});

// Sort: one control for both sort_by + sort_order. Values encode the pair.
const sort = computed({
    get: () => {
        const by = props.filters?.sort_by ?? 'created_at';
        const dir = props.filters?.sort_order ?? 'desc';
        if (by === 'name') return 'name';
        if (by === 'updated_at') return dir === 'asc' ? 'updated-asc' : 'updated-desc';
        return dir === 'asc' ? 'created-asc' : 'created-desc';
    },
    set: (val: string) => {
        const pair: Record<string, { by: string; dir: string }> = {
            'updated-desc': { by: 'updated_at', dir: 'desc' },
            'updated-asc': { by: 'updated_at', dir: 'asc' },
            'created-desc': { by: 'created_at', dir: 'desc' },
            'created-asc': { by: 'created_at', dir: 'asc' },
            'name': { by: 'name', dir: 'asc' },
        };
        const p = pair[val] ?? pair['created-desc'];
        applyFilters({ sort_by: p.by, sort_order: p.dir });
    },
});

const sortOptions: { value: string; label: string }[] = [
    { value: 'updated-desc', label: 'Recently updated' },
    { value: 'created-desc', label: 'Recently created' },
    { value: 'name', label: 'Name (A–Z)' },
];

// Favorites: binary toggle chip.
const favoritesOnly = computed(() => props.filters?.is_favorite === 'true');

// Tag: single select (backend is single tag param). We track the selected tag
// object for the removable chip label/color.
const selectedTag = computed(() =>
    props.allTags?.find((t) => t.id === props.filters?.tag) ?? null,
);

// Search (local debounce, preserves query string state).
const searchQuery = ref(props.filters?.search ?? '');
let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters({ search: searchQuery.value || null }), 300);
});

const applyFilters = (overrides: Record<string, string | null> = {}) => {
    const params: Record<string, string | null> = {
        search: searchQuery.value || null,
        is_public: props.filters?.is_public ?? null,
        is_favorite: props.filters?.is_favorite ?? null,
        tag: props.filters?.tag ?? null,
        sort_by: props.filters?.sort_by ?? 'created_at',
        sort_order: props.filters?.sort_order ?? 'desc',
        ...overrides,
    };

    const cleaned: Record<string, string> = {};
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== '') cleaned[key] = value;
    }

    router.get(notesRoute.index().url, cleaned, {
        preserveState: true,
        preserveScroll: true,
    });
};

const toggleFavorites = () =>
    applyFilters({ is_favorite: favoritesOnly.value ? null : 'true' });

const selectTag = (tagId: string) =>
    applyFilters({ tag: props.filters?.tag === tagId ? null : tagId });

const clearFilters = () => {
    searchQuery.value = '';
    applyFilters({
        search: null,
        is_public: null,
        is_favorite: null,
        tag: null,
        sort_by: 'created_at',
        sort_order: 'desc',
    });
};

// Active filters for removable chips. Defaults match the backend defaults
// (created_at/desc), so a clean state produces zero chips — fixes the old
// hasActiveFilters-always-true bug.
const activeFilters = computed(() => {
    const f = props.filters;
    const chips: { key: string; label: string; onClear: () => void }[] = [];
    if (!f) return chips;
    if (f.search) chips.push({ key: 'search', label: `"${f.search}"`, onClear: () => { searchQuery.value = ''; applyFilters({ search: null }); } });
    if (f.is_public === 'true') chips.push({ key: 'scope', label: 'Public', onClear: () => applyFilters({ is_public: null }) });
    if (f.is_public === 'false') chips.push({ key: 'scope', label: 'Private', onClear: () => applyFilters({ is_public: null }) });
    if (f.is_favorite === 'true') chips.push({ key: 'fav', label: 'Favorites', onClear: () => applyFilters({ is_favorite: null }) });
    if (f.tag && selectedTag.value) chips.push({ key: 'tag', label: selectedTag.value.name, onClear: () => applyFilters({ tag: null }) });
    const isDefaultSort = (f.sort_by ?? 'created_at') === 'created_at' && (f.sort_order ?? 'desc') === 'desc';
    if (!isDefaultSort) {
        const opt = sortOptions.find((o) => o.value === sort.value);
        chips.push({ key: 'sort', label: opt?.label ?? 'Sort', onClear: () => applyFilters({ sort_by: 'created_at', sort_order: 'desc' }) });
    }
    return chips;
});

const hasActiveFilters = computed(() => activeFilters.value.length > 0);

// --- Pinned / regular split -------------------------------------------------

const pinnedNotes = computed(() => props.notes?.filter((n) => n.is_pinned) ?? []);
const regularNotes = computed(() => props.notes?.filter((n) => !n.is_pinned) ?? []);

// --- Helpers ----------------------------------------------------------------

const deleteNote = (note: { id: string; name: string }) => {
    if (confirm(`Delete "${note.name}"? This cannot be undone.`)) {
        router.delete(notesRoute.destroy(note.id).url, { preserveScroll: true });
    }
};

const togglePin = (note: { id: string; is_pinned: boolean }) => {
    router.patch(notesRoute.togglePin(note.id).url, {}, {
        preserveScroll: true,
        preserveState: true,
    });
};
</script>

<template>
    <Head title="Notes" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <PageHeader title="Notes" :count="pagination?.total ?? 0" borderless>
            <template #actions>
                <div class="relative min-w-[160px] flex-1">
                    <Search :size="15" class="text-ink-muted absolute left-2.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search notes..."
                        class="bg-card border-border text-ink placeholder:text-ink-muted focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border py-1.5 pr-8 pl-8 text-sm transition-colors focus:ring-2 focus:outline-none"
                    />
                    <button
                        v-if="searchQuery"
                        @click="searchQuery = ''; applyFilters({ search: null })"
                        class="text-ink-muted hover:text-ink absolute top-1/2 right-2 -translate-y-1/2 rounded p-0.5 transition-colors"
                    >
                        <X :size="13" />
                    </button>
                </div>
                <Link :href="notesRoute.create().url">
                    <button class="bg-primary hover:bg-primary-hover text-primary-foreground flex items-center gap-2 rounded-pill px-3 py-1.5 text-sm font-medium transition-colors">
                        <Plus :size="15" />
                        New Note
                    </button>
                </Link>
            </template>

            <template #filters>
                <!-- Scope: All / Public / Private -->
                <Select v-model="scope">
                    <SelectItem value="all">All notes</SelectItem>
                    <SelectItem value="public">Public</SelectItem>
                    <SelectItem value="private">Private</SelectItem>
                </Select>

                <!-- Favorites toggle -->
                <button
                    @click="toggleFavorites"
                    class="inline-flex items-center gap-1.5 rounded-pill px-2.5 py-1.5 text-xs font-medium transition-colors"
                    :class="favoritesOnly
                        ? 'bg-gold/15 text-gold'
                        : 'bg-surface-2 text-ink-muted hover:bg-surface-3'"
                >
                    <Star :size="12" :class="favoritesOnly ? 'fill-gold' : ''" />
                    Favorites
                </button>

                <!-- Tag dropdown -->
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <button
                            class="bg-surface-2 hover:bg-surface-3 text-ink-muted inline-flex items-center gap-1.5 rounded-pill px-2.5 py-1.5 text-xs font-medium transition-colors"
                            :class="selectedTag ? 'bg-primary/10 text-primary' : ''"
                        >
                            <TagIcon :size="12" />
                            {{ selectedTag ? selectedTag.name : 'Tag' }}
                            <ChevronDown :size="11" class="opacity-60" />
                        </button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent class="max-h-64 w-52 overflow-y-auto">
                        <DropdownMenuLabel>Filter by tag</DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            v-for="tag in allTags"
                            :key="tag.id"
                            @select="selectTag(tag.id)"
                            class="gap-2"
                        >
                            <span class="size-2 rounded-full" :style="{ backgroundColor: resolveTagColor(tag.color) }" />
                            <span class="flex-1">{{ tag.name }}</span>
                            <Check v-if="filters?.tag === tag.id" :size="13" class="text-primary" />
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            v-if="selectedTag"
                            @select="selectTag(filters!.tag!)"
                            class="text-danger justify-center"
                        >
                            Clear tag
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>

                <div class="ml-auto flex items-center gap-1.5">
                    <!-- Sort -->
                    <Select v-model="sort">
                        <SelectItem v-for="opt in sortOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </SelectItem>
                    </Select>
                </div>
            </template>
        </PageHeader>

        <!-- Active filter chips -->
        <div
            v-if="hasActiveFilters"
            class="mb-4 flex flex-wrap items-center gap-1.5"
        >
            <span
                v-for="chip in activeFilters"
                :key="chip.key"
                class="bg-surface-2 text-ink-muted inline-flex items-center gap-1.5 rounded-pill px-2 py-0.5 text-xs"
            >
                {{ chip.label }}
                <button
                    @click="chip.onClear"
                    class="hover:text-ink rounded p-0.5 transition-colors"
                >
                    <X :size="11" />
                </button>
            </span>
            <button
                @click="clearFilters"
                class="text-danger hover:text-danger/80 ml-1 text-xs font-medium transition-colors"
            >
                Clear all
            </button>
        </div>

        <!-- Pinned section -->
        <section v-if="pinnedNotes.length > 0" class="mb-6">
            <div class="mb-2 flex items-center gap-1.5">
                <Pin :size="12" class="text-primary" />
                <h2 class="text-ink-muted text-[11px] font-semibold tracking-wide uppercase">
                    Pinned
                </h2>
            </div>
            <div class="space-y-2">
                <article
                    v-for="note in pinnedNotes"
                    :key="note.id"
                    class="tv-card group relative overflow-hidden rounded-lg bg-primary/5 p-3"
                >
                    <NoteCard
                        :note="note"
                        @delete="deleteNote"
                        @toggle-pin="togglePin"
                    />
                </article>
            </div>
        </section>

        <!-- Regular notes -->
        <section v-if="regularNotes.length > 0">
            <div v-if="pinnedNotes.length > 0" class="mb-2">
                <h2 class="text-ink-muted text-[11px] font-semibold tracking-wide uppercase">
                    All notes
                </h2>
            </div>
            <div class="space-y-2">
                <article
                    v-for="note in regularNotes"
                    :key="note.id"
                    class="tv-card bg-card group relative overflow-hidden rounded-lg p-3"
                >
                    <NoteCard
                        :note="note"
                        @delete="deleteNote"
                        @toggle-pin="togglePin"
                    />
                </article>
            </div>
        </section>

        <!-- Empty state -->
        <EmptyState
            v-if="!notes || notes.length === 0"
            :icon="BookOpen"
            title="No notes found"
            :description="hasActiveFilters ? 'Try adjusting your filters' : 'Create your first note to get started'"
            borderless
        >
            <template #actions>
                <button
                    v-if="hasActiveFilters"
                    @click="clearFilters"
                    class="bg-surface-2 hover:bg-surface-3 rounded-pill px-3 py-1.5 text-sm text-ink-muted transition-colors"
                >
                    Clear Filters
                </button>
                <Link v-if="!hasActiveFilters" :href="notesRoute.create().url">
                    <Button size="sm">
                        <Plus :size="15" />
                        Create Note
                    </Button>
                </Link>
            </template>
        </EmptyState>

        <!-- Pagination -->
        <div
            v-if="pagination && pagination.totalPages > 1"
            class="mt-6 flex items-center justify-center gap-1"
        >
            <Link
                v-for="page in pagination.totalPages"
                :key="page"
                :href="notesRoute.index({ query: { ...filters, page } }).url"
                class="flex h-8 w-8 items-center justify-center rounded-pill text-xs font-medium transition-colors"
                :class="pagination.page === page
                    ? 'bg-primary text-primary-foreground'
                    : 'bg-card text-ink-muted hover:bg-surface-2 shadow-sm'"
            >
                {{ page }}
            </Link>
        </div>
    </FluidAppLayout>
</template>
