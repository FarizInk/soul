<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Plus,
    Trash2,
    Pencil,
    Search,
    ArrowUpDown,
    Folder,
} from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import { resolveTagColor } from '@/lib/tagColor';
import tagsRoute from '@/routes/tags';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tags', href: tagsRoute.index().url },
];

const props = defineProps<{
    tags?: Array<{
        id: string;
        tag: string;
        name: string;
        color: string;
        notes_count: number;
    }>;
    filters?: {
        search: string;
        order_by: string;
        order_direction: string;
    };
}>();

// Search
const searchQuery = ref(props.filters?.search ?? '');
let searchTimer: ReturnType<typeof setTimeout> | null = null;

const applyFilters = (overrides: Record<string, string | null> = {}) => {
    const params: Record<string, string | null> = {
        search: searchQuery.value || null,
        order_by: props.filters?.order_by ?? 'created_at',
        order_direction: props.filters?.order_direction ?? 'desc',
        ...overrides,
    };

    const cleaned: Record<string, string> = {};
    for (const [key, value] of Object.entries(params)) {
        if (value !== null && value !== '') {
            cleaned[key] = value;
        }
    }

    router.get(tagsRoute.index().url, cleaned, {
        preserveState: true,
        preserveScroll: true,
    });
};

const debouncedSearch = () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 300);
};

const toggleSort = () => {
    const current = props.filters?.order_direction ?? 'desc';
    applyFilters({ order_direction: current === 'desc' ? 'asc' : 'desc' });
};

const deleteTag = (tag: { tag: string; name: string }) => {
    if (confirm(`Delete tag "${tag.name}"?`)) {
        router.delete(tagsRoute.destroy(tag.tag).url);
    }
};
</script>

<template>
    <Head title="Tags" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Unified toolbar: title + count + search + sort + action in one bar -->
        <div class="bg-card mb-4 flex flex-wrap items-center gap-2 rounded-lg p-2.5 border border-border">
            <div class="flex items-center gap-2 pr-1">
                <h1 class="text-ink text-base font-bold">Tags</h1>
                <span class="text-ink-muted font-mono text-xs tabular-nums">
                    {{ tags?.length ?? 0 }}
                </span>
            </div>
            <div class="relative min-w-[160px] flex-1">
                <Search :size="15" class="text-muted-foreground/70 absolute left-2.5 top-1/2 -translate-y-1/2" />
                <input
                    v-model="searchQuery"
                    @input="debouncedSearch"
                    type="text"
                    placeholder="Search tags..."
                    class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border py-1.5 pr-3 pl-8 text-sm transition-colors focus:ring-2 focus:outline-none"
                />
            </div>
            <button
                @click="toggleSort"
                class="border-border bg-popover hover:bg-muted text-muted-foreground inline-flex items-center gap-1 rounded-md border px-2.5 py-1.5 text-xs font-medium transition-colors"
            >
                <ArrowUpDown :size="12" />
                {{ (filters?.order_direction ?? 'desc') === 'desc' ? 'Newest' : 'Oldest' }}
            </button>
            <Button size="sm" as-child class="ml-auto">
                <Link :href="tagsRoute.create().url">
                    <Plus :size="15" />
                    New Tag
                </Link>
            </Button>
        </div>

        <!-- Tags grid (compact cells) -->
        <div
            v-if="tags && tags.length > 0"
            class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4"
        >
            <div
                v-for="tag in tags"
                :key="tag.id"
                class="bg-card group relative overflow-hidden rounded-lg p-3 transition-colors hover:bg-muted border border-border"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="mb-0.5 flex items-center gap-2">
                            <div
                                class="size-2.5 shrink-0 rounded-full"
                                :style="{ backgroundColor: resolveTagColor(tag.color) }"
                            />
                            <h3 class="text-foreground truncate text-sm font-semibold">{{ tag.name }}</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <p class="text-muted-foreground/70 font-mono text-[10px]">@{{ tag.tag }}</p>
                            <span class="text-muted-foreground/70 font-mono text-[10px] tabular-nums">
                                {{ tag.notes_count }} note{{ tag.notes_count !== 1 ? 's' : '' }}
                            </span>
                        </div>
                    </div>
                    <!-- Hover actions -->
                    <div class="flex shrink-0 items-center gap-0.5 opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100">
                        <Link
                            :href="tagsRoute.edit(tag.tag).url"
                            class="text-muted-foreground hover:text-foreground hover:bg-popover flex size-7 items-center justify-center rounded-md transition-colors"
                            title="Edit tag"
                        >
                            <Pencil :size="12" />
                        </Link>
                        <button
                            @click.stop="deleteTag(tag)"
                            class="text-muted-foreground hover:bg-destructive/10 hover:text-destructive flex size-7 items-center justify-center rounded-md transition-colors"
                            title="Delete tag"
                        >
                            <Trash2 :size="12" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="bg-card mt-2 flex flex-col items-center justify-center rounded-lg p-12 border border-border"
        >
            <div class="border-border bg-popover mb-4 flex h-14 w-14 items-center justify-center rounded-lg border">
                <Folder :size="26" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No tags yet</h3>
            <p class="text-muted-foreground/70 mb-5 text-sm">Create tags to organize your notes</p>
            <Button size="sm" as-child>
                <Link :href="tagsRoute.create().url">
                    <Plus :size="15" />
                    Create Tag
                </Link>
            </Button>
        </div>

    </FluidAppLayout>
</template>
