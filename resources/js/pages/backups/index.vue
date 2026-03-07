<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import backupsRoute from '@/routes/backups';
import { type BreadcrumbItem } from '@/types';
import {
    Database,
    HardDrive,
    Calendar,
    Download,
    RefreshCw,
    Trash2,
    Cloud,
    HardDrive as HardDriveIcon,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Backups',
        href: backupsRoute.index().url,
    },
];

interface Backup {
    name: string;
    path: string;
    size: number;
    date: string;
    size_formatted: string;
}

interface Props {
    backups: Backup[];
    disk: string;
}

const props = defineProps<Props>();

// Loading states
const creating = ref(false);
const restoring = ref<string | null>(null);
const deleting = ref<string | null>(null);

const createBackup = () => {
    creating.value = true;
    router.post(backupsRoute.store().url, {}, {
        onFinish: () => {
            creating.value = false;
        },
    });
};

const restoreBackup = (backupName: string) => {
    restoring.value = backupName;
    router.post(backupsRoute.restore(backupName).url, {}, {
        onFinish: () => {
            restoring.value = null;
        },
    });
};

const deleteBackup = (backupName: string) => {
    deleting.value = backupName;
    router.delete(backupsRoute.destroy(backupName).url, {}, {
        onFinish: () => {
            deleting.value = null;
        },
    });
};

const formatDate = (dateString: string) => {
    if (!dateString) return 'Unknown';

    const date = new Date(dateString);

    // Check if date is valid
    if (isNaN(date.getTime())) {
        // Try parsing the date string manually
        // Format from backend: Y-m-d H:i:s (e.g., "2026-03-07 14:49:23")
        const match = dateString.match(/(\d{4})-(\d{2})-(\d{2})\s+(\d{2}):(\d{2}):(\d{2})/);
        if (match) {
            const [, year, month, day, hour, minute, second] = match;
            return new Date(
                parseInt(year),
                parseInt(month) - 1,
                parseInt(day),
                parseInt(hour),
                parseInt(minute),
                parseInt(second)
            ).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
            });
        }
        return 'Invalid Date';
    }

    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};
</script>

<template>
    <Head title="Backups" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-screen theme-bg-gradient bg-noise-overlay">
            <!-- Animated Background Blobs -->
            <div class="fixed inset-0 overflow-hidden pointer-events-none">
                <div class="gradient-blob blob-1 blob-yellow blob-yellow-light blob-yellow-dark light-blob" />
                <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-3 blob-purple blob-purple-light blob-purple-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-6xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center justify-between gap-4 py-8 mb-8 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] opacity-50 animate-pulse" />
                            <div class="relative w-16 h-16 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#FFD700] to-[#EAB308] shadow-lg shadow-[#FFD700]/30">
                                <Database :size="28" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-themed-primary">
                                Backup & Restore
                            </h1>
                            <p class="mt-1 text-themed-secondary">
                                Manage your database backups
                            </p>
                        </div>
                    </div>

                    <Button
                        :disabled="creating"
                        @click="createBackup"
                        class="gap-2 bg-gradient-to-r from-[#FFD700] to-[#EAB308] text-themed-primary hover:from-[#EAB308] hover:to-[#FFD700]"
                    >
                        <RefreshCw :size="18" :class="{ 'animate-spin': creating }" />
                        {{ creating ? 'Creating...' : 'Create Backup' }}
                    </Button>
                </header>

                <!-- Backup Disk Info -->
                <div class="mb-6 animate-fade-in" style="--delay: 0.1s">
                    <Card class="card-themed backdrop-blur-xl border-themed">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-lg flex items-center gap-2">
                                <HardDrive :size="18" class="text-themed-secondary" />
                                Storage Location
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex items-center gap-2">
                                <Badge :variant="disk === 's3' ? 'default' : 'secondary'" class="gap-1">
                                    <Cloud v-if="disk === 's3'" :size="14" />
                                    <HardDriveIcon v-else :size="14" />
                                    {{ disk === 's3' ? 'Amazon S3' : 'Local Storage' }}
                                </Badge>
                                <span class="text-sm text-themed-secondary">
                                    {{ disk === 's3' ? 'Backups are stored in S3 bucket' : 'Backups are stored locally' }}
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Backups List -->
                <div class="space-y-4 animate-fade-in" style="--delay: 0.2s">
                    <template v-if="backups.length === 0">
                        <Card class="card-themed backdrop-blur-xl border-themed">
                            <CardContent class="flex flex-col items-center justify-center py-16">
                                <div class="w-16 h-16 flex items-center justify-center rounded-2xl bg-themed-input border border-themed mb-4">
                                    <Database :size="32" class="text-themed-quaternary" />
                                </div>
                                <h3 class="text-xl font-bold text-themed-primary mb-2">No backups found</h3>
                                <p class="text-themed-tertiary mb-6">Create your first backup to get started</p>
                                <Button
                                    :disabled="creating"
                                    @click="createBackup"
                                    class="gap-2 bg-gradient-to-r from-[#FFD700] to-[#EAB308] text-themed-primary"
                                >
                                    <RefreshCw :size="18" :class="{ 'animate-spin': creating }" />
                                    {{ creating ? 'Creating...' : 'Create Backup' }}
                                </Button>
                            </CardContent>
                        </Card>
                    </template>

                    <template v-else>
                        <div v-for="(backup, index) in backups" :key="backup.name" class="animate-fade-in" :style="`--delay: ${0.1 + (index * 0.05)}s`">
                            <Card class="card-themed backdrop-blur-xl border-themed hover:border-themed-hover transition-all duration-200">
                                <CardContent class="p-6">
                                    <div class="flex items-center gap-4">
                                        <!-- Backup Icon -->
                                        <div class="w-12 h-12 flex items-center justify-center rounded-xl bg-gradient-to-br from-[#FFD700]/20 to-[#EAB308]/20 border border-[#FFD700]/30 shrink-0">
                                            <Download :size="20" class="text-[#FFD700]" />
                                        </div>

                                        <!-- Backup Info -->
                                        <div class="flex-1 min-w-0">
                                            <h3 class="font-semibold text-themed-primary truncate">{{ backup.name }}</h3>
                                            <div class="flex items-center gap-3 mt-1 text-sm text-themed-tertiary">
                                                <span class="flex items-center gap-1">
                                                    <HardDrive :size="14" />
                                                    {{ backup.size_formatted }}
                                                </span>
                                                <span class="flex items-center gap-1">
                                                    <Calendar :size="14" />
                                                    {{ formatDate(backup.date) }}
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="flex items-center gap-2 shrink-0">
                                            <Dialog>
                                                <DialogTrigger as-child>
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        :disabled="restoring === backup.name"
                                                        class="gap-1 border-themed hover:bg-themed-hover"
                                                    >
                                                        <RefreshCw :size="14" :class="{ 'animate-spin': restoring === backup.name }" />
                                                        Restore
                                                    </Button>
                                                </DialogTrigger>
                                                <DialogContent class="card-themed border-themed">
                                                    <DialogHeader>
                                                        <DialogTitle class="text-themed-primary">Restore Backup?</DialogTitle>
                                                        <DialogDescription class="text-themed-secondary">
                                                            This will replace your current database with the backup from <strong>{{ formatDate(backup.date) }}</strong>.
                                                            This action cannot be undone.
                                                        </DialogDescription>
                                                    </DialogHeader>
                                                    <DialogFooter>
                                                        <DialogClose as-child>
                                                            <Button
                                                                variant="outline"
                                                                class="border-themed"
                                                            >
                                                                Cancel
                                                            </Button>
                                                        </DialogClose>
                                                        <DialogClose as-child>
                                                            <Button
                                                                @click="restoreBackup(backup.name)"
                                                                :disabled="restoring === backup.name"
                                                                class="bg-gradient-to-r from-[#FFD700] to-[#EAB308] text-themed-primary hover:from-[#EAB308] hover:to-[#FFD700]"
                                                            >
                                                                <RefreshCw v-if="restoring === backup.name" :size="14" class="animate-spin mr-1" />
                                                                {{ restoring === backup.name ? 'Restoring...' : 'Restore' }}
                                                            </Button>
                                                        </DialogClose>
                                                    </DialogFooter>
                                                </DialogContent>
                                            </Dialog>

                                            <Dialog>
                                                <DialogTrigger as-child>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        :disabled="deleting === backup.name"
                                                        class="gap-1 text-themed-tertiary hover:text-red-500 hover:bg-red-500/10"
                                                    >
                                                        <Trash2 :size="14" :class="{ 'animate-pulse': deleting === backup.name }" />
                                                    </Button>
                                                </DialogTrigger>
                                                <DialogContent class="card-themed border-themed">
                                                    <DialogHeader>
                                                        <DialogTitle class="text-themed-primary">Delete Backup?</DialogTitle>
                                                        <DialogDescription class="text-themed-secondary">
                                                            Are you sure you want to delete <strong>{{ backup.name }}</strong>?
                                                            This action cannot be undone.
                                                        </DialogDescription>
                                                    </DialogHeader>
                                                    <DialogFooter>
                                                        <DialogClose as-child>
                                                            <Button
                                                                variant="outline"
                                                                class="border-themed"
                                                            >
                                                                Cancel
                                                            </Button>
                                                        </DialogClose>
                                                        <DialogClose as-child>
                                                            <Button
                                                                @click="deleteBackup(backup.name)"
                                                                :disabled="deleting === backup.name"
                                                                variant="destructive"
                                                            >
                                                                <RefreshCw v-if="deleting === backup.name" :size="14" class="animate-spin mr-1" />
                                                                {{ deleting === backup.name ? 'Deleting...' : 'Delete' }}
                                                            </Button>
                                                        </DialogClose>
                                                    </DialogFooter>
                                                </DialogContent>
                                            </Dialog>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
