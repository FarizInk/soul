<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PerformanceModeToggle from '@/components/PerformanceModeToggle.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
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
                        Update your account's appearance settings
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-6">
                    <div class="space-y-2">
                        <Label>Theme</Label>
                        <p class="text-muted-foreground text-sm">
                            Soul runs in dark mode only.
                        </p>
                        <div
                            class="bg-muted text-muted-foreground inline-flex w-fit items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium"
                        >
                            Dark
                        </div>
                    </div>

                    <PerformanceModeToggle />
                </CardContent>
            </Card>
        </SettingsLayout>
    </FluidAppLayout>
</template>
