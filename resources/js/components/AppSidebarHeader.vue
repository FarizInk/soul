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
        class="flex h-14 shrink-0 items-center gap-3 border-b border-themed/20 bg-themed-sidebar/95 backdrop-blur-xl px-4 lg:px-6 sticky top-0 z-30"
    >
        <!-- Mobile: Hamburger menu | Desktop: Spacer -->
        <button
            @click="openSidebar"
            class="lg:hidden p-1.5 rounded-lg text-themed-secondary hover:text-themed-primary hover:bg-themed-hover transition-colors shrink-0"
        >
            <MenuIcon :size="20" />
        </button>
        <div class="hidden lg:block w-6" />

        <!-- Breadcrumb -->
        <div class="flex items-center gap-2 flex-1 min-w-0">
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
            <template v-else>
                <Link
                    :href="home().url"
                    class="text-sm text-themed-secondary hover:text-themed-primary transition-colors"
                >
                    Home
                </Link>
            </template>
        </div>

        <!-- Right spacer for balance -->
        <div class="w-6 shrink-0 lg:hidden" />
    </header>
</template>
