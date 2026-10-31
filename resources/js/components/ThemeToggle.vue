<script setup lang="ts">
import { Sun, Moon } from '@lucide/vue';
import { useTheme } from '@/composables/useTheme';

const { resolved, toggle } = useTheme();
</script>

<template>
    <button
        type="button"
        @click="toggle"
        :aria-label="resolved === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
        :title="resolved === 'dark' ? 'Light mode' : 'Dark mode'"
        class="text-ink-muted hover:text-ink hover:bg-muted inline-flex size-9 items-center justify-center rounded-pill transition-colors"
    >
        <Sun v-if="resolved === 'dark'" :size="18" />
        <Moon v-else :size="18" />
    </button>
</template>
