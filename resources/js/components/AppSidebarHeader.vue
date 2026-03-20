<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Menu as MenuIcon } from 'lucide-vue-next';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { home } from '@/routes';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

// Expose method to open sidebar (for mobile menu button)
const openSidebar = () => {
    if (typeof window !== 'undefined' && (window as any).openSidebar) {
        (window as any).openSidebar();
    }
};
</script>

<template>
    <header
        class="border-themed/20 bg-themed-sidebar/95 sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b px-4 backdrop-blur-xl lg:px-6"
    >
        <!-- Mobile: Hamburger menu | Desktop: Spacer -->
        <button
            @click="openSidebar"
            class="text-themed-secondary hover:text-themed-primary hover:bg-themed-hover shrink-0 rounded-lg p-1.5 transition-colors lg:hidden"
        >
            <MenuIcon :size="20" />
        </button>
        <div class="hidden w-6 lg:block" />

        <!-- Breadcrumb -->
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
            <template v-else>
                <Link
                    :href="home().url"
                    class="text-themed-secondary hover:text-themed-primary text-sm transition-colors"
                >
                    Home
                </Link>
            </template>
        </div>

        <!-- Right spacer for balance -->
        <div class="w-6 shrink-0 lg:hidden" />
    </header>
</template>
