<script setup lang="ts">
import type { Component } from 'vue';

/**
 * EmptyState — centered empty placeholder. Unifies the 5 inline p-12 + icon-tile
 * + h3 + copy + button blocks. `borderless` toggles the shadow-only variant
 * (notes/index) vs the bordered card (tags/index).
 *
 * Slot: actions (the CTA button(s)).
 */
withDefaults(
    defineProps<{
        icon: Component;
        title: string;
        description: string;
        borderless?: boolean;
    }>(),
    { borderless: false },
);
</script>

<template>
    <div
        class="bg-card mt-2 flex flex-col items-center justify-center rounded-lg p-12 text-center"
        :class="borderless ? 'shadow-sm' : 'border border-border'"
    >
        <div class="bg-surface-2 mb-4 flex h-14 w-14 items-center justify-center rounded-lg">
            <component :is="icon" :size="26" class="text-ink-muted" />
        </div>
        <h3 class="text-ink mb-1 text-base font-display font-medium">{{ title }}</h3>
        <p class="text-ink-muted mb-5 text-sm">{{ description }}</p>
        <div v-if="$slots.actions" class="flex items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>