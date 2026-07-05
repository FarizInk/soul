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
    FileText,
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
import AppLayout from '@/layouts/AppLayout.vue';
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

    <AppLayout :breadcrumbs="breadcrumbs">
                <!-- Header -->
                <header class="animate-fade-in mb-6 flex items-center justify-between flex-wrap gap-4 py-6">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
                            <Folder :size="22" class="text-primary-foreground" />
                        </div>
                        <div>
                            <h1 class="text-foreground text-2xl font-black tracking-tight sm:text-3xl">Tags</h1>
                            <p class="text-muted-foreground text-sm">{{ tags?.length ?? 0 }} tag{{ (tags?.length ?? 0) !== 1 ? 's' : '' }}</p>
                        </div>
                    </div>
                    <Button @click="openCreateModal">
                        <Plus class="mr-2 size-4" />
                        New Tag
                    </Button>
                </header>

                <!-- Search & Sort -->
                <div class="animate-fade-in mb-6 flex items-center gap-3 flex-wrap" style="--delay: 0.05s">
                    <div class="relative flex-1">
                        <Search :size="16" class="text-muted-foreground/70 absolute left-4 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="searchQuery"
                            @input="debouncedSearch"
                            type="text"
                            placeholder="Search tags..."
                            class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                        />
                    </div>
                    <button
                        @click="toggleSort"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-border bg-popover px-3 py-2.5 text-xs font-medium text-muted-foreground transition-all hover:bg-muted"
                    >
                        <ArrowUpDown :size="12" />
                        {{ (filters?.order_direction ?? 'desc') === 'desc' ? 'Newest' : 'Oldest' }}
                    </button>
                </div>

                <!-- Tags Grid -->
                <div
                    v-if="tags && tags.length > 0"
                    class="animate-fade-in grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
                    style="--delay: 0.1s"
                >
                    <div
                        v-for="tag in tags"
                        :key="tag.id"
                        class="bg-card border border-border rounded-lg group relative overflow-hidden p-4 transition-all duration-200"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="mb-1 flex items-center gap-2">
                                    <div
                                        class="h-3 w-3 shrink-0 rounded-full"
                                        :style="{ backgroundColor: tag.color }"
                                    />
                                    <h3 class="text-foreground truncate text-sm font-semibold">{{ tag.name }}</h3>
                                </div>
                                <p class="text-muted-foreground/70 mb-2 font-mono text-[10px]">@{{ tag.tag }}</p>
                                <div class="flex items-center gap-1 text-[10px]">
                                    <FileText :size="10" class="text-muted-foreground/70" />
                                    <span class="text-muted-foreground/70">{{ tag.notes_count }} note{{ tag.notes_count !== 1 ? 's' : '' }}</span>
                                </div>
                            </div>
                            <!-- Actions -->
                            <div class="flex items-center gap-0.5 opacity-0 transition-opacity group-hover:opacity-100">
                                <button
                                    @click.stop="openEditModal(tag)"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-muted-foreground/70 transition-colors hover:bg-muted hover:text-foreground"
                                >
                                    <Pencil :size="12" />
                                </button>
                                <button
                                    @click.stop="deleteTag(tag)"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-muted-foreground/70 transition-colors hover:bg-red-500/10 hover:text-red-400"
                                >
                                    <Trash2 :size="12" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-card border border-border rounded-lg animate-fade-in flex flex-col items-center justify-center p-12" style="--delay: 0.1s">
                    <div class="bg-popover border-border mb-4 flex h-16 w-16 items-center justify-center rounded-xl border">
                        <Folder :size="32" class="text-muted-foreground/70" />
                    </div>
                    <h3 class="text-foreground mb-2 text-xl font-bold">No tags yet</h3>
                    <p class="text-muted-foreground/70 mb-6">Create tags to organize your notes</p>
                    <Button @click="openCreateModal">
                        <Plus class="mr-2 size-4" />
                        Create Tag
                    </Button>
                </div>

                <!-- Create Modal -->
                <Dialog :open="isCreateModalOpen" @update:open="isCreateModalOpen = $event">
                    <DialogContent class="bg-card border border-border rounded-lg border-border max-w-md">
                        <DialogHeader>
                            <DialogTitle class="text-foreground">Create Tag</DialogTitle>
                            <DialogDescription class="text-muted-foreground">Add a new tag to organize your content</DialogDescription>
                        </DialogHeader>

                        <div class="space-y-4 py-2">
                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Tag ID *</label>
                                <input
                                    v-model="createForm.tag"
                                    type="text"
                                    placeholder="e.g., work, personal, ideas"
                                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-2.5 font-mono text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                    :class="{ 'border-red-500/50': createForm.errors.tag }"
                                />
                                <p v-if="createForm.errors.tag" class="text-xs text-red-400">{{ createForm.errors.tag }}</p>
                                <p class="text-muted-foreground/70 text-[10px]">Unique identifier (lowercase, no spaces)</p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Display Name *</label>
                                <input
                                    v-model="createForm.name"
                                    type="text"
                                    placeholder="e.g., Work, Personal, Ideas"
                                    class="bg-popover border-border text-foreground placeholder:text-muted-foreground/70 w-full rounded-xl border px-4 py-2.5 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                    :class="{ 'border-red-500/50': createForm.errors.name }"
                                />
                                <p v-if="createForm.errors.name" class="text-xs text-red-400">{{ createForm.errors.name }}</p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Color</label>
                                <div class="flex items-center gap-3">
                                    <input
                                        v-model="createForm.color"
                                        type="color"
                                        class="border-border bg-popover h-10 w-14 cursor-pointer rounded-lg border-2 focus:outline-none"
                                    />
                                    <span class="text-muted-foreground font-mono text-xs">{{ createForm.color }}</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="preset in colorPresets"
                                        :key="preset"
                                        @click="createForm.color = preset"
                                        class="h-6 w-6 rounded-md border-2 transition-transform hover:scale-110"
                                        :class="createForm.color === preset ? 'ring-2 ring-white ring-offset-1 ring-offset-background border-transparent' : 'border-border'"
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
                    <DialogContent class="bg-card border border-border rounded-lg border-border max-w-md">
                        <DialogHeader>
                            <DialogTitle class="text-foreground">Edit Tag</DialogTitle>
                            <DialogDescription class="text-muted-foreground">Update "{{ editForm.name }}"</DialogDescription>
                        </DialogHeader>

                        <div class="space-y-4 py-2">
                            <div class="space-y-2">
                                <label class="text-muted-foreground text-sm font-medium">Tag ID</label>
                                <div class="bg-popover border-border rounded-lg border px-4 py-2.5">
                                    <span class="text-muted-foreground/70 font-mono text-sm">{{ editForm.tag }}</span>
                                </div>
                                <p class="text-muted-foreground/70 text-[10px]">Cannot be changed</p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Display Name *</label>
                                <input
                                    v-model="editForm.name"
                                    type="text"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-4 py-2.5 text-sm transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                />
                            </div>

                            <div class="space-y-2">
                                <label class="text-foreground text-sm font-medium block mb-1.5">Color</label>
                                <div class="flex items-center gap-3">
                                    <input
                                        v-model="editForm.color"
                                        type="color"
                                        class="border-border bg-popover h-10 w-14 cursor-pointer rounded-lg border-2 focus:outline-none"
                                    />
                                    <span class="text-muted-foreground font-mono text-xs">{{ editForm.color }}</span>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="preset in colorPresets"
                                        :key="preset"
                                        @click="editForm.color = preset"
                                        class="h-6 w-6 rounded-md border-2 transition-transform hover:scale-110"
                                        :class="editForm.color === preset ? 'ring-2 ring-white ring-offset-1 ring-offset-background border-transparent' : 'border-border'"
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
        </AppLayout>
</template>
