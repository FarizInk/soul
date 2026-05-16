<script setup lang="ts">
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
    <AppSidebar :breadcrumbs="breadcrumbs">
        <div class="theme-bg-gradient relative min-h-[calc(100vh-4rem)]">
            <!-- Animated Background Blobs -->
            <div class="pointer-events-none fixed inset-0 overflow-hidden">
                <div
                    class="gradient-blob blob-1 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-2 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
                <div
                    class="gradient-blob blob-3 blob-primary blob-primary-light blob-primary-dark light-blob"
                />
            </div>
            <div class="bg-noise-overlay relative z-10">
                <AppSidebarHeader :breadcrumbs="breadcrumbs" />
                <div class="mx-auto max-w-6xl p-6 sm:p-8">
                    <slot />
                </div>
            </div>
        </div>
    </AppSidebar>
</template>
