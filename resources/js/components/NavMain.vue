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
                class="relative overflow-hidden text-themed-secondary hover:text-themed-primary data-[active=true]:text-white transition-all duration-200 group"
            >
                <Link :href="item.href" class="flex items-center gap-3 relative z-10">
                    <!-- Active state background -->
                    <div class="absolute inset-0 bg-gradient-to-r from-purple-500 to-purple-600 opacity-0 data-[active=true]:opacity-100 transition-opacity duration-200 dark:data-[active=true]:opacity-100" />

                    <!-- Content -->
                    <component :is="item.icon" class="size-4 transition-transform duration-200 group-hover:scale-110 group-hover:rotate-3 relative z-10 dark:text-themed-tertiary dark:group-hover:text-themed-primary" />
                    <span class="font-medium relative z-10 dark:text-themed-secondary dark:group-hover:text-themed-primary">{{ item.title }}</span>

                    <!-- Active indicator arrow -->
                    <ChevronRight
                        v-if="isCurrentUrl(item.href)"
                        class="size-4 ml-auto relative z-10 animate-in slide-in-from-left-2 fade-in duration-200"
                    />
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
