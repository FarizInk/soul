<script setup lang="ts">
import { FileText, Download, Clock, AlertCircle } from 'lucide-vue-next';
import { ref, computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import type { File } from '@/types/models';

interface Props {
    shortlinkCode: string;
    files: File[];
    expiresAt: string | null;
}

const props = defineProps<Props>();

const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
};

const formatDate = (dateStr: string): string => {
    const date = new Date(dateStr);
    return date.toLocaleString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const isExpired = computed(() => {
    if (!props.expiresAt) return false;
    return new Date(props.expiresAt) < new Date();
});

const downloadFile = (file: File) => {
    if (file.presigned_url) {
        window.open(file.presigned_url, '_blank');
    }
};

const downloadAll = () => {
    props.files.forEach((file, index) => {
        setTimeout(() => {
            downloadFile(file);
        }, index * 500);
    });
};
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 dark:from-slate-950 dark:to-slate-900">
        <div class="container mx-auto px-4 py-8 max-w-4xl">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 mb-4">
                    <FileText :size="32" class="text-primary" />
                </div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-50 mb-2">
                    Shared Files
                </h1>
                <p class="text-slate-600 dark:text-slate-400">
                    {{ files.length }} file{{ files.length > 1 ? 's' : '' }} available for download
                </p>
            </div>

            <!-- Expiry Notice -->
            <Card v-if="isExpired" class="mb-6 border-destructive/50 bg-destructive/5">
                <CardContent class="pt-6">
                    <div class="flex items-center gap-3 text-destructive">
                        <AlertCircle :size="20" />
                        <p class="font-medium">This shortlink has expired and files may no longer be available.</p>
                    </div>
                </CardContent>
            </Card>

            <Card v-else-if="expiresAt" class="mb-6 bg-amber-50 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800">
                <CardContent class="pt-6">
                    <div class="flex items-center gap-3 text-amber-700 dark:text-amber-400">
                        <Clock :size="18" />
                        <p class="text-sm">
                            Files available until {{ formatDate(expiresAt) }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <!-- Files List -->
            <div class="space-y-3">
                <Card
                    v-for="file in files"
                    :key="file.id"
                    class="hover:shadow-md transition-shadow"
                >
                    <CardContent class="p-4">
                        <div class="flex items-center justify-between flex-wrap gap-4 gap-4">
                            <div class="flex-1 min-w-0">
                                <h3 class="font-medium text-slate-900 dark:text-slate-50 truncate">
                                    {{ file.original_name }}
                                </h3>
                                <p class="text-sm text-slate-500 dark:text-slate-400">
                                    {{ formatFileSize(file.size) }} · {{ file.mime_type }}
                                </p>
                            </div>
                            <Button
                                variant="default"
                                size="sm"
                                @click="downloadFile(file)"
                                :disabled="!file.presigned_url || isExpired"
                            >
                                <Download :size="16" class="mr-1" />
                                Download
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Download All Button -->
            <div v-if="files.length > 1 && !isExpired" class="mt-6 text-center">
                <Button variant="outline" size="lg" @click="downloadAll">
                    <Download :size="18" class="mr-2" />
                    Download All ({{ files.length }} files)
                </Button>
            </div>

            <!-- Footer -->
            <div class="mt-12 text-center text-sm text-slate-400">
                <p>Powered by Soul · Temp File Sharing</p>
            </div>
        </div>
    </div>
</template>
