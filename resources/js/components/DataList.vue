<script setup lang="ts">
/**
 * DataList — container for dense rows. Two variants:
 *  - bordered (default): `divide-y border` wrapper (finance, api-keys, backups).
 *  - borderless: `space-y-3` of tv-card rows (notes/index card list).
 *
 * If `items` is provided, renders a scoped slot per item as a DataRow; otherwise
 * the default slot holds manual rows.
 */
withDefaults(
    defineProps<{
        bordered?: boolean;
        items?: unknown[];
    }>(),
    { bordered: true },
);
</script>

<template>
    <div v-if="bordered" class="border-border divide-border divide-y overflow-hidden rounded-lg border">
        <slot />
    </div>
    <div v-else class="space-y-3">
        <slot />
    </div>
</template>