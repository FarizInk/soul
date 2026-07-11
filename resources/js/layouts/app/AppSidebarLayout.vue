<script setup lang="ts">
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import CommandPalette from '@/components/CommandPalette.vue';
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
        <CommandPalette />
        <div class="bg-background relative min-h-[calc(100vh-4rem)]">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <div class="tv-page mx-auto max-w-6xl p-6 sm:p-8">
                <slot />
            </div>
        </div>
    </AppSidebar>
</template>
