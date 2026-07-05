<script setup lang="ts">
import { FileText, Download, Clock, AlertCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
    <div class="bg-background min-h-[100dvh]">
        <div class="container mx-auto max-w-4xl px-4 py-8">
            <!-- Header -->
            <div class="mb-8 text-center">
                <div
                    class="bg-primary/10 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full"
                >
                    <FileText :size="32" class="text-primary" />
                </div>
                <h1 class="text-foreground mb-2 text-3xl font-bold tracking-tight">
                    Shared Files
                </h1>
                <p class="text-muted-foreground">
                    {{ files.length }} file{{ files.length > 1 ? 's' : '' }} available
                    for download
                </p>
            </div>

            <!-- Expiry Notice -->
            <Card v-if="isExpired" class="mb-6 border-destructive/50 bg-destructive/5">
                <CardContent class="pt-6">
                    <div class="text-destructive flex items-center gap-3">
                        <AlertCircle :size="20" />
                        <p class="font-medium">
                            This shortlink has expired and files may no longer be
                            available.
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card
                v-else-if="expiresAt"
                class="border-warning/30 bg-warning/10 mb-6"
            >
                <CardContent class="pt-6">
                    <div class="text-warning flex items-center gap-3">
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
                    class="tv-card transition-shadow hover:shadow-md"
                >
                    <CardContent class="p-4">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <h3 class="text-foreground truncate font-medium">
                                    {{ file.original_name }}
                                </h3>
                                <p class="text-muted-foreground text-sm font-mono">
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
            <div class="text-muted-foreground mt-12 text-center text-sm">
                <p>Powered by Soul · Temp File Sharing</p>
            </div>
        </div>
    </div>
</template>
