<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import PerformanceModeToggle from '@/components/PerformanceModeToggle.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { edit } from '@/routes/appearance';
import { type BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: edit().url,
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <h1 class="sr-only">Appearance Settings</h1>

        <SettingsLayout>
            <Card>
                <CardHeader>
                    <CardTitle>Appearance settings</CardTitle>
                    <CardDescription>
                        Update your account's appearance settings
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-6">
                    <div class="space-y-2">
                        <Label>Theme</Label>
                        <p class="text-muted-foreground text-sm">
                            Select how the application looks on this device.
                        </p>
                        <AppearanceTabs />
                    </div>

                    <PerformanceModeToggle />
                </CardContent>
            </Card>
        </SettingsLayout>
    </AppLayout>
</template>
