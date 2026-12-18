<template>
  <div class="ui-alert" :class="`ui-alert--${tone}`" :role="tone === 'danger' ? 'alert' : 'status'">
    <div class="ui-alert__body">
      <p v-if="title" class="ui-alert__title">{{ title }}</p>
      <p class="ui-alert__text"><slot /></p>
    </div>
    <div v-if="$slots.action" class="ui-alert__action"><slot name="action" /></div>
  </div>
</template>

<script setup lang="ts">
withDefaults(defineProps<{ tone?: 'info' | 'danger' | 'warning'; title?: string }>(), {
  tone: 'info',
})
</script>

<style scoped>
.ui-alert {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-4);
  padding: var(--space-3) var(--space-4);
  border: 1px solid;
  border-left-width: 4px;
  border-radius: var(--radius-md);
  font-size: var(--text-sm);
}
.ui-alert--info {
  background: var(--color-accent-soft);
  border-color: var(--color-accent);
}
.ui-alert--warning {
  background: var(--color-warning-soft);
  border-color: var(--color-warning);
}
.ui-alert--danger {
  background: var(--color-danger-soft);
  border-color: var(--color-danger);
}
.ui-alert__title {
  font-weight: var(--weight-semibold);
}
.ui-alert__action {
  flex-shrink: 0;
}
</style>
