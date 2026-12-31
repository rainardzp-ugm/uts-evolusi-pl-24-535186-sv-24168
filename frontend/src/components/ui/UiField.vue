<template>
  <div class="ui-field" :class="{ 'has-error': !!error }">
    <label class="ui-field__label" :for="inputId">{{ label }}</label>
    <input
      :id="inputId"
      v-model="model"
      class="ui-field__input"
      :class="{ 'is-mono': numeric }"
      :type="type"
      :inputmode="numeric ? 'numeric' : undefined"
      :autocomplete="autocomplete"
      :required="required"
      :min="min"
      :max="max"
      :placeholder="placeholder"
      :disabled="disabled"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="describedBy"
    />
    <p v-if="error" :id="`${inputId}-error`" class="ui-field__error">{{ error }}</p>
    <p v-else-if="hint" :id="`${inputId}-hint`" class="ui-field__hint">{{ hint }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed, useId } from 'vue'

const props = withDefaults(
  defineProps<{
    label: string
    type?: 'text' | 'email' | 'password' | 'number'
    error?: string
    hint?: string
    placeholder?: string
    autocomplete?: string
    required?: boolean
    disabled?: boolean
    min?: number
    max?: number
  }>(),
  { type: 'text', required: false, disabled: false },
)

const model = defineModel<string | number>({ default: '' })
const inputId = `field-${useId()}`
const numeric = computed(() => props.type === 'number')
const describedBy = computed(() => {
  if (props.error) return `${inputId}-error`
  if (props.hint) return `${inputId}-hint`
  return undefined
})
</script>

<style scoped>
.ui-field {
  display: flex;
  flex-direction: column;
  gap: var(--space-1);
  min-width: 0;
}

.ui-field__label {
  font-size: var(--text-sm);
  font-weight: var(--weight-medium);
  color: var(--color-ink);
}

.ui-field__input {
  height: var(--control-h-md);
  padding: 0 var(--space-3);
  border: 1px solid var(--color-border-strong);
  border-radius: var(--radius-md);
  background: var(--color-surface);
  font-size: var(--text-md);
  width: 100%;
}
.ui-field__input.is-mono {
  font-variant-numeric: tabular-nums;
}
.ui-field__input::placeholder {
  color: var(--color-ink-subtle);
}
.ui-field__input:focus-visible {
  outline: 2px solid var(--color-focus);
  outline-offset: 0;
  border-color: var(--color-focus);
}
.ui-field__input:disabled {
  background: var(--color-surface-sunken);
  cursor: not-allowed;
}

.has-error .ui-field__input {
  border-color: var(--color-danger);
}

.ui-field__hint,
.ui-field__error {
  font-size: var(--text-xs);
}
.ui-field__hint {
  color: var(--color-ink-muted);
}
.ui-field__error {
  color: var(--color-danger);
}
</style>
