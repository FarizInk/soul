<script setup lang="ts">
import { Ghost } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <Ghost
        :class="className"
        v-bind="$attrs"
    />
</template>
