<script setup lang="ts">
import { Sun, Moon } from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme';

const { theme, toggle } = useTheme();
</script>

<template>
    <button
        type="button"
        @click="toggle"
        :aria-label="theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
        :title="theme === 'dark' ? 'Light mode' : 'Dark mode'"
        class="text-ink-muted hover:text-ink hover:bg-muted inline-flex size-9 items-center justify-center rounded-pill transition-colors"
    >
        <Sun v-if="theme === 'dark'" :size="18" />
        <Moon v-else :size="18" />
    </button>
</template>
