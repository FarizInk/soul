<script setup lang="ts">
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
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
import AppLayout from '@/layouts/AppLayout.vue';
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

// Shortlink form
const shortlinkForm = useForm({
    file_ids: [] as string[],
});

const isCreatingShortlink = computed(() => shortlinkForm.processing);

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

const createShortlink = () => {
    if (selectedFileIds.value.length === 0) return;

    shortlinkForm.file_ids = selectedFileIds.value;
    shortlinkForm.post(tempUploadApi.shortlink.create().url, {
        onSuccess: () => {
            selectedFileIds.value = [];
            shortlinkForm.reset();
        },
    });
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

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient bg-noise-overlay relative min-h-screen">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div
                    class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob"
                />
                <div
                    class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
            </div>

            <div class="relative z-10 mx-auto max-w-6xl p-6 sm:p-8">
                <!-- Header -->
                <header
                    class="animate-fade-in mb-8 flex items-center justify-between gap-4 py-8"
                >
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div
                                class="absolute inset-0 animate-pulse rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50"
                            />
                            <div
                                class="relative flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30"
                            >
                                <Upload :size="28" class="text-white" />
                            </div>
                        </div>
                        <div>
                            <h1
                                class="text-themed-primary text-3xl font-black tracking-tight sm:text-4xl"
                            >
                                Temp Upload
                            </h1>
                            <p class="text-themed-secondary">
                                Share files with auto-expiry (24 hours)
                            </p>
                        </div>
                    </div>
                </header>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Upload Section -->
                    <div
                        class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl"
                        style="--delay: 0.1s"
                    >
                        <h2
                            class="text-themed-primary mb-4 flex items-center gap-2 text-xl font-bold"
                        >
                            <Upload :size="20" class="text-[#A855F7]" />
                            Upload Files
                        </h2>

                        <form @submit.prevent="uploadFiles" class="space-y-4">
                            <div>
                                <label
                                    class="text-themed-primary mb-2 block text-sm font-medium"
                                >
                                    Select files (max 100MB each)
                                </label>
                                <input
                                    id="file-input"
                                    type="file"
                                    multiple
                                    accept="*/*"
                                    class="bg-themed-input border-themed text-themed-primary w-full cursor-pointer rounded-xl border px-4 py-3 file:mr-4 file:rounded-lg file:border-0 file:bg-[#A855F7]/20 file:px-4 file:py-2 file:text-[#A855F7] hover:file:bg-[#A855F7]/30"
                                    @change="handleFileSelect"
                                />
                                <p
                                    v-if="selectedFiles.length > 0"
                                    class="text-themed-secondary mt-2 text-sm"
                                >
                                    {{ selectedFiles.length }} file{{
                                        selectedFiles.length !== 1 ? 's' : ''
                                    }}
                                    selected
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="
                                    isUploading || selectedFiles.length === 0
                                "
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-4 py-3 font-semibold text-white transition-all hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Loader2
                                    v-if="isUploading"
                                    :size="18"
                                    class="animate-spin"
                                />
                                <Upload v-else :size="18" />
                                <span>{{
                                    isUploading
                                        ? 'Uploading...'
                                        : 'Upload Files'
                                }}</span>
                            </button>
                        </form>

                        <div
                            v-if="uploadError"
                            class="mt-3 rounded-lg border border-red-500/30 bg-red-500/10 p-3"
                        >
                            <p class="text-sm text-red-400">
                                {{ uploadError }}
                            </p>
                        </div>

                        <div
                            class="bg-themed-input border-themed mt-4 rounded-xl border p-4"
                        >
                            <h3
                                class="text-themed-primary mb-2 text-sm font-semibold"
                            >
                                Info
                            </h3>
                            <ul class="text-themed-secondary space-y-1 text-sm">
                                <li>• Files auto-delete after 24 hours</li>
                                <li>• Max 10 files per upload</li>
                                <li>• Max 100MB per file</li>
                                <li>• Files stored in S3</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Create Shortlink Section -->
                    <div
                        class="card-themed animate-fade-in rounded-2xl p-6 backdrop-blur-xl"
                        style="--delay: 0.2s"
                    >
                        <h2
                            class="text-themed-primary mb-4 flex items-center gap-2 text-xl font-bold"
                        >
                            <LinkIcon :size="20" class="text-[#A855F7]" />
                            Create Shortlink
                        </h2>

                        <div v-if="allRecentFiles.length > 0" class="space-y-4">
                            <p class="text-themed-secondary text-sm">
                                Select files to create a shareable shortlink:
                            </p>

                            <div
                                class="max-h-64 space-y-2 overflow-y-auto pr-2"
                            >
                                <div
                                    v-for="file in allRecentFiles"
                                    :key="file.id"
                                    @click="toggleFileSelection(file.id)"
                                    class="flex cursor-pointer items-center gap-3 rounded-xl p-3 transition-all"
                                    :class="
                                        selectedFileIds.includes(file.id)
                                            ? 'border border-[#A855F7]/50 bg-[#A855F7]/20'
                                            : 'bg-themed-input border-themed hover:border-themed-hover border'
                                    "
                                >
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="text-themed-primary truncate text-sm font-medium"
                                        >
                                            {{ file.name }}
                                        </p>
                                        <p class="text-themed-tertiary text-xs">
                                            {{ formatFileSize(file.size) }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span
                                            v-if="isExpired(file.expires_at)"
                                            class="text-xs text-red-400"
                                            >Expired</span
                                        >
                                        <span
                                            v-else
                                            class="text-themed-tertiary flex items-center gap-1 text-xs"
                                        >
                                            <Clock :size="10" />
                                            {{ formatExpiry(file.expires_at) }}
                                            left
                                        </span>
                                        <div
                                            class="flex h-5 w-5 items-center justify-center rounded"
                                            :class="
                                                selectedFileIds.includes(
                                                    file.id,
                                                )
                                                    ? 'bg-[#A855F7]'
                                                    : 'border-themed border'
                                            "
                                        >
                                            <Check
                                                v-if="
                                                    selectedFileIds.includes(
                                                        file.id,
                                                    )
                                                "
                                                :size="14"
                                                class="text-white"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button
                                @click="createShortlink"
                                :disabled="
                                    isCreatingShortlink ||
                                    selectedFileIds.length === 0
                                "
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] px-4 py-3 font-semibold text-white transition-all hover:shadow-xl hover:shadow-[#A855F7]/30 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Loader2
                                    v-if="isCreatingShortlink"
                                    :size="18"
                                    class="animate-spin"
                                />
                                <LinkIcon v-else :size="18" />
                                <span>{{
                                    isCreatingShortlink
                                        ? 'Creating...'
                                        : 'Create Shortlink'
                                }}</span>
                            </button>
                        </div>

                        <div v-else class="py-8 text-center">
                            <div
                                class="bg-themed-input border-themed mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border"
                            >
                                <Upload
                                    :size="24"
                                    class="text-themed-quaternary"
                                />
                            </div>
                            <h3
                                class="text-themed-primary mb-2 text-base font-semibold"
                            >
                                No files yet
                            </h3>
                            <p class="text-themed-tertiary text-sm">
                                Upload files first to create shortlinks
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Recent Shortlinks -->
                <div
                    v-if="recentShortlinks.length > 0"
                    class="animate-fade-in mt-8"
                    style="--delay: 0.3s"
                >
                    <h2
                        class="text-themed-primary mb-4 flex items-center gap-2 text-xl font-bold"
                    >
                        <LinkIcon :size="20" class="text-[#A855F7]" />
                        Recent Shortlinks
                    </h2>

                    <div class="space-y-3">
                        <div
                            v-for="shortlink in recentShortlinks"
                            :key="shortlink.id"
                            class="card-themed border-themed rounded-xl border p-4"
                        >
                            <div
                                class="flex items-center justify-between gap-4"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <ExternalLink
                                            :size="16"
                                            class="shrink-0 text-[#A855F7]"
                                        />
                                        <a
                                            :href="shortlink.shortlink_url"
                                            target="_blank"
                                            class="truncate text-sm font-medium text-[#A855F7] hover:underline"
                                        >
                                            {{ shortlink.shortlink_code }}
                                        </a>
                                    </div>
                                    <p
                                        class="text-themed-tertiary mt-1 flex items-center gap-3 text-xs"
                                    >
                                        <span
                                            >{{
                                                shortlink.file_ids.length
                                            }}
                                            file{{
                                                shortlink.file_ids.length !== 1
                                                    ? 's'
                                                    : ''
                                            }}</span
                                        >
                                        <span class="flex items-center gap-1">
                                            <Clock :size="10" />
                                            {{
                                                isExpired(shortlink.expires_at)
                                                    ? 'Expired'
                                                    : formatExpiry(
                                                          shortlink.expires_at,
                                                      ) + ' left'
                                            }}
                                        </span>
                                    </p>
                                </div>
                                <button
                                    @click="
                                        copyShortlinkUrl(
                                            shortlink.shortlink_url,
                                        )
                                    "
                                    class="hover:bg-themed-hover shrink-0 rounded-lg p-2 transition-colors"
                                    title="Copy link"
                                >
                                    <Check
                                        v-if="copied"
                                        :size="16"
                                        class="text-green-500"
                                    />
                                    <Copy
                                        v-else
                                        :size="16"
                                        class="text-themed-secondary"
                                    />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-if="
                        recentShortlinks.length === 0 &&
                        allRecentFiles.length === 0
                    "
                    class="card-themed border-themed animate-fade-in mt-8 rounded-xl border p-8 text-center"
                    style="--delay: 0.3s"
                >
                    <div
                        class="bg-themed-input border-themed mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border"
                    >
                        <Upload :size="32" class="text-themed-quaternary" />
                    </div>
                    <h3 class="text-themed-primary mb-2 text-xl font-bold">
                        No uploads yet
                    </h3>
                    <p class="text-themed-tertiary">
                        Upload files to get started with temp sharing
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
