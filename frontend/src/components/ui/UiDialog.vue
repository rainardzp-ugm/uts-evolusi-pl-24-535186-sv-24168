<template>
  <dialog
    ref="dialogEl"
    class="ui-dialog"
    :aria-labelledby="titleId"
    :aria-describedby="descId"
    @cancel.prevent="emit('close')"
    @click="onBackdrop"
  >
    <div class="ui-dialog__panel">
      <h2 :id="titleId" class="ui-dialog__title">{{ title }}</h2>
      <div :id="descId" class="ui-dialog__body"><slot /></div>
      <div v-if="$slots.actions" class="ui-dialog__actions"><slot name="actions" /></div>
    </div>
  </dialog>
</template>

<script setup lang="ts">
import { ref, watch, onMounted, useId } from 'vue'

const props = defineProps<{ open: boolean; title: string }>()
const emit = defineEmits<{ close: [] }>()

const dialogEl = ref<HTMLDialogElement | null>(null)
const uid = useId()
const titleId = `dialog-${uid}-title`
const descId = `dialog-${uid}-desc`

// <dialog>.showModal() memberi focus trap, Esc, dan inert pada latar.
function sync(open: boolean) {
  const el = dialogEl.value
  if (!el || typeof el.showModal !== 'function') return
  if (open && !el.open) el.showModal()
  if (!open && el.open) el.close()
}

watch(() => props.open, sync)
onMounted(() => sync(props.open))

function onBackdrop(event: MouseEvent) {
  if (event.target === dialogEl.value) emit('close')
}
</script>

<style scoped>
.ui-dialog {
  width: min(440px, calc(100vw - 2 * var(--space-4)));
  padding: 0;
  border: 0;
  border-radius: var(--radius-lg);
  background: var(--color-surface);
  color: var(--color-ink);
  box-shadow: var(--shadow-lg);
}
.ui-dialog::backdrop {
  background: var(--color-overlay);
}
.ui-dialog__panel {
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
  padding: var(--space-6);
}
.ui-dialog__title {
  font-size: var(--text-xl);
}
.ui-dialog__body {
  color: var(--color-ink-muted);
  font-size: var(--text-sm);
}
.ui-dialog__actions {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
  margin-top: var(--space-3);
}
</style>
