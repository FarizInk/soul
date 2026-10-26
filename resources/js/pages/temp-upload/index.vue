<script setup lang="ts">
import { Head, usePage, router } from '@inertiajs/vue3';
import {
    Upload,
    Link as LinkIcon,
    Copy,
    Check,
    Loader2,
    Clock,
    ExternalLink,
} from 'lucide-vue-next';
import { ref, computed } from 'vue';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import tempUploadApi from '@/routes/api/temp-upload';
import tempUpload from '@/routes/temp-upload';
import { type BreadcrumbItem } from '@/types';

interface TempFile {
    id: string;
    data: {
        files: Array<{
            id: string;
            original_name: string;
            size: number;
            mime_type: string;
        }>;
        expires_at: string;
    };
    created_at: string;
}

interface Shortlink {
    id: string;
    shortlink_code: string;
    file_ids: string[];
    shortlink_url: string;
    created_at: string;
    expires_at: string;
}

interface Props {
    recentUploads: TempFile[];
    recentShortlinks: Shortlink[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Temp Upload',
        href: tempUpload.index().url,
    },
];

const page = usePage();
const copied = ref(false);
const selectedFileIds = ref<string[]>([]);
const selectedFiles = ref<File[]>([]);
const isUploading = ref(false);
const uploadError = ref('');

const isCreatingShortlink = ref(false);

const handleFileSelect = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files) {
        selectedFiles.value = Array.from(target.files);
    }
};

const uploadFiles = async () => {
    if (selectedFiles.value.length === 0) return;

    isUploading.value = true;
    uploadError.value = '';

    const formData = new FormData();
    selectedFiles.value.forEach((file) => {
        formData.append('files[]', file);
    });

    try {
        const csrfToken = (page.props as any).csrf_token;
        const response = await fetch(tempUploadApi.upload().url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: formData,
        });

        const data = await response.json();

        if (data.success) {
            selectedFiles.value = [];
            (document.getElementById('file-input') as HTMLInputElement).value =
                '';
            router.reload({ only: ['recentUploads', 'recentShortlinks'] });
        } else {
            uploadError.value = data.error?.message || 'Upload failed';
        }
    } catch {
        uploadError.value = 'Network error during upload';
    } finally {
        isUploading.value = false;
    }
};

// The shortlink endpoint is a JSON API route, so call it with fetch like
// uploadFiles does — an Inertia visit would reject the plain JSON response.
const createShortlink = async () => {
    if (selectedFileIds.value.length === 0) return;

    isCreatingShortlink.value = true;
    uploadError.value = '';

    try {
        const csrfToken = (page.props as any).csrf_token;
        const response = await fetch(tempUploadApi.shortlink.create().url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({ file_ids: selectedFileIds.value }),
        });

        const data = await response.json();

        if (data.success) {
            selectedFileIds.value = [];
            router.reload({ only: ['recentUploads', 'recentShortlinks'] });
        } else {
            uploadError.value = data.error?.message || 'Failed to create shortlink';
        }
    } catch {
        uploadError.value = 'Network error while creating shortlink';
    } finally {
        isCreatingShortlink.value = false;
    }
};

const toggleFileSelection = (fileId: string) => {
    const index = selectedFileIds.value.indexOf(fileId);
    if (index > -1) {
        selectedFileIds.value.splice(index, 1);
    } else {
        selectedFileIds.value.push(fileId);
    }
};

const copyShortlinkUrl = async (url: string) => {
    await navigator.clipboard.writeText(url);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
};

const formatExpiry = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diff = date.getTime() - now.getTime();
    const hours = Math.floor(diff / (1000 * 60 * 60));

    if (hours < 1) {
        const minutes = Math.floor(diff / (1000 * 60));
        return `${minutes} minute${minutes !== 1 ? 's' : ''}`;
    }
    return `${hours} hour${hours !== 1 ? 's' : ''}`;
};

const isExpired = (dateString: string) => {
    return new Date(dateString) < new Date();
};

// Combine all files from recent uploads
const allRecentFiles = computed(() => {
    const files: Array<{
        id: string;
        name: string;
        size: number;
        mime_type: string;
        created_at: string;
        expires_at: string;
    }> = [];
    props.recentUploads.forEach((upload) => {
        if (upload.data.files) {
            upload.data.files.forEach((file) => {
                files.push({
                    id: file.id,
                    name: file.original_name,
                    size: file.size,
                    mime_type: file.mime_type,
                    created_at: upload.created_at,
                    expires_at: upload.data.expires_at,
                });
            });
        }
    });
    return files.slice(0, 20); // Limit to 20 most recent
});
</script>

<template>
    <Head title="Temp Upload" />

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Toolbar -->
        <div class="bg-card mb-4 flex items-center justify-between rounded-lg p-3 border border-border">
            <div>
                <h1 class="text-ink text-lg font-bold">Temp Upload</h1>
                <p class="text-ink-muted text-xs">Share files with auto-expiry (24 hours)</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Upload Section -->
            <div class="bg-card rounded-lg p-5 border border-border">
                <h2 class="text-foreground mb-4 flex items-center gap-2 text-base font-bold">
                    <Upload :size="16" class="text-primary" />
                    Upload Files
                </h2>

                <form @submit.prevent="uploadFiles" class="space-y-3">
                    <div>
                        <label class="text-foreground mb-2 block text-sm font-medium">
                            Select files (max 100MB each)
                        </label>
                        <input
                            id="file-input"
                            type="file"
                            multiple
                            accept="*/*"
                            class="bg-popover border-border text-foreground w-full cursor-pointer rounded-lg border px-4 py-2.5 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary/20 file:px-3 file:py-1.5 file:text-primary hover:file:bg-primary/30"
                            @change="handleFileSelect"
                        />
                        <p v-if="selectedFiles.length > 0" class="text-muted-foreground mt-2 text-xs">
                            {{ selectedFiles.length }} file{{ selectedFiles.length !== 1 ? 's' : '' }} selected
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="isUploading || selectedFiles.length === 0"
                        class="bg-primary hover:bg-primary-hover text-on-primary flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Loader2 v-if="isUploading" :size="15" class="animate-spin" />
                        <Upload v-else :size="15" />
                        <span>{{ isUploading ? 'Uploading...' : 'Upload Files' }}</span>
                    </button>
                </form>

                <div v-if="uploadError" class="border-destructive/30 bg-destructive/10 mt-3 rounded-lg border p-3">
                    <p class="text-destructive text-sm">{{ uploadError }}</p>
                </div>

                <div class="border-border bg-popover mt-4 rounded-lg border p-3">
                    <h3 class="text-foreground mb-2 text-xs font-semibold">Info</h3>
                    <ul class="text-muted-foreground space-y-1 text-xs">
                        <li>• Files auto-delete after 24 hours</li>
                        <li>• Max 10 files per upload</li>
                        <li>• Max 100MB per file</li>
                        <li>• Files stored in S3</li>
                    </ul>
                </div>
            </div>

            <!-- Create Shortlink Section -->
            <div class="bg-card rounded-lg p-5 border border-border">
                <h2 class="text-foreground mb-4 flex items-center gap-2 text-base font-bold">
                    <LinkIcon :size="16" class="text-primary" />
                    Create Shortlink
                </h2>

                <div v-if="allRecentFiles.length > 0" class="space-y-3">
                    <p class="text-muted-foreground text-sm">
                        Select files to create a shareable shortlink:
                    </p>

                    <div class="max-h-64 space-y-1.5 overflow-y-auto pr-1">
                        <div
                            v-for="file in allRecentFiles"
                            :key="file.id"
                            @click="toggleFileSelection(file.id)"
                            class="flex cursor-pointer items-center gap-3 rounded-lg border p-2.5 transition-all"
                            :class="
                                selectedFileIds.includes(file.id)
                                    ? 'border-primary/50 bg-primary/10'
                                    : 'border-border bg-popover hover:border-primary/50'
                            "
                        >
                            <div class="min-w-0 flex-1">
                                <p class="text-foreground truncate text-sm font-medium">
                                    {{ file.name }}
                                </p>
                                <p class="text-muted-foreground/70 text-xs">
                                    {{ formatFileSize(file.size) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span v-if="isExpired(file.expires_at)" class="text-destructive text-xs">Expired</span>
                                <span v-else class="text-muted-foreground/70 flex items-center gap-1 text-xs">
                                    <Clock :size="10" />
                                    {{ formatExpiry(file.expires_at) }} left
                                </span>
                                <div
                                    class="flex h-5 w-5 items-center justify-center rounded"
                                    :class="selectedFileIds.includes(file.id) ? 'bg-primary' : 'border border-border'"
                                >
                                    <Check v-if="selectedFileIds.includes(file.id)" :size="13" class="text-white" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <button
                        @click="createShortlink"
                        :disabled="isCreatingShortlink || selectedFileIds.length === 0"
                        class="bg-primary hover:bg-primary-hover text-on-primary flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-all disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Loader2 v-if="isCreatingShortlink" :size="15" class="animate-spin" />
                        <LinkIcon v-else :size="15" />
                        <span>{{ isCreatingShortlink ? 'Creating...' : 'Create Shortlink' }}</span>
                    </button>
                </div>

                <div v-else class="py-8 text-center">
                    <div class="border-border bg-popover mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                        <Upload :size="22" class="text-muted-foreground/70" />
                    </div>
                    <h3 class="text-foreground mb-1 text-sm font-semibold">No files yet</h3>
                    <p class="text-muted-foreground/70 text-sm">
                        Upload files first to create shortlinks
                    </p>
                </div>
            </div>
        </div>

        <!-- Recent Shortlinks -->
        <div v-if="recentShortlinks.length > 0" class="mt-6">
            <h2 class="text-foreground mb-3 flex items-center gap-2 text-base font-bold">
                <LinkIcon :size="16" class="text-primary" />
                Recent Shortlinks
            </h2>

            <div class="divide-border divide-y rounded-lg border border-border">
                <div
                    v-for="shortlink in recentShortlinks"
                    :key="shortlink.id"
                    class="tv-row group flex items-center justify-between flex-wrap gap-4 px-3 py-2.5"
                >
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <ExternalLink :size="14" class="text-primary shrink-0" />
                            <a
                                :href="shortlink.shortlink_url"
                                target="_blank"
                                class="text-primary truncate text-sm font-medium hover:underline"
                            >
                                {{ shortlink.shortlink_code }}
                            </a>
                        </div>
                        <p class="text-muted-foreground/70 mt-0.5 flex items-center gap-3 text-xs">
                            <span>{{ shortlink.file_ids.length }} file{{ shortlink.file_ids.length !== 1 ? 's' : '' }}</span>
                            <span class="flex items-center gap-1">
                                <Clock :size="10" />
                                {{ isExpired(shortlink.expires_at) ? 'Expired' : formatExpiry(shortlink.expires_at) + ' left' }}
                            </span>
                        </p>
                    </div>
                    <button
                        @click="copyShortlinkUrl(shortlink.shortlink_url)"
                        class="hover:bg-muted shrink-0 rounded-md p-2 transition-colors"
                        title="Copy link"
                    >
                        <Check v-if="copied" :size="15" class="text-success" />
                        <Copy v-else :size="15" class="text-muted-foreground" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-if="recentShortlinks.length === 0 && allRecentFiles.length === 0"
            class="bg-card mt-6 rounded-lg p-8 text-center border border-border"
        >
            <div class="border-border bg-popover mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                <Upload :size="22" class="text-muted-foreground/70" />
            </div>
            <h3 class="text-foreground mb-1 text-base font-bold">No uploads yet</h3>
            <p class="text-muted-foreground/70 text-sm">
                Upload files to get started with temp sharing
            </p>
        </div>
    </FluidAppLayout>
</template>
