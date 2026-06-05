<script setup lang="ts">
import { inject } from 'vue'
import { Check } from 'lucide-vue-next'

const props = defineProps<{
  value: string | number
}>()

const selectOption = inject<(value: string | number) => void>('selectOption', () => {})
</script>

<template>
  <div
    @click="selectOption(value)"
    class="relative flex w-full cursor-pointer select-none items-center rounded-sm py-1.5 pl-8 pr-2 text-sm outline-none hover:bg-themed-hover text-themed-primary"
  >
    <span class="absolute left-2 flex h-3.5 w-3.5 items-center justify-center opacity-0 peer-checked:opacity-100">
      <Check :size="14" class="h-4 w-4 text-[#533afd]" />
    </span>
    <slot />
  </div>
</template>
