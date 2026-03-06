<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="relative min-h-[calc(100vh-4rem)] theme-bg-gradient">
                <!-- Animated Background Blobs -->
                <div class="fixed inset-0 overflow-hidden pointer-events-none">
                    <div class="gradient-blob blob-1 blob-green blob-green-light blob-green-dark light-blob" />
                    <div class="gradient-blob blob-2 blob-green blob-green-light blob-green-dark light-blob" />
                    <div class="gradient-blob blob-3 blob-green blob-green-light blob-green-dark light-blob" />
                </div>
                <div class="relative z-10 bg-noise-overlay">
                    <slot />
                </div>
            </div>
        </AppContent>
    </AppShell>
</template>
