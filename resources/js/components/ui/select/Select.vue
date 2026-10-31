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
      class="bg-control hover:bg-control-hover text-ink inline-flex h-12 w-[200px] items-center justify-between rounded-md px-4 text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50"
    >
      <span>{{ selectedLabel }}</span>
      <svg class="text-ink-muted ml-2" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </button>

    <div
      v-if="isOpen"
      class="bg-raised text-ink shadow-pop absolute z-50 mt-2 w-full rounded-md"
    >
      <div class="p-1">
        <slot />
      </div>
    </div>
  </div>
</template>
