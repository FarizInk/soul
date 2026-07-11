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
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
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

    <FluidAppLayout :breadcrumbs="breadcrumbs">
        <!-- Auto Backup Disabled Warning -->
        <div
            v-if="auto_backup_disabled_reason"
            class="border-gold/30 bg-gold/10 mb-4 flex items-start gap-3 rounded-lg border px-4 py-3"
        >
            <AlertTriangle :size="18" class="mt-0.5 shrink-0 text-gold" />
            <div>
                <p class="text-sm font-semibold text-gold">Auto Backup Disabled</p>
                <p class="text-muted-foreground/70 mt-0.5 text-xs">{{ auto_backup_disabled_reason }}</p>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="bg-card mb-4 flex items-center justify-between rounded-lg p-3 border border-border">
            <div class="flex items-center gap-3">
                <h1 class="text-ink text-lg font-bold">Backup & Restore</h1>
                <span class="text-ink-muted text-xs">{{ serverTime }}</span>
            </div>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    @click="showSettings = true"
                    class="border-border hover:bg-muted gap-1.5"
                >
                    <Settings :size="14" />
                    Settings
                </Button>
                <Button
                    size="sm"
                    :disabled="creating"
                    @click="createBackup"
                    class="bg-primary hover:bg-primary-hover gap-1.5"
                >
                    <RefreshCw :size="14" :class="{ 'animate-spin': creating }" />
                    {{ creating ? 'Creating...' : 'Create Backup' }}
                </Button>
            </div>
        </div>

                <!-- Auto Backup Settings Dialog -->
                <Dialog :open="showSettings" @update:open="showSettings = $event">
                    <DialogContent class="bg-card rounded-lg max-w-md border border-border">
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
        <div class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
            <!-- Storage Location -->
            <div class="bg-card rounded-lg p-4 border border-border">
                <div class="flex items-start gap-3">
                    <div
                        class="bg-primary/10 flex size-9 shrink-0 items-center justify-center rounded-lg"
                    >
                        <Cloud v-if="disk === 's3'" :size="16" class="text-primary" />
                        <HardDriveIcon v-else :size="16" class="text-primary" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-muted-foreground/70 mb-0.5 text-[10px] font-medium uppercase tracking-wider">Storage</p>
                        <p class="text-foreground text-sm font-bold">
                            {{ disk === 's3' ? 'Amazon S3' : 'Local Storage' }}
                        </p>
                        <p class="text-muted-foreground/70 mt-0.5 text-xs">
                            {{ disk === 's3' ? 'Cloud storage service' : 'Server filesystem' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Auto Backup Status -->
            <div class="bg-card rounded-lg p-4 border border-border">
                <div class="flex items-start gap-3">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                        :class="settings.enabled ? 'bg-success/10' : 'bg-muted'"
                    >
                        <Sparkles :size="16" :class="settings.enabled ? 'text-success' : 'text-muted-foreground/70'" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-muted-foreground/70 mb-0.5 text-[10px] font-medium uppercase tracking-wider">Auto Backup</p>
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold" :class="settings.enabled ? 'text-success' : 'text-muted-foreground/70'">
                                {{ settings.enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                            <span
                                v-if="settings.enabled"
                                class="border-success/20 bg-success/10 text-success inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px]"
                            >
                                <Clock :size="9" />
                                {{ settings.schedule }}
                            </span>
                        </div>
                        <p class="text-muted-foreground/70 mt-0.5 text-xs">
                            {{ settings.enabled ? `Runs at ${settings.schedule_time}` : 'Configure in settings' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Backups List -->
        <div>
            <!-- Loading -->
            <div
                v-if="loadingBackups"
                class="bg-card flex flex-col items-center justify-center gap-3 rounded-lg p-16 border border-border"
            >
                <RefreshCw :size="20" class="text-muted-foreground/70 animate-spin" />
                <p class="text-muted-foreground/70 text-sm">Loading backups...</p>
            </div>

            <!-- Error -->
            <div
                v-else-if="backupsError"
                class="bg-card flex flex-col items-center justify-center rounded-lg p-16 border border-border"
            >
                <div class="border-border bg-popover mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                    <AlertTriangle :size="22" class="text-gold" />
                </div>
                <h3 class="text-foreground mb-2 text-base font-bold">Couldn't load backups</h3>
                <p class="text-muted-foreground/70 mb-5 text-sm">{{ backupsError }}</p>
                <Button variant="outline" class="gap-1.5" @click="fetchBackups">
                    <RefreshCw :size="14" />
                    Retry
                </Button>
            </div>

            <template v-else-if="backups.length === 0">
                <div class="bg-card flex flex-col items-center justify-center rounded-lg p-16 border border-border">
                    <div class="border-border bg-popover mb-4 flex h-12 w-12 items-center justify-center rounded-lg border">
                        <Database :size="22" class="text-muted-foreground/70" />
                    </div>
                    <h3 class="text-foreground mb-1 text-base font-bold">No backups found</h3>
                    <p class="text-muted-foreground/70 mb-5 text-sm">Create your first backup to get started</p>
                    <Button
                        :disabled="creating"
                        @click="createBackup"
                        class="bg-primary hover:bg-primary-hover gap-1.5"
                    >
                        <RefreshCw :size="14" :class="{ 'animate-spin': creating }" />
                        {{ creating ? 'Creating...' : 'Create Backup' }}
                    </Button>
                </div>
            </template>

            <template v-else>
                <div class="divide-border divide-y rounded-lg border border-border">
                    <div
                        v-for="backup in backups"
                        :key="backup.name"
                        class="tv-row group flex items-center justify-between flex-wrap gap-4 px-3 py-2.5"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <!-- Backup Icon -->
                            <div class="bg-primary/10 flex size-8 shrink-0 items-center justify-center rounded-lg">
                                <FileDown :size="15" class="text-primary" />
                            </div>

                            <!-- Backup Info -->
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-foreground truncate text-sm font-semibold">
                                        {{ backup.name }}
                                    </h3>
                                    <span
                                        v-if="isAutoBackup(backup.name)"
                                        class="bg-primary/10 text-primary inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium"
                                    >
                                        <Sparkles :size="9" />
                                        Auto
                                    </span>
                                </div>
                                <div class="text-muted-foreground/70 mt-0.5 flex items-center gap-3 text-xs">
                                    <span class="flex items-center gap-1">
                                        <HardDrive :size="11" />
                                        {{ backup.size_formatted }}
                                    </span>
                                    <span class="flex items-center gap-1">
                                        <Calendar :size="11" />
                                        {{ formatDate(backup.date) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex shrink-0 items-center gap-1">
                            <!-- Download -->
                            <Button
                                variant="ghost"
                                size="sm"
                                @click="downloadBackup(backup.name)"
                                class="text-muted-foreground hover:bg-primary/10 hover:text-primary"
                                title="Download backup"
                            >
                                <FileDown :size="13" />
                            </Button>

                            <!-- Restore -->
                            <Dialog>
                                <DialogTrigger as-child>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        :disabled="restoring === backup.name"
                                        class="border-border hover:bg-muted gap-1.5"
                                    >
                                        <RefreshCw :size="13" :class="{ 'animate-spin': restoring === backup.name }" />
                                        Restore
                                    </Button>
                                </DialogTrigger>
                                <DialogContent class="bg-card rounded-lg border border-border">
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
                                        class="text-muted-foreground/70 hover:bg-destructive/10 hover:text-destructive"
                                    >
                                        <Trash2 :size="13" :class="{ 'animate-pulse': deleting === backup.name }" />
                                    </Button>
                                </DialogTrigger>
                                <DialogContent class="bg-card rounded-lg border border-border">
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
    </FluidAppLayout>
</template>
