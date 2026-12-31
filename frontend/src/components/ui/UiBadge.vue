<template>
  <span class="ui-badge" :class="`ui-badge--${tone}`"><slot /></span>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ tone?: 'neutral' | 'success' | 'warning' | 'danger' }>(), {
  tone: 'neutral',
})
</script>

<style scoped>
.ui-badge {
  display: inline-flex;
  align-items: center;
  height: 1.375rem;
  padding: 0 var(--space-2);
  border-radius: var(--radius-pill);
  font-size: var(--text-xs);
  font-weight: var(--weight-medium);
  white-space: nowrap;
}
.ui-badge--neutral {
  background: var(--color-surface-sunken);
  color: var(--color-ink-muted);
}
.ui-badge--success {
  background: var(--color-success-soft);
  color: var(--color-success);
}
.ui-badge--warning {
  background: var(--color-warning-soft);
  color: var(--color-warning);
}
.ui-badge--danger {
  background: var(--color-danger-soft);
  color: var(--color-danger);
}
</style>
