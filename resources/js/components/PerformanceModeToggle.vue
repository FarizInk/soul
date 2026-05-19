<script setup lang="ts">
import { usePerformanceMode } from '@/composables/usePerformanceMode';
import Switch from '@/components/ui/switch/Switch.vue';
import { computed } from 'vue';

const { performanceMode, updatePerformanceMode } = usePerformanceMode();

const isFancy = computed(() => performanceMode.value === 'fancy');

const toggle = (value: boolean) => {
    updatePerformanceMode(value ? 'fancy' : 'performance');
};
</script>

<template>
    <div class="flex items-center justify-between gap-4 rounded-lg border border-themed bg-themed-input p-4">
        <div class="space-y-1">
            <p class="text-sm font-medium text-themed-primary">Performance Mode</p>
            <p class="text-xs text-themed-tertiary">
                Reduce animations and blur effects for lower CPU usage. Recommended for Firefox.
            </p>
        </div>
        <Switch :model-value="isFancy" @update:model-value="toggle" />
    </div>
</template>
