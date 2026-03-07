<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  modelValue?: boolean
  disabled?: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const switched = computed(() => props.modelValue ?? false)

const toggle = () => {
  emit('update:modelValue', !switched.value)
}
</script>

<template>
  <button
    type="button"
    role="switch"
    :disabled="disabled"
    @click="toggle"
    :class="[
      'peer inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full border-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD700]/50 disabled:cursor-not-allowed disabled:opacity-50',
      switched ? 'bg-[#FFD700] border-transparent' : 'bg-themed-input border-themed'
    ]"
  >
    <span
      :class="[
        'block h-4 w-4 rounded-full bg-background shadow-lg transition-transform',
        switched ? 'translate-x-4' : 'translate-x-0'
      ]"
    />
  </button>
</template>
