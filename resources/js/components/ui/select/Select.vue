<script setup lang="ts">
import { ref, computed, provide, onMounted, onUnmounted, useSlots } from 'vue'

const props = defineProps<{
  modelValue?: string | number
  placeholder?: string
  disabled?: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
}>()

const isOpen = ref(false)
const slots = useSlots()

// Find the label for the selected value
const selectedLabel = computed(() => {
  if (!props.modelValue) return props.placeholder || 'Select...'

  // Try to find the slot with matching value
  const defaultSlot = slots.default?.()
  if (defaultSlot) {
    for (const node of defaultSlot) {
      if (node.type === 1 && node.props?.value === props.modelValue) {
        return node.children?.[0]?.children || props.modelValue
      }
    }
  }

  return props.modelValue || props.placeholder || 'Select...'
})

const selectOption = (value: string | number) => {
  emit('update:modelValue', value)
  isOpen.value = false
}

provide('selectOption', selectOption)

const handleClickOutside = (event: MouseEvent) => {
  if (isOpen.value) {
    const target = event.target as HTMLElement
    if (!target.closest('.select-dropdown')) {
      isOpen.value = false
    }
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<template>
  <div class="relative select-dropdown">
    <button
      type="button"
      :disabled="disabled"
      @click="isOpen = !isOpen"
      class="inline-flex items-center justify-between rounded-md border border-themed bg-themed-input px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-[#533afd]/50 disabled:cursor-not-allowed disabled:opacity-50 w-[180px] text-themed-primary"
    >
      <span>{{ selectedLabel }}</span>
      <span class="ml-2 text-themed-tertiary">▼</span>
    </button>

    <div
      v-if="isOpen"
      class="absolute z-50 w-full mt-1 rounded-md border border-themed bg-themed-popover text-themed-primary shadow-lg"
    >
      <div class="p-1">
        <slot />
      </div>
    </div>
  </div>
</template>
