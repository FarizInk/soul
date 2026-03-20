<script setup lang="ts">
import { Ghost } from 'lucide-vue-next';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    class?: string;
};

defineProps<Props>();
</script>

<template>
    <Ghost
        :class="['fill-current', $props.class]"
        v-bind="$attrs"
    />
</template>
