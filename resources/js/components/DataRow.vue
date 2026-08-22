<script setup lang="ts">
import type { Component } from 'vue';

/**
 * DataRow — one dense list row. Reuses `.tv-row` / `.tv-row-actions` from
 * motion.css (hover fill + revealed actions). In the borderless card variant
 * (used with `<DataList :bordered="false">`), it adds `tv-card` for the hover
 * lift and a card surface.
 *
 * Slots: title (override the title text), meta (secondary line — tags/date),
 * default (extra below), actions (hover-revealed, wrapped in .tv-row-actions).
 */
withDefaults(
    defineProps<{
        icon?: Component;
        title?: string;
        href?: string;
        active?: boolean;
        borderless?: boolean;
    }>(),
    { borderless: false, active: false },
);
</script>

<template>
    <div
        class="group relative flex items-center gap-3 px-3 py-2.5 transition-colors"
        :class="
            borderless
                ? 'tv-card bg-card rounded-lg p-5'
                : 'tv-row'
        "
    >
        <div
            v-if="icon"
            class="bg-surface-2 flex size-8 shrink-0 items-center justify-center rounded-lg"
        >
            <component :is="icon" :size="14" class="text-ink-muted" />
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <h3
                    v-if="title || $slots.title"
                    class="truncate text-sm font-medium"
                    :class="active ? 'text-ink' : 'text-ink'"
                >
                    <slot name="title">{{ title }}</slot>
                </h3>
            </div>
            <slot name="meta" />
            <slot />
        </div>

        <div class="tv-row-actions relative z-10 flex shrink-0 items-center gap-1">
            <slot name="actions" />
        </div>
    </div>
</template>