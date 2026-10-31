<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Monitor, Moon, Sun } from '@lucide/vue';
import PerformanceModeToggle from '@/components/PerformanceModeToggle.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useTheme } from '@/composables/useTheme';
import FluidAppLayout from '@/layouts/FluidAppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/appearance';
import { type BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: edit().url,
    },
];

const { mode, setMode } = useTheme();

const options = [
    { value: 'dark' as const, label: 'Dark', icon: Moon, desc: 'Blackhole canvas, the default' },
    { value: 'light' as const, label: 'Light', icon: Sun, desc: 'Lavender canvas, dark ink' },
    { value: 'system' as const, label: 'Auto', icon: Monitor, desc: 'Follows your device setting' },
];
</script>

<template>
    <FluidAppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <h1 class="sr-only">Appearance Settings</h1>

        <SettingsLayout>
            <Card>
                <CardHeader>
                    <CardTitle>Appearance settings</CardTitle>
                    <CardDescription>
                        Choose how Soul looks to you. Your choice is saved on this device.
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-6">
                    <div class="space-y-2">
                        <Label>Theme</Label>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <button
                                v-for="opt in options"
                                :key="opt.value"
                                type="button"
                                :aria-pressed="mode === opt.value"
                                @click="setMode(opt.value)"
                                class="bg-card hover:bg-muted border-border flex items-center gap-3 rounded-lg border p-4 text-left transition-colors"
                                :class="mode === opt.value ? 'ring-2 ring-primary ring-offset-2 ring-offset-background' : ''"
                            >
                                <div
                                    class="flex size-9 items-center justify-center rounded-lg"
                                    :class="mode === opt.value ? 'bg-primary text-primary-foreground' : 'bg-muted text-ink-muted'"
                                >
                                    <component :is="opt.icon" :size="18" />
                                </div>
                                <div>
                                    <p class="text-ink text-sm font-medium">{{ opt.label }}</p>
                                    <p class="text-muted-foreground text-xs">{{ opt.desc }}</p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <PerformanceModeToggle />
                </CardContent>
            </Card>
        </SettingsLayout>
    </FluidAppLayout>
</template>
