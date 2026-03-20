<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Database,
    HardDrive,
    Calendar,
    FileDown,
    RefreshCw,
    Trash2,
    Cloud,
    HardDrive as HardDriveIcon,
    Clock,
    Settings,
    Sparkles,
    X,
} from 'lucide-vue-next';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectItem,
} from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import AppLayout from '@/layouts/AppLayout.vue';
import backupsRoute from '@/routes/backups';
import { type BreadcrumbItem } from '@/types';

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

interface AutoBackupSettings {
    enabled: boolean;
    schedule: string;
    schedule_time: string;
    max_backups: number;
}

interface Props {
    backups: Backup[];
    disk: string;
    settings: AutoBackupSettings;
    server_time: string;
}

const props = defineProps<Props>();

// Loading states
const creating = ref(false);
const restoring = ref<string | null>(null);
const deleting = ref<string | null>(null);
const savingSettings = ref(false);
const showSettings = ref(false);

// Server time
const serverTime = ref(props.server_time);

// Settings form
const settingsForm = ref({
    enabled: props.settings.enabled,
    schedule: props.settings.schedule,
    schedule_time: props.settings.schedule_time,
    max_backups: props.settings.max_backups,
});

const isAutoBackup = (backupName: string) => {
    return backupName.startsWith('auto-');
};

const downloadBackup = (backupName: string) => {
    window.location.href = backupsRoute.download(backupName).url;
};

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

const saveSettings = () => {
    savingSettings.value = true;
    router.post(backupsRoute.settings().url, settingsForm.value, {
        onFinish: () => {
            savingSettings.value = false;
            showSettings.value = false;
        },
    });
};

const formatDate = (dateString: string) => {
    if (!dateString) return 'Unknown';

    const date = new Date(dateString);

    if (isNaN(date.getTime())) {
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
                <div class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob" />
                <div class="gradient-blob blob-2 blob-blue blob-blue-light blob-blue-dark light-blob" />
                <div class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob" />
            </div>

            <div class="relative z-10 max-w-6xl mx-auto p-6 sm:p-8">
                <!-- Header -->
                <header class="flex items-center justify-between gap-4 py-8 mb-8 animate-fade-in">
                    <div class="flex items-center gap-4">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] opacity-50 animate-pulse" />
                            <div class="relative w-16 h-16 flex items-center justify-center rounded-2xl bg-gradient-to-br from-[#A855F7] to-[#9333EA] shadow-lg shadow-[#A855F7]/30">
                                <Database :size="28" class="text-themed-primary" />
                            </div>
                        </div>
                        <div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-themed-primary">
                                Backup & Restore
                            </h1>
                            <div class="flex items-center gap-2 mt-1">
                                <Clock :size="14" class="text-themed-secondary" />
                                <p class="text-themed-secondary">{{ serverTime }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="showSettings = true"
                            class="gap-1 border-themed hover:bg-themed-hover"
                        >
                            <Settings :size="16" />
                            Auto Backup Settings
                        </Button>
                        <Button
                            :disabled="creating"
                            @click="createBackup"
                            class="gap-2 bg-gradient-to-r from-[#A855F7] to-[#9333EA] text-themed-primary hover:from-[#9333EA] hover:to-[#A855F7]"
                        >
                            <RefreshCw :size="18" :class="{ 'animate-spin': creating }" />
                            {{ creating ? 'Creating...' : 'Create Backup' }}
                        </Button>
                    </div>
                </header>

                <!-- Auto Backup Settings Dialog -->
                <Dialog :open="showSettings" @update:open="showSettings = $event">
                    <DialogContent class="card-themed border-themed max-w-md">
                        <DialogHeader>
                            <DialogTitle class="text-themed-primary flex items-center gap-2">
                                <Sparkles :size="20" class="text-[#A855F7]" />
                                Auto Backup Settings
                            </DialogTitle>
                            <DialogDescription class="text-themed-secondary">
                                Configure automatic database backups
                            </DialogDescription>
                        </DialogHeader>

                        <div class="space-y-4 py-4">
                            <!-- Enable/Disable -->
                            <div class="flex items-center justify-between">
                                <div class="space-y-0.5">
                                    <Label for="enabled" class="text-themed-primary">Enable Auto Backup</Label>
                                    <p class="text-sm text-themed-tertiary">Automatically backup your database</p>
                                </div>
                                <Switch
                                    id="enabled"
                                    v-model="settingsForm.enabled"
                                />
                            </div>

                            <!-- Schedule -->
                            <div class="space-y-2">
                                <Label for="schedule" class="text-themed-primary">Schedule</Label>
                                <Select v-model="settingsForm.schedule">
                                    <SelectItem value="daily">Daily</SelectItem>
                                    <SelectItem value="weekly">Weekly</SelectItem>
                                    <SelectItem value="monthly">Monthly</SelectItem>
                                </Select>
                            </div>

                            <!-- Schedule Time -->
                            <div class="space-y-2">
                                <Label for="schedule_time" class="text-themed-primary">Time</Label>
                                <input
                                    id="schedule_time"
                                    v-model="settingsForm.schedule_time"
                                    type="time"
                                    class="w-full px-3 py-2 bg-themed-input border border-themed rounded-lg text-themed-primary focus:outline-none focus:ring-2 focus:ring-[#A855F7]/50"
                                />
                            </div>

                            <!-- Max Backups -->
                            <div class="space-y-2">
                                <Label for="max_backups" class="text-themed-primary">Max Auto Backups</Label>
                                <p class="text-sm text-themed-tertiary">Number of auto backups to keep (oldest will be deleted)</p>
                                <input
                                    id="max_backups"
                                    v-model.number="settingsForm.max_backups"
                                    type="number"
                                    min="1"
                                    max="50"
                                    class="w-full px-3 py-2 bg-themed-input border border-themed rounded-lg text-themed-primary focus:outline-none focus:ring-2 focus:ring-[#A855F7]/50"
                                />
                            </div>

                            <!-- Info -->
                            <div class="p-3 rounded-lg bg-[#A855F7]/10 border border-[#A855F7]/30">
                                <p class="text-sm text-themed-secondary">
                                    <span class="font-semibold">Info:</span> Auto backups are named with <code class="bg-themed-input px-1 rounded">auto-</code> prefix
                                </p>
                            </div>
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="outline" class="border-themed">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button
                                @click="saveSettings"
                                :disabled="savingSettings"
                                class="bg-gradient-to-r from-[#A855F7] to-[#9333EA] text-themed-primary hover:from-[#9333EA] hover:to-[#A855F7]"
                            >
                                <RefreshCw v-if="savingSettings" :size="16" class="animate-spin mr-1" />
                                {{ savingSettings ? 'Saving...' : 'Save Settings' }}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                <!-- Storage Location & Auto Backup Status -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8 animate-fade-in" style="--delay: 0.1s">
                    <!-- Storage Location Card -->
                    <Card class="card-themed backdrop-blur-xl border-themed hover:border-themed/50 transition-all duration-200">
                        <CardContent class="p-5">
                            <div class="flex items-start gap-4">
                                <div
                                    class="flex size-12 items-center justify-center rounded-xl transition-all duration-300"
                                    :class="disk === 's3'
                                        ? 'bg-gradient-to-br from-orange-500/20 to-amber-500/20 border border-orange-500/30'
                                        : 'bg-gradient-to-br from-blue-500/20 to-cyan-500/20 border border-blue-500/30'"
                                    >
                                    <Cloud
                                        v-if="disk === 's3'"
                                        :size="24"
                                        class="text-orange-500"
                                    />
                                    <HardDriveIcon
                                        v-else
                                        :size="24"
                                        class="text-blue-500"
                                    />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-sm font-semibold text-themed-quaternary uppercase tracking-wide mb-1">Storage</h3>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-bold text-themed-primary"
                                            :class="disk === 's3' ? 'text-orange-500' : 'text-blue-500'"
                                        >
                                            {{ disk === 's3' ? 'Amazon S3' : 'Local Storage' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-themed-tertiary mt-1">
                                        {{ disk === 's3' ? 'Cloud storage service' : 'Server filesystem' }}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Auto Backup Status Card -->
                    <Card class="card-themed backdrop-blur-xl border-themed hover:border-themed/50 transition-all duration-200">
                        <CardContent class="p-5">
                            <div class="flex items-start gap-4">
                                <div
                                    class="flex size-12 items-center justify-center rounded-xl transition-all duration-300"
                                    :class="settings.enabled
                                        ? 'bg-gradient-to-br from-green-500/20 to-emerald-500/20 border border-green-500/30'
                                        : 'bg-gradient-to-br from-gray-500/20 to-slate-500/20 border border-gray-500/30'"
                                >
                                    <Sparkles
                                        :size="24"
                                        :class="settings.enabled ? 'text-green-500' : 'text-gray-400'"
                                    />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-sm font-semibold text-themed-quaternary uppercase tracking-wide mb-1">Auto Backup</h3>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-bold text-themed-primary"
                                            :class="settings.enabled ? 'text-green-500' : 'text-themed-tertiary'"
                                        >
                                            {{ settings.enabled ? 'Enabled' : 'Disabled' }}
                                        </span>
                                        <div v-if="settings.enabled" class="flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-500/10 border border-green-500/20">
                                            <Clock :size="10" class="text-green-500" />
                                            <span class="text-xs text-green-500">{{ settings.schedule }}</span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-themed-tertiary mt-1">
                                        {{ settings.enabled ? `Runs at ${settings.schedule_time}` : 'Configure in settings' }}
                                    </p>
                                </div>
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
                                    class="gap-2 bg-gradient-to-r from-[#A855F7] to-[#9333EA] text-themed-primary"
                                >
                                    <RefreshCw :size="18" :class="{ 'animate-spin': creating }" />
                                    {{ creating ? 'Creating...' : 'Create Backup' }}
                                </Button>
                            </CardContent>
                        </Card>
                    </template>

                    <template v-else>
                        <div v-for="(backup, index) in backups" :key="backup.name" class="animate-fade-in" :style="`--delay: ${0.1 + (index * 0.05)}s`">
                            <Card class="card-themed backdrop-blur-xl border-themed hover:border-themed-hover transition-all duration-200" :class="isAutoBackup(backup.name) ? 'border-l-4 border-l-[#A855F7]' : ''">
                                <CardContent class="p-6">
                                    <div class="flex items-center gap-4">
                                        <!-- Backup Icon -->
                                        <div class="w-12 h-12 flex items-center justify-center rounded-xl bg-gradient-to-br from-[#A855F7]/20 to-[#9333EA]/20 border border-[#A855F7]/30 shrink-0">
                                            <FileDown :size="20" class="text-[#A855F7]" />
                                        </div>

                                        <!-- Backup Info -->
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2">
                                                <h3 class="font-semibold text-themed-primary truncate">{{ backup.name }}</h3>
                                                <Badge v-if="isAutoBackup(backup.name)" variant="secondary" class="gap-1 text-xs">
                                                    <Sparkles :size="10" class="text-[#A855F7]" />
                                                    Auto
                                                </Badge>
                                            </div>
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
                                            <!-- Download Button -->
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                @click="downloadBackup(backup.name)"
                                                class="gap-1 text-themed-secondary hover:text-[#A855F7] hover:bg-[#A855F7]/10"
                                                title="Download backup"
                                            >
                                                <FileDown :size="14" />
                                            </Button>

                                            <!-- Restore Button -->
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
                                                                class="bg-gradient-to-r from-[#A855F7] to-[#9333EA] text-themed-primary hover:from-[#9333EA] hover:to-[#A855F7]"
                                                            >
                                                                <RefreshCw v-if="restoring === backup.name" :size="14" class="animate-spin mr-1" />
                                                                {{ restoring === backup.name ? 'Restoring...' : 'Restore' }}
                                                            </Button>
                                                        </DialogClose>
                                                    </DialogFooter>
                                                </DialogContent>
                                            </Dialog>

                                            <!-- Delete Button -->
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
