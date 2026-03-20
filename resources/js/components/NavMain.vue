<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { type NavItem } from '@/types';

defineProps<{
    items: NavItem[];
}>();

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarMenu class="space-y-1">
        <SidebarMenuItem v-for="item in items" :key="item.title">
            <SidebarMenuButton
                as-child
                :is-active="isCurrentUrl(item.href)"
                :tooltip="item.title"
                class="text-themed-secondary hover:text-themed-primary group relative overflow-hidden transition-all duration-200 data-[active=true]:text-white"
            >
                <Link
                    :href="item.href"
                    class="relative z-10 flex items-center gap-3"
                >
                    <!-- Active state background -->
                    <div
                        class="absolute inset-0 bg-gradient-to-r from-purple-500 to-purple-600 opacity-0 transition-opacity duration-200 data-[active=true]:opacity-100 dark:data-[active=true]:opacity-100"
                    />

                    <!-- Content -->
                    <component
                        :is="item.icon"
                        class="dark:text-themed-tertiary dark:group-hover:text-themed-primary relative z-10 size-4 transition-transform duration-200 group-hover:scale-110 group-hover:rotate-3"
                    />
                    <span
                        class="dark:text-themed-secondary dark:group-hover:text-themed-primary relative z-10 font-medium"
                        >{{ item.title }}</span
                    >

                    <!-- Active indicator arrow -->
                    <ChevronRight
                        v-if="isCurrentUrl(item.href)"
                        class="relative z-10 ml-auto size-4 animate-in duration-200 fade-in slide-in-from-left-2"
                    />
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
