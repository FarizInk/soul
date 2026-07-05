<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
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
    AlertTriangle,
} from 'lucide-vue-next';
import { onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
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
import { Select, SelectItem } from '@/components/ui/select';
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
    disk: string;
    settings: AutoBackupSettings;
    server_time: string;
    auto_backup_disabled_reason: string | null;
}

const props = defineProps<Props>();

// Loading states
const creating = ref(false);
const restoring = ref<string | null>(null);
const deleting = ref<string | null>(null);
const savingSettings = ref(false);
const showSettings = ref(false);

// Backup list — loaded client-side via axios so the page renders immediately
// without waiting on the (potentially slow) external disk read.
const backups = ref<Backup[]>([]);
const loadingBackups = ref(true);
const backupsError = ref<string | null>(null);

const fetchBackups = async () => {
    loadingBackups.value = true;
    backupsError.value = null;
    try {
        const { data } = await axios.get<{ backups: Backup[] }>(backupsRoute.list().url);
        backups.value = data.backups;
    } catch {
        backups.value = [];
        backupsError.value = 'Failed to load backups. Please try again.';
    } finally {
        loadingBackups.value = false;
    }
};

onMounted(fetchBackups);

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
    router.post(
        backupsRoute.store().url,
        {},
        {
            onFinish: () => {
                creating.value = false;
                fetchBackups();
            },
        },
    );
};

const restoreBackup = (backupName: string) => {
    restoring.value = backupName;
    router.post(
        backupsRoute.restore(backupName).url,
        {},
        {
            onFinish: () => {
                restoring.value = null;
                fetchBackups();
            },
        },
    );
};

const deleteBackup = (backupName: string) => {
    deleting.value = backupName;
    router.delete(
        backupsRoute.destroy(backupName).url,
        {},
        {
            onFinish: () => {
                deleting.value = null;
                fetchBackups();
            },
        },
    );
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
        const match = dateString.match(
            /(\d{4})-(\d{2})-(\d{2})\s+(\d{2}):(\d{2}):(\d{2})/,
        );
        if (match) {
            const [, year, month, day, hour, minute, second] = match;
            return new Date(
                parseInt(year),
                parseInt(month) - 1,
                parseInt(day),
                parseInt(hour),
                parseInt(minute),
                parseInt(second),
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
                <!-- Auto Backup Disabled Warning -->
            <div
                v-if="auto_backup_disabled_reason"
                class="mb-6 flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3"
            >
                <AlertTriangle :size="20" class="mt-0.5 shrink-0 text-amber-500" />
                <div>
                    <p class="text-sm font-semibold text-amber-500">Auto Backup Disabled</p>
                    <p class="text-muted-foreground/70 mt-0.5 text-xs">{{ auto_backup_disabled_reason }}</p>
                </div>
            </div>

            <!-- Header -->
                <header
                    class="animate-fade-in mb-6 flex items-center justify-between flex-wrap gap-4 py-6"
                >
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary">
                            <Database :size="22" class="text-primary-foreground" />
                        </div>
                        <div>
                            <h1 class="text-foreground text-2xl font-black tracking-tight sm:text-3xl">
                                Backup & Restore
                            </h1>
                            <div class="mt-0.5 flex items-center gap-2">
                                <Clock :size="14" class="text-muted-foreground" />
                                <p class="text-muted-foreground text-sm">{{ serverTime }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="showSettings = true"
                            class="border-border hover:bg-muted gap-1"
                        >
                            <Settings :size="16" />
                            Settings
                        </Button>
                        <Button
                            :disabled="creating"
                            @click="createBackup"
                            class="gap-2"
                        >
                            <RefreshCw :size="18" :class="{ 'animate-spin': creating }" />
                            {{ creating ? 'Creating...' : 'Create Backup' }}
                        </Button>
                    </div>
                </header>

                <!-- Auto Backup Settings Dialog -->
                <Dialog :open="showSettings" @update:open="showSettings = $event">
                    <DialogContent class="bg-card border border-border rounded-lg border-border max-w-md">
                        <DialogHeader>
                            <DialogTitle class="text-foreground flex items-center gap-2">
                                <Sparkles :size="20" class="text-primary" />
                                Auto Backup Settings
                            </DialogTitle>
                            <DialogDescription class="text-muted-foreground">
                                Configure automatic database backups
                            </DialogDescription>
                        </DialogHeader>

                        <div class="space-y-4 py-4">
                            <!-- Enable/Disable -->
                            <div class="flex items-center justify-between flex-wrap gap-4">
                                <div class="space-y-0.5">
                                    <Label for="enabled" class="text-foreground">Enable Auto Backup</Label>
                                    <p class="text-muted-foreground/70 text-sm">Automatically backup your database</p>
                                </div>
                                <Switch id="enabled" v-model="settingsForm.enabled" />
                            </div>

                            <!-- Schedule -->
                            <div class="space-y-2">
                                <Label for="schedule" class="text-foreground">Schedule</Label>
                                <Select v-model="settingsForm.schedule">
                                    <SelectItem value="daily">Daily</SelectItem>
                                    <SelectItem value="weekly">Weekly</SelectItem>
                                    <SelectItem value="monthly">Monthly</SelectItem>
                                </Select>
                            </div>

                            <!-- Schedule Time -->
                            <div class="space-y-2">
                                <Label for="schedule_time" class="text-foreground">Time</Label>
                                <input
                                    id="schedule_time"
                                    v-model="settingsForm.schedule_time"
                                    type="time"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-3 py-2 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                />
                            </div>

                            <!-- Max Backups -->
                            <div class="space-y-2">
                                <Label for="max_backups" class="text-foreground">Max Auto Backups</Label>
                                <p class="text-muted-foreground/70 text-sm">Number of auto backups to keep (oldest will be deleted)</p>
                                <input
                                    id="max_backups"
                                    v-model.number="settingsForm.max_backups"
                                    type="number"
                                    min="1"
                                    max="50"
                                    class="bg-popover border-border text-foreground w-full rounded-xl border px-3 py-2 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                                />
                            </div>

                            <!-- Info -->
                            <div class="rounded-xl border border-primary/30 bg-primary/10 p-3">
                                <p class="text-muted-foreground text-sm">
                                    <span class="font-semibold">Info:</span>
                                    Auto backups are named with
                                    <code class="bg-popover rounded px-1">auto-</code>
                                    prefix
                                </p>
                            </div>
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="outline">Cancel</Button>
                            </DialogClose>
                            <Button
                                @click="saveSettings"
                                :disabled="savingSettings"
                            >
                                <RefreshCw v-if="savingSettings" :size="16" class="mr-1 animate-spin" />
                                {{ savingSettings ? 'Saving...' : 'Save Settings' }}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                <!-- Storage Location & Auto Backup Status -->
                <div
                    class="animate-fade-in mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2"
                    style="--delay: 0.1s"
                >
                    <!-- Storage Location -->
                    <div class="bg-card border border-border rounded-lg p-5">
                        <div class="flex items-start gap-4">
                            <div
                                class="flex size-12 items-center justify-center rounded-xl"
                                :class="disk === 's3' ? 'bg-orange-500/10' : 'bg-blue-500/10'"
                            >
                                <Cloud v-if="disk === 's3'" :size="24" class="text-orange-500" />
                                <HardDriveIcon v-else :size="24" class="text-blue-500" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-muted-foreground/70 mb-1 text-xs font-medium uppercase tracking-wider">Storage</p>
                                <p class="text-foreground font-bold" :class="disk === 's3' ? 'text-orange-500' : 'text-blue-500'">
                                    {{ disk === 's3' ? 'Amazon S3' : 'Local Storage' }}
                                </p>
                                <p class="text-muted-foreground/70 mt-1 text-xs">
                                    {{ disk === 's3' ? 'Cloud storage service' : 'Server filesystem' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Auto Backup Status -->
                    <div class="bg-card border border-border rounded-lg p-5">
                        <div class="flex items-start gap-4">
                            <div
                                class="flex size-12 items-center justify-center rounded-xl"
                                :class="settings.enabled ? 'bg-emerald-500/10' : 'bg-popover'"
                            >
                                <Sparkles :size="24" :class="settings.enabled ? 'text-emerald-500' : 'text-muted-foreground/70'" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-muted-foreground/70 mb-1 text-xs font-medium uppercase tracking-wider">Auto Backup</p>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold" :class="settings.enabled ? 'text-emerald-500' : 'text-muted-foreground/70'">
                                        {{ settings.enabled ? 'Enabled' : 'Disabled' }}
                                    </span>
                                    <div
                                        v-if="settings.enabled"
                                        class="flex items-center gap-1 rounded-full border border-emerald-500/20 bg-emerald-500/10 px-2 py-0.5"
                                    >
                                        <Clock :size="10" class="text-emerald-500" />
                                        <span class="text-xs text-emerald-500">{{ settings.schedule }}</span>
                                    </div>
                                </div>
                                <p class="text-muted-foreground/70 mt-1 text-xs">
                                    {{ settings.enabled ? `Runs at ${settings.schedule_time}` : 'Configure in settings' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Backups List -->
                <div class="animate-fade-in space-y-4" style="--delay: 0.2s">
                    <!-- Loading -->
                    <div
                        v-if="loadingBackups"
                        class="bg-card border border-border rounded-lg flex flex-col items-center justify-center gap-3 p-16"
                    >
                        <RefreshCw :size="24" class="text-muted-foreground/70 animate-spin" />
                        <p class="text-muted-foreground/70 text-sm">Loading backups...</p>
                    </div>

                    <!-- Error -->
                    <div
                        v-else-if="backupsError"
                        class="bg-card border border-border rounded-lg flex flex-col items-center justify-center p-16"
                    >
                        <div class="bg-popover border-border mb-4 flex h-16 w-16 items-center justify-center rounded-xl border">
                            <AlertTriangle :size="28" class="text-amber-500" />
                        </div>
                        <h3 class="text-foreground mb-2 text-lg font-bold">Couldn't load backups</h3>
                        <p class="text-muted-foreground/70 mb-6 text-sm">{{ backupsError }}</p>
                        <Button variant="outline" class="gap-1" @click="fetchBackups">
                            <RefreshCw :size="16" />
                            Retry
                        </Button>
                    </div>

                    <template v-else-if="backups.length === 0">
                        <div class="bg-card border border-border rounded-lg flex flex-col items-center justify-center p-16">
                            <div class="bg-popover border-border mb-4 flex h-16 w-16 items-center justify-center rounded-xl border">
                                <Database :size="32" class="text-muted-foreground/70" />
                            </div>
                            <h3 class="text-foreground mb-2 text-xl font-bold">No backups found</h3>
                            <p class="text-muted-foreground/70 mb-6">Create your first backup to get started</p>
                            <Button
                                :disabled="creating"
                                @click="createBackup"
                                class="gap-2"
                            >
                                <RefreshCw :size="18" :class="{ 'animate-spin': creating }" />
                                {{ creating ? 'Creating...' : 'Create Backup' }}
                            </Button>
                        </div>
                    </template>

                    <template v-else>
                        <div
                            v-for="(backup, index) in backups"
                            :key="backup.name"
                            class="animate-fade-in"
                            :style="`--delay: ${0.1 + index * 0.05}s`"
                        >
                            <div
                                class="bg-card border border-border rounded-lg group flex items-center justify-between flex-wrap gap-4 p-5 transition-all duration-200 hover:bg-muted"
                                :class="isAutoBackup(backup.name) ? 'border-l-4 border-l-s-lime' : ''"
                            >
                                <div class="flex items-center gap-4">
                                    <!-- Backup Icon -->
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-primary/10">
                                        <FileDown :size="20" class="text-primary" />
                                    </div>

                                    <!-- Backup Info -->
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <h3 class="text-foreground truncate font-semibold">
                                                {{ backup.name }}
                                            </h3>
                                            <span
                                                v-if="isAutoBackup(backup.name)"
                                                class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                                            >
                                                <Sparkles :size="10" />
                                                Auto
                                            </span>
                                        </div>
                                        <div class="text-muted-foreground/70 mt-1 flex items-center gap-3 text-sm">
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
                                </div>

                                <!-- Actions -->
                                <div class="flex shrink-0 items-center gap-2">
                                    <!-- Download -->
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        @click="downloadBackup(backup.name)"
                                        class="text-muted-foreground gap-1 hover:bg-primary/10 hover:text-primary"
                                        title="Download backup"
                                    >
                                        <FileDown :size="14" />
                                    </Button>

                                    <!-- Restore -->
                                    <Dialog>
                                        <DialogTrigger as-child>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                :disabled="restoring === backup.name"
                                                class="border-border hover:bg-muted gap-1"
                                            >
                                                <RefreshCw :size="14" :class="{ 'animate-spin': restoring === backup.name }" />
                                                Restore
                                            </Button>
                                        </DialogTrigger>
                                        <DialogContent class="bg-card border border-border rounded-lg border-border">
                                            <DialogHeader>
                                                <DialogTitle class="text-foreground">Restore Backup?</DialogTitle>
                                                <DialogDescription class="text-muted-foreground">
                                                    This will replace your current database with the backup from
                                                    <strong>{{ formatDate(backup.date) }}</strong>. This action cannot be undone.
                                                </DialogDescription>
                                            </DialogHeader>
                                            <DialogFooter>
                                                <DialogClose as-child>
                                                    <Button variant="outline">Cancel</Button>
                                                </DialogClose>
                                                <DialogClose as-child>
                                                    <Button
                                                        @click="restoreBackup(backup.name)"
                                                        :disabled="restoring === backup.name"
                                                    >
                                                        <RefreshCw v-if="restoring === backup.name" :size="14" class="mr-1 animate-spin" />
                                                        {{ restoring === backup.name ? 'Restoring...' : 'Restore' }}
                                                    </Button>
                                                </DialogClose>
                                            </DialogFooter>
                                        </DialogContent>
                                    </Dialog>

                                    <!-- Delete -->
                                    <Dialog>
                                        <DialogTrigger as-child>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                :disabled="deleting === backup.name"
                                                class="text-muted-foreground/70 gap-1 hover:bg-red-500/10 hover:text-red-500"
                                            >
                                                <Trash2 :size="14" :class="{ 'animate-pulse': deleting === backup.name }" />
                                            </Button>
                                        </DialogTrigger>
                                        <DialogContent class="bg-card border border-border rounded-lg border-border">
                                            <DialogHeader>
                                                <DialogTitle class="text-foreground">Delete Backup?</DialogTitle>
                                                <DialogDescription class="text-muted-foreground">
                                                    Are you sure you want to delete <strong>{{ backup.name }}</strong>? This action cannot be undone.
                                                </DialogDescription>
                                            </DialogHeader>
                                            <DialogFooter>
                                                <DialogClose as-child>
                                                    <Button variant="outline">Cancel</Button>
                                                </DialogClose>
                                                <DialogClose as-child>
                                                    <Button
                                                        @click="deleteBackup(backup.name)"
                                                        :disabled="deleting === backup.name"
                                                        variant="destructive"
                                                    >
                                                        <RefreshCw v-if="deleting === backup.name" :size="14" class="mr-1 animate-spin" />
                                                        {{ deleting === backup.name ? 'Deleting...' : 'Delete' }}
                                                    </Button>
                                                </DialogClose>
                                            </DialogFooter>
                                        </DialogContent>
                                    </Dialog>
                                </div>
                            </div>
                        </div>
                    </template>
               </div>
           </AppLayout>
</template>
