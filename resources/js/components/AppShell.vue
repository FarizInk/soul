<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { SidebarProvider } from '@/components/ui/sidebar';
import type { AppShellVariant } from '@/types';

type Props = {
    variant?: AppShellVariant;
};

defineProps<Props>();

const isOpen = usePage().props.sidebarOpen;
</script>

<template>
    <div
        v-if="variant === 'header'"
        class="flex min-h-screen w-full flex-col bg-[#0a0a0a]"
    >
        <slot />
    </div>
    <SidebarProvider v-else :default-open="isOpen" class="bg-[#0a0a0a]">
        <slot />
    </SidebarProvider>
</template>
