<script setup lang="ts">
/**
 * FormField — a single form field wrapper. Unifies the two competing field
 * impls (page-form raw `<input>` + inline error vs shadcn Label+Input+InputError).
 * Default control is the page-form aesthetic (rounded-lg px-4 py-2.5 bg-card);
 * override via the default slot for TiptapEditor / color pickers / toggles.
 *
 * v-model on the default control is the caller's responsibility — pass
 * `modelValue` + emit, or just slot your own control.
 */
withDefaults(
    defineProps<{
        label: string;
        required?: boolean;
        error?: string;
        hint?: string;
        id?: string;
        as?: string;
        modelValue?: string | number;
    }>(),
    { as: 'text' },
);

defineEmits<{ 'update:modelValue': [value: string] }>();
</script>

<template>
    <div class="space-y-2">
        <label :for="id" class="text-ink block text-sm font-medium">
            {{ label }} <span v-if="required" class="text-danger">*</span>
        </label>

        <slot>
            <input
                :id="id"
                :type="as"
                :value="modelValue"
                @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
                class="bg-card border-border text-ink placeholder:text-ink-muted w-full rounded-lg border px-4 py-2.5 transition-all focus:border-primary/30 focus:ring-2 focus:ring-primary/10 focus:outline-none"
                :class="{ 'border-danger/50 focus:border-danger/50 focus:ring-danger/20': error }"
            />
        </slot>

        <p v-if="error" class="text-danger text-sm">{{ error }}</p>
        <p v-else-if="hint" class="text-ink-muted text-xs">{{ hint }}</p>
    </div>
</template>