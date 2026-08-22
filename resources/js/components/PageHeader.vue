<script setup lang="ts">
/**
 * PageHeader — the page toolbar. Unifies the ~10 inline toolbars that drifted
 * (padding p-2.5 vs p-3, h1 font-bold vs font-display). Use on index/list and
 * create/edit pages. Reading-quiet pages (notes/show) keep their own slim bar.
 *
 * Slots: actions (right), filters (below the title row), default (extra below).
 */
withDefaults(
    defineProps<{
        title: string;
        count?: number | string;
        description?: string;
        borderless?: boolean;
    }>(),
    { borderless: false },
);
</script>

<template>
    <div
        class="bg-card mb-3 flex flex-wrap items-center gap-2 rounded-lg p-3"
        :class="borderless ? 'shadow-sm' : 'border border-border'"
    >
        <div class="flex flex-1 items-center gap-2 pr-1">
            <h1 class="text-ink text-base font-display font-medium">{{ title }}</h1>
            <span v-if="count != null" class="text-ink-muted font-mono text-xs tabular-nums">{{ count }}</span>
            <p v-if="description" class="text-ink-muted text-xs">{{ description }}</p>
        </div>
        <div v-if="$slots.actions" class="ml-auto flex items-center gap-2">
            <slot name="actions" />
        </div>
        <div v-if="$slots.filters" class="flex w-full flex-wrap items-center gap-1.5 pt-1">
            <slot name="filters" />
        </div>
        <slot />
    </div>
</template>