<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import {
    Plus,
    Folder,
    Trash2,
    Pencil,
    Palette,
    Save,
    X,
    Loader2,
    Hash,
    FileText,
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
    {
        title: 'Tags',
        href: tagsRoute.index().url,
    },
];

defineProps<{
    tags?: Array<{
        id: string;
        tag: string;
        name: string;
        color: string;
        notes_count: number;
    }>;
}>();

// Modal states
const isCreateModalOpen = ref(false);
const isEditModalOpen = ref(false);

// Forms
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

// Open create modal
const openCreateModal = () => {
    createForm.value = {
        tag: '',
        name: '',
        color: '#3B82F6',
        errors: {},
        processing: false,
    };
    isCreateModalOpen.value = true;
};

// Open edit modal
const openEditModal = (tag: any) => {
    editForm.value = {
        id: tag.id,
        tag: tag.tag,
        name: tag.name,
        color: tag.color,
        errors: {},
        processing: false,
    };
    isEditModalOpen.value = true;
};

// Create tag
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

// Update tag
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

// Delete tag
const deleteTag = (tag: any) => {
    if (confirm('Are you sure you want to delete this tag?')) {
        router.delete(tagsRoute.destroy(tag.id).url);
    }
};

// Color presets
const colorPresets = [
    '#3B82F6',
    '#EF4444',
    '#10B981',
    '#F59E0B',
    '#8B5CF6',
    '#EC4899',
    '#06B6D4',
    '#84CC16',
    '#F97316',
    '#6366F1',
    '#14B8A6',
    '#A855F7',
];
</script>

<template>
    <Head title="Tags" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div
                    class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Header -->
                <header
                    class="animate-fade-in mb-6 flex items-center justify-between py-8"
                >
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div
                                class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                            />
                            <div
                                class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30"
                            >
                                <Folder
                                    :size="28"
                                    class="text-themed-primary"
                                />
                            </div>
                        </div>
                        <div>
                            <h1
                                class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl"
                            >
                                Tags
                            </h1>
                            <p class="text-themed-secondary">
                                {{ tags?.length || 0 }}
                                {{ tags?.length === 1 ? 'tag' : 'tags' }}
                            </p>
                        </div>
                    </div>
                    <Button
                        @click="openCreateModal"
                        class="text-themed-primary border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30"
                    >
                        <Plus class="mr-2 size-4" />
                        New Tag
                    </Button>
                </header>

                <!-- Tags Grid -->
                <div
                    v-if="tags && tags.length > 0"
                    class="animate-fade-in grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    style="--delay: 0.1s"
                >
                    <div
                        v-for="tag in tags"
                        :key="tag.id"
                        class="group card-themed hover:bg-themed-hover hover:border-themed rounded-xl border border-transparent p-4 backdrop-blur-xl transition-all duration-200"
                    >
                        <div
                            class="mb-3 flex items-center justify-between gap-3"
                        >
                            <div
                                class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5"
                                :style="{
                                    backgroundColor: tag.color + '20',
                                    border: `1px solid ${tag.color}40`,
                                }"
                            >
                                <Palette
                                    :size="14"
                                    :style="{ color: tag.color }"
                                />
                                <span
                                    class="text-sm font-semibold"
                                    :style="{ color: tag.color }"
                                >
                                    {{ tag.name }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    @click="openEditModal(tag)"
                                    class="text-themed-tertiary hover:text-themed-primary hover:bg-themed rounded-lg p-1.5 transition-all"
                                >
                                    <Pencil :size="14" />
                                </button>
                                <button
                                    @click="deleteTag(tag)"
                                    class="text-themed-tertiary rounded-lg p-1.5 transition-all hover:bg-red-500/10 hover:text-red-400"
                                >
                                    <Trash2 :size="14" />
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <div
                                class="text-themed-quaternary flex items-center gap-1.5"
                            >
                                <Hash :size="11" />
                                <span class="font-mono text-xs">{{
                                    tag.tag
                                }}</span>
                            </div>
                            <div
                                class="text-themed-tertiary flex items-center gap-1.5"
                            >
                                <FileText :size="12" />
                                <span class="text-xs"
                                    >{{ tag.notes_count || 0 }}
                                    {{
                                        (tag.notes_count || 0) === 1
                                            ? 'note'
                                            : 'notes'
                                    }}</span
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="card-themed animate-fade-in flex flex-col items-center justify-center rounded-2xl p-12 backdrop-blur-xl"
                    style="--delay: 0.1s"
                >
                    <div
                        class="bg-themed-input border-themed mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border"
                    >
                        <Folder :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-themed-primary mb-2 text-xl font-bold">
                        No tags yet
                    </h3>
                    <p class="text-themed-tertiary mb-6">
                        Create tags to organize your notes
                    </p>
                    <Button
                        @click="openCreateModal"
                        class="text-themed-primary border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30"
                    >
                        <Plus class="mr-2 size-4" />
                        Create Tag
                    </Button>
                </div>
            </div>
        </div>

        <!-- Create Modal -->
        <Dialog
            :open="isCreateModalOpen"
            @update:open="isCreateModalOpen = $event"
        >
            <DialogContent
                class="card-themed border-themed backdrop-blur-xl sm:max-w-lg"
            >
                <DialogHeader>
                    <div class="mb-2 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA]"
                        >
                            <Folder :size="20" class="text-themed-primary" />
                        </div>
                        <DialogTitle class="text-themed-primary"
                            >Create Tag</DialogTitle
                        >
                    </div>
                    <DialogDescription class="text-themed-secondary"
                        >Add a new tag to organize your
                        content</DialogDescription
                    >
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <!-- Tag (ID) -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Tag (ID) *</label
                        >
                        <input
                            v-model="createForm.tag"
                            type="text"
                            placeholder="e.g., work, personal, ideas"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 font-mono transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                            :class="{
                                'border-red-500/50 focus:border-red-500/50 focus:ring-red-500/20':
                                    createForm.errors.tag,
                            }"
                        />
                        <p
                            v-if="createForm.errors.tag"
                            class="text-sm text-red-400"
                        >
                            {{ createForm.errors.tag }}
                        </p>
                        <p class="text-themed-quaternary text-xs">
                            Unique identifier for the tag (lowercase, no spaces)
                        </p>
                    </div>

                    <!-- Display Name -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Display Name *</label
                        >
                        <input
                            v-model="createForm.name"
                            type="text"
                            placeholder="e.g., Work, Personal, Ideas"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                            :class="{
                                'border-red-500/50': createForm.errors.name,
                            }"
                        />
                        <p
                            v-if="createForm.errors.name"
                            class="text-sm text-red-400"
                        >
                            {{ createForm.errors.name }}
                        </p>
                    </div>

                    <!-- Color -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Color</label
                        >
                        <div class="flex items-center gap-3">
                            <input
                                v-model="createForm.color"
                                type="color"
                                class="border-themed bg-themed-input h-12 w-16 cursor-pointer rounded-xl border-2 transition-all focus:border-blue-500/50 focus:outline-none"
                            />
                            <div
                                class="bg-themed-input border-themed flex flex-1 items-center gap-2 rounded-xl border px-4 py-3"
                            >
                                <div
                                    class="border-themed h-8 w-8 rounded-lg border-2"
                                    :style="{
                                        backgroundColor: createForm.color,
                                    }"
                                ></div>
                                <span
                                    class="text-themed-secondary font-mono text-sm"
                                    >{{ createForm.color }}</span
                                >
                            </div>
                        </div>
                        <p
                            v-if="createForm.errors.color"
                            class="text-sm text-red-400"
                        >
                            {{ createForm.errors.color }}
                        </p>
                    </div>

                    <!-- Color Presets -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Quick Select</label
                        >
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="preset in colorPresets"
                                :key="preset"
                                @click="createForm.color = preset"
                                class="border-themed h-8 w-8 rounded-lg border-2 transition-transform hover:scale-110"
                                :class="{
                                    'ring-2 ring-white ring-offset-2 ring-offset-background':
                                        createForm.color === preset,
                                }"
                                :style="{ backgroundColor: preset }"
                            />
                        </div>
                    </div>

                    <!-- Preview -->
                    <div
                        class="bg-themed-input border-themed rounded-xl border p-4"
                    >
                        <div class="flex items-center gap-3">
                            <Palette
                                :size="18"
                                class="text-themed-quaternary"
                            />
                            <span class="text-themed-secondary text-sm"
                                >Preview:</span
                            >
                            <div
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2"
                                :style="{
                                    backgroundColor: createForm.color + '20',
                                    border: `1px solid ${createForm.color}40`,
                                }"
                            >
                                <Palette
                                    :size="14"
                                    :style="{ color: createForm.color }"
                                />
                                <span
                                    class="text-sm font-medium"
                                    :style="{ color: createForm.color }"
                                    >{{ createForm.name || 'Tag Name' }}</span
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isCreateModalOpen = false"
                        class="bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover"
                    >
                        <X :size="16" class="mr-2" />
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        :disabled="createForm.processing"
                        @click="createTag"
                        class="text-themed-primary border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30"
                    >
                        <Loader2
                            v-if="createForm.processing"
                            :size="16"
                            class="mr-2 animate-spin"
                        />
                        <Save v-else :size="16" class="mr-2" />
                        {{
                            createForm.processing ? 'Creating...' : 'Create Tag'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog :open="isEditModalOpen" @update:open="isEditModalOpen = $event">
            <DialogContent
                class="card-themed border-themed backdrop-blur-xl sm:max-w-lg"
            >
                <DialogHeader>
                    <div class="mb-2 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl"
                            :style="{ backgroundColor: editForm.color }"
                        >
                            <Folder :size="20" class="text-themed-primary" />
                        </div>
                        <DialogTitle class="text-themed-primary"
                            >Edit Tag</DialogTitle
                        >
                    </div>
                    <DialogDescription class="text-themed-secondary"
                        >Update "{{ editForm.name }}"</DialogDescription
                    >
                </DialogHeader>

                <div class="space-y-4 py-2">
                    <!-- Tag ID (Read-only) -->
                    <div class="space-y-2">
                        <label class="text-themed-secondary text-sm font-medium"
                            >Tag ID</label
                        >
                        <div
                            class="bg-themed-input border-themed rounded-xl border px-4 py-3"
                        >
                            <span class="text-themed-quaternary font-mono">{{
                                editForm.tag
                            }}</span>
                        </div>
                        <p class="text-themed-quaternary text-xs">
                            Tag ID cannot be changed
                        </p>
                    </div>

                    <!-- Display Name -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Display Name *</label
                        >
                        <input
                            v-model="editForm.name"
                            type="text"
                            placeholder="Enter display name"
                            class="bg-themed-input border-themed text-themed-primary placeholder:text-themed-quaternary w-full rounded-xl border px-4 py-3 transition-all focus:border-[#A855F7]/50 focus:ring-2 focus:ring-[#A855F7]/20 focus:outline-none"
                            :class="{
                                'border-red-500/50': editForm.errors.name,
                            }"
                        />
                        <p
                            v-if="editForm.errors.name"
                            class="text-sm text-red-400"
                        >
                            {{ editForm.errors.name }}
                        </p>
                    </div>

                    <!-- Color -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Color</label
                        >
                        <div class="flex items-center gap-3">
                            <input
                                v-model="editForm.color"
                                type="color"
                                class="border-themed bg-themed-input h-12 w-16 cursor-pointer rounded-xl border-2 transition-all focus:border-blue-500/50 focus:outline-none"
                            />
                            <div
                                class="bg-themed-input border-themed flex flex-1 items-center gap-2 rounded-xl border px-4 py-3"
                            >
                                <div
                                    class="border-themed h-8 w-8 rounded-lg border-2"
                                    :style="{ backgroundColor: editForm.color }"
                                ></div>
                                <span
                                    class="text-themed-secondary font-mono text-sm"
                                    >{{ editForm.color }}</span
                                >
                            </div>
                        </div>
                        <p
                            v-if="editForm.errors.color"
                            class="text-sm text-red-400"
                        >
                            {{ editForm.errors.color }}
                        </p>
                    </div>

                    <!-- Color Presets -->
                    <div class="space-y-2">
                        <label class="text-themed-primary text-sm font-medium"
                            >Quick Select</label
                        >
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="preset in colorPresets"
                                :key="preset"
                                @click="editForm.color = preset"
                                class="border-themed h-8 w-8 rounded-lg border-2 transition-transform hover:scale-110"
                                :class="{
                                    'ring-2 ring-white ring-offset-2 ring-offset-background':
                                        editForm.color === preset,
                                }"
                                :style="{ backgroundColor: preset }"
                            />
                        </div>
                    </div>

                    <!-- Preview -->
                    <div
                        class="bg-themed-input border-themed rounded-xl border p-4"
                    >
                        <div class="flex items-center gap-3">
                            <Palette
                                :size="18"
                                class="text-themed-quaternary"
                            />
                            <span class="text-themed-secondary text-sm"
                                >Preview:</span
                            >
                            <div
                                class="inline-flex items-center gap-2 rounded-lg px-4 py-2"
                                :style="{
                                    backgroundColor: editForm.color + '20',
                                    border: `1px solid ${editForm.color}40`,
                                }"
                            >
                                <Palette
                                    :size="14"
                                    :style="{ color: editForm.color }"
                                />
                                <span
                                    class="text-sm font-medium"
                                    :style="{ color: editForm.color }"
                                    >{{ editForm.name }}</span
                                >
                            </div>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isEditModalOpen = false"
                        class="bg-themed-input border-themed text-themed-secondary hover:bg-themed-hover"
                    >
                        <X :size="16" class="mr-2" />
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        :disabled="editForm.processing"
                        @click="updateTag"
                        class="text-themed-primary border-0 bg-gradient-to-br from-[#A855F7] to-[#9333EA] hover:shadow-xl hover:shadow-[#A855F7]/30"
                    >
                        <Loader2
                            v-if="editForm.processing"
                            :size="16"
                            class="mr-2 animate-spin"
                        />
                        <Save v-else :size="16" class="mr-2" />
                        {{ editForm.processing ? 'Updating...' : 'Update Tag' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
