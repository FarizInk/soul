<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Plus,
    Folder,
    Trash2,
    Pencil,
    Save,
    X,
    Loader2,
    Search,
    ArrowUpDown,
} from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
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
let searchTimeout: ReturnType<typeof setTimeout> | null = null;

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
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => applyFilters(), 300);
};

const toggleSort = () => {
    const current = props.filters?.order_direction ?? 'desc';
    applyFilters({ order_direction: current === 'desc' ? 'asc' : 'desc' });
};

// Modal states
const isCreateModalOpen = ref(false);
const isEditModalOpen = ref(false);

const createForm = ref({
    tag: '',
    name: '',
    color: '#3B82F6',
    errors: {} as Record<string, string>,
    processing: false,
});

const editForm = ref({
    id: '',
    tag: '',
    name: '',
    color: '#3B82F6',
    errors: {} as Record<string, string>,
    processing: false,
});

const openCreateModal = () => {
    createForm.value = { tag: '', name: '', color: '#3B82F6', errors: {}, processing: false };
    isCreateModalOpen.value = true;
};

const openEditModal = (tag: any) => {
    editForm.value = { id: tag.id, tag: tag.tag, name: tag.name, color: tag.color, errors: {}, processing: false };
    isEditModalOpen.value = true;
};

const createTag = async () => {
    createForm.value.processing = true;
    createForm.value.errors = {};
    try {
        await axios.post(tagsRoute.store().url, {
            tag: createForm.value.tag,
            name: createForm.value.name,
            color: createForm.value.color,
        });
        isCreateModalOpen.value = false;
        router.reload({ only: ['tags'] });
    } catch (error: any) {
        if (error.response?.status === 422) {
            createForm.value.errors = error.response.data.errors;
        }
    } finally {
        createForm.value.processing = false;
    }
};

const updateTag = async () => {
    editForm.value.processing = true;
    editForm.value.errors = {};
    try {
        await axios.put(tagsRoute.update(editForm.value.tag).url, {
            name: editForm.value.name,
            color: editForm.value.color,
        });
        isEditModalOpen.value = false;
        router.reload({ only: ['tags'] });
    } catch (error: any) {
        if (error.response?.status === 422) {
            editForm.value.errors = error.response.data.errors;
        }
    } finally {
        editForm.value.processing = false;
    }
};

const deleteTag = (tag: any) => {
    if (confirm('Are you sure you want to delete this tag?')) {
        router.delete(tagsRoute.destroy(tag.id).url);
    }
};

const colorPresets = [
    '#3B82F6', '#EF4444', '#10B981', '#F59E0B', '#8B5CF6',
    '#EC4899', '#06B6D4', '#84CC16', '#F97316', '#6366F1',
    '#14B8A6', '#533afd',
];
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
            <Button size="sm" @click="openCreateModal" class="ml-auto">
                <Plus :size="15" />
                New Tag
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
                                :style="{ backgroundColor: tag.color }"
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
                        <button
                            @click.stop="openEditModal(tag)"
                            class="text-muted-foreground hover:text-foreground hover:bg-popover flex size-7 items-center justify-center rounded-md transition-colors"
                            title="Edit tag"
                        >
                            <Pencil :size="12" />
                        </button>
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
            <Button size="sm" @click="openCreateModal">
                <Plus :size="15" />
                Create Tag
            </Button>
        </div>

        <!-- Create Modal -->
        <Dialog :open="isCreateModalOpen" @update:open="isCreateModalOpen = $event">
            <DialogContent class="bg-card max-w-md rounded-lg border border-border">
                <DialogHeader>
                    <DialogTitle class="text-foreground">Create Tag</DialogTitle>
                    <DialogDescription class="text-muted-foreground">Add a new tag to organize your content</DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Tag ID *</label>
                        <input
                            v-model="createForm.tag"
                            type="text"
                            placeholder="e.g., work, personal, ideas"
                            class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 font-mono text-sm transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': createForm.errors.tag }"
                        />
                        <p v-if="createForm.errors.tag" class="text-destructive text-xs">{{ createForm.errors.tag }}</p>
                        <p class="text-muted-foreground/70 text-[10px]">Unique identifier (lowercase, no spaces)</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Display Name *</label>
                        <input
                            v-model="createForm.name"
                            type="text"
                            placeholder="e.g., Work, Personal, Ideas"
                            class="border-border bg-popover text-foreground placeholder:text-muted-foreground/70 focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 text-sm transition-colors focus:ring-2 focus:outline-none"
                            :class="{ 'border-destructive/50': createForm.errors.name }"
                        />
                        <p v-if="createForm.errors.name" class="text-destructive text-xs">{{ createForm.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Color</label>
                        <div class="flex items-center gap-3">
                            <input
                                v-model="createForm.color"
                                type="color"
                                class="border-border bg-popover h-10 w-14 cursor-pointer rounded-md border-2 focus:outline-none"
                            />
                            <span class="text-muted-foreground font-mono text-xs">{{ createForm.color }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="preset in colorPresets"
                                :key="preset"
                                @click="createForm.color = preset"
                                class="size-6 rounded-md border-2 transition-transform hover:scale-110"
                                :class="createForm.color === preset ? 'border-transparent ring-2 ring-white ring-offset-1 ring-offset-background' : 'border-border'"
                                :style="{ backgroundColor: preset }"
                            />
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="isCreateModalOpen = false">
                        <X :size="14" class="mr-1.5" />Cancel
                    </Button>
                    <Button type="button" :disabled="createForm.processing" @click="createTag">
                        <Loader2 v-if="createForm.processing" :size="14" class="mr-1.5 animate-spin" />
                        <Save v-else :size="14" class="mr-1.5" />
                        {{ createForm.processing ? 'Creating...' : 'Create' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog :open="isEditModalOpen" @update:open="isEditModalOpen = $event">
            <DialogContent class="bg-card max-w-md rounded-lg border border-border">
                <DialogHeader>
                    <DialogTitle class="text-foreground">Edit Tag</DialogTitle>
                    <DialogDescription class="text-muted-foreground">Update "{{ editForm.name }}"</DialogDescription>
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <div class="space-y-2">
                        <label class="text-muted-foreground text-sm font-medium">Tag ID</label>
                        <div class="border-border bg-popover rounded-md border px-4 py-2.5">
                            <span class="text-muted-foreground/70 font-mono text-sm">{{ editForm.tag }}</span>
                        </div>
                        <p class="text-muted-foreground/70 text-[10px]">Cannot be changed</p>
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Display Name *</label>
                        <input
                            v-model="editForm.name"
                            type="text"
                            class="border-border bg-popover text-foreground focus:border-primary/40 focus:ring-primary/15 w-full rounded-md border px-4 py-2.5 text-sm transition-colors focus:ring-2 focus:outline-none"
                        />
                    </div>

                    <div class="space-y-2">
                        <label class="text-foreground mb-1.5 block text-sm font-medium">Color</label>
                        <div class="flex items-center gap-3">
                            <input
                                v-model="editForm.color"
                                type="color"
                                class="border-border bg-popover h-10 w-14 cursor-pointer rounded-md border-2 focus:outline-none"
                            />
                            <span class="text-muted-foreground font-mono text-xs">{{ editForm.color }}</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="preset in colorPresets"
                                :key="preset"
                                @click="editForm.color = preset"
                                class="size-6 rounded-md border-2 transition-transform hover:scale-110"
                                :class="editForm.color === preset ? 'border-transparent ring-2 ring-white ring-offset-1 ring-offset-background' : 'border-border'"
                                :style="{ backgroundColor: preset }"
                            />
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button type="button" variant="outline" @click="isEditModalOpen = false">
                        <X :size="14" class="mr-1.5" />Cancel
                    </Button>
                    <Button type="button" :disabled="editForm.processing" @click="updateTag">
                        <Loader2 v-if="editForm.processing" :size="14" class="mr-1.5 animate-spin" />
                        <Save v-else :size="14" class="mr-1.5" />
                        {{ editForm.processing ? 'Saving...' : 'Save' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </FluidAppLayout>
</template>
