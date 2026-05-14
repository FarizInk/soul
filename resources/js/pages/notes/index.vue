<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    BookOpen,
    Plus,
    Star,
    ExternalLink,
    Tag as TagIcon,
    Search,
    SlidersHorizontal,
    ArrowUpDown,
    Globe,
    Lock,
    X,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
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

    // Remove null values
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
    return f && (f.search || f.is_public || f.is_favorite || f.tag || f.sort_by !== 'updated_at' || f.sort_order !== 'desc');
});

const stripHtml = (html: string | null): string => {
    if (!html) return '';
    return html.replace(/<[^>]*>/g, '').slice(0, 120);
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

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between py-4">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50" />
                            <div class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <BookOpen :size="26" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl">Notes</h1>
                            <p class="text-themed-secondary text-sm">
                                {{ pagination?.total ?? 0 }} note{{ (pagination?.total ?? 0) !== 1 ? 's' : '' }}
                            </p>
                        </div>
                    </div>
                    <Link :href="notesRoute.create().url">
                        <Button class="border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] text-white hover:shadow-xl hover:shadow-[#A855F7]/30">
                            <Plus class="mr-2 size-4" />
                            New Note
                        </Button>
                    </Link>
                </header>

                <!-- Search & Filters -->
                <div class="animate-fade-in mb-6 space-y-3" style="--delay: 0.05s">
                    <!-- Search Bar -->
                    <div class="relative">
                        <Search :size="18" class="text-themed-quaternary absolute left-4 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search notes..."
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border py-3 pl-11 pr-10 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                        />
                        <button
                            v-if="searchQuery"
                            @click="searchQuery = ''; applyFilters({ search: null })"
                            class="text-themed-quaternary hover:text-themed-secondary absolute right-3 top-1/2 -translate-y-1/2 transition-colors"
                        >
                            <X :size="16" />
                        </button>
                    </div>

                    <!-- Filter Chips -->
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            @click="toggleFilter('is_favorite', 'true')"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all duration-200"
                            :class="filters?.is_favorite === 'true'
                                ? 'border-amber-500/30 bg-amber-500/10 text-amber-500'
                                : 'border-themed bg-themed-input text-themed-secondary hover:bg-themed-hover'"
                        >
                            <Star :size="12" :class="filters?.is_favorite === 'true' ? 'fill-amber-500' : ''" />
                            Favorites
                        </button>

                        <button
                            @click="toggleFilter('is_public', 'true')"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all duration-200"
                            :class="filters?.is_public === 'true'
                                ? 'border-blue-500/30 bg-blue-500/10 text-blue-500'
                                : 'border-themed bg-themed-input text-themed-secondary hover:bg-themed-hover'"
                        >
                            <Globe :size="12" />
                            Public
                        </button>

                        <button
                            @click="toggleFilter('is_public', 'false')"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-all duration-200"
                            :class="filters?.is_public === 'false'
                                ? 'border-purple-500/30 bg-purple-500/10 text-purple-500'
                                : 'border-themed bg-themed-input text-themed-secondary hover:bg-themed-hover'"
                        >
                            <Lock :size="12" />
                            Private
                        </button>

                        <!-- Tag Filters -->
                        <template v-if="allTags && allTags.length > 0">
                            <div class="border-themed mx-1 h-4 w-px bg-current opacity-30" />
                            <button
                                v-for="tag in allTags"
                                :key="tag.id"
                                @click="toggleTag(tag.id)"
                                class="inline-flex items-center gap-1 rounded-full border px-3 py-1.5 text-xs font-medium transition-all duration-200"
                                :class="filters?.tag === tag.id
                                    ? 'border-transparent'
                                    : 'border-themed bg-themed-input hover:bg-themed-hover'"
                                :style="filters?.tag === tag.id ? { backgroundColor: tag.color + '20', color: tag.color, borderColor: tag.color + '40' } : {}"
                            >
                                <TagIcon :size="10" />
                                {{ tag.name }}
                            </button>
                        </template>

                        <!-- Sort & Clear -->
                        <div class="ml-auto flex items-center gap-2">
                            <button
                                @click="toggleSort"
                                class="inline-flex items-center gap-1.5 rounded-full border border-themed bg-themed-input px-3 py-1.5 text-xs font-medium text-themed-secondary transition-all duration-200 hover:bg-themed-hover"
                            >
                                <ArrowUpDown :size="12" />
                                {{ (filters?.sort_order ?? 'desc') === 'desc' ? 'Newest' : 'Oldest' }}
                            </button>
                            <button
                                v-if="hasActiveFilters"
                                @click="clearFilters"
                                class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-medium text-red-400 transition-colors hover:text-red-300"
                            >
                                <X :size="12" />
                                Clear
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Notes Grid -->
                <div
                    v-if="notes && notes.length > 0"
                    class="animate-fade-in grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    style="--delay: 0.1s"
                >
                    <Link
                        v-for="note in notes"
                        :key="note.id"
                        :href="notesRoute.show(note.id).url"
                        class="group card-themed hover:bg-themed-hover hover:border-themed relative overflow-hidden rounded-2xl p-5 backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5"
                    >
                        <!-- Top row: name + badges -->
                        <div class="mb-3 flex items-start justify-between gap-2">
                            <h3 class="text-themed-primary min-w-0 truncate text-sm font-semibold">{{ note.name }}</h3>
                            <div class="flex shrink-0 items-center gap-1">
                                <Star v-if="note.is_favorite" :size="14" class="fill-amber-500 text-amber-500" />
                                <Globe v-if="note.is_public" :size="12" class="text-blue-400" />
                            </div>
                        </div>

                        <!-- Description preview -->
                        <p class="text-themed-tertiary mb-3 line-clamp-2 text-xs leading-relaxed">
                            {{ stripHtml(note.description) || 'No description' }}
                        </p>

                        <!-- Tags -->
                        <div v-if="note.tags.length > 0" class="mb-3 flex flex-wrap gap-1.5">
                            <span
                                v-for="tag in note.tags.slice(0, 3)"
                                :key="tag.id"
                                class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-[10px] font-medium"
                                :style="{ backgroundColor: tag.color + '15', color: tag.color }"
                            >
                                {{ tag.name }}
                            </span>
                            <span v-if="note.tags.length > 3" class="text-themed-quaternary text-[10px]">
                                +{{ note.tags.length - 3 }}
                            </span>
                        </div>

                        <!-- Bottom row: link + date -->
                        <div class="flex items-center justify-between">
                            <div v-if="note.link" class="text-themed-quaternary flex items-center gap-1 text-[10px]">
                                <ExternalLink :size="10" />
                                <span class="max-w-[120px] truncate">{{ note.link }}</span>
                            </div>
                            <span v-else class="text-[10px]">&nbsp;</span>
                            <span class="text-themed-quaternary text-[10px]">{{ formatDate(note.updated_at) }}</span>
                        </div>
                    </Link>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="card-themed animate-fade-in flex flex-col items-center justify-center rounded-2xl p-12 backdrop-blur-xl"
                    style="--delay: 0.1s"
                >
                    <div class="bg-themed-input border-themed mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border">
                        <BookOpen :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-themed-primary mb-2 text-xl font-bold">No notes found</h3>
                    <p class="text-themed-tertiary mb-6">
                        {{ hasActiveFilters ? 'Try adjusting your filters' : 'Get started by creating your first note' }}
                    </p>
                    <div class="flex items-center gap-3">
                        <button
                            v-if="hasActiveFilters"
                            @click="clearFilters"
                            class="rounded-xl border border-themed bg-themed-input px-4 py-2 text-sm text-themed-secondary transition-colors hover:bg-themed-hover"
                        >
                            Clear Filters
                        </button>
                        <Link v-if="!hasActiveFilters" :href="notesRoute.create().url">
                            <Button class="border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] text-white hover:shadow-xl hover:shadow-[#A855F7]/30">
                                <Plus class="mr-2 size-4" />
                                Create Note
                            </Button>
                        </Link>
                    </div>
                </div>

                <!-- Pagination -->
                <div
                    v-if="pagination && pagination.totalPages > 1"
                    class="animate-fade-in mt-8 flex items-center justify-center gap-2"
                    style="--delay: 0.2s"
                >
                    <Link
                        v-for="page in pagination.totalPages"
                        :key="page"
                        :href="notesRoute.index({ query: { ...filters, page } }).url"
                        class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-medium transition-all duration-200"
                        :class="pagination.page === page
                            ? 'bg-gradient-to-br from-[#A855F7] to-[#9333EA] text-white shadow-lg shadow-[#A855F7]/20'
                            : 'card-themed border-themed border text-themed-secondary hover:bg-themed-hover'"
                    >
                        {{ page }}
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
