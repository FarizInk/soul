<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { usePage } from '@inertiajs/vue3';

// Use runtime app name from shared props (config('app.name'))
const appName = usePage().props.name as string || import.meta.env.VITE_APP_NAME || 'Laravel';
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-lg bg-gradient-to-br from-[#FFD700] to-[#EAB308] shadow-lg shadow-[#FFD700]/20"
    >
        <AppLogoIcon class="size-5 fill-current text-white" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold text-themed-primary">{{ appName }}</span>
    </div>
</template>
