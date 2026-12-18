<template>
  <div class="ui-toasts" aria-live="polite" aria-atomic="false">
    <div
      v-for="toast in toasts"
      :key="toast.id"
      class="ui-toast"
      :class="`ui-toast--${toast.tone}`"
      :role="toast.tone === 'danger' ? 'alert' : 'status'"
    >
      <p class="ui-toast__text">{{ toast.message }}</p>
      <button type="button" class="ui-toast__close" @click="dismiss(toast.id)">
        <span aria-hidden="true">×</span>
        <span class="visually-hidden">Tutup notifikasi</span>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useToast } from './useToast'

const { toasts, dismiss } = useToast()
</script>

<style scoped>
.ui-toasts {
  position: fixed;
  right: var(--space-4);
  bottom: var(--space-4);
  z-index: 50;
  display: flex;
  flex-direction: column;
  gap: var(--space-2);
  width: min(380px, calc(100vw - 2 * var(--space-4)));
}

.ui-toast {
  display: flex;
  align-items: flex-start;
  gap: var(--space-3);
  padding: var(--space-3) var(--space-3) var(--space-3) var(--space-4);
  border-radius: var(--radius-md);
  border-left: 4px solid;
  background: var(--color-ink);
  color: var(--color-surface);
  box-shadow: var(--shadow-lg);
  font-size: var(--text-sm);
}
.ui-toast--success {
  border-left-color: var(--color-success-on-dark);
}
.ui-toast--danger {
  border-left-color: var(--color-danger-on-dark);
}
.ui-toast__text {
  flex: 1;
  padding-top: 2px;
}
.ui-toast__close {
  flex-shrink: 0;
  width: 1.75rem;
  height: 1.75rem;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  color: inherit;
  font-size: var(--text-lg);
  line-height: 1;
  cursor: pointer;
  opacity: 0.7;
}
.ui-toast__close:hover {
  opacity: 1;
}
</style>
