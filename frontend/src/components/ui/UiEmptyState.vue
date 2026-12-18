<template>
  <div class="ui-empty">
    <p class="ui-empty__title">{{ title }}</p>
    <p v-if="description" class="ui-empty__text">{{ description }}</p>
    <div v-if="$slots.default" class="ui-empty__action"><slot /></div>
  </div>
</template>

<script setup lang="ts">
defineProps<{ title: string; description?: string }>()
</script>

<style scoped>
.ui-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: var(--space-2);
  padding: var(--space-10) var(--space-6);
  border: 1px dashed var(--color-border-strong);
  border-radius: var(--radius-lg);
  text-align: center;
}
.ui-empty__title {
  font-family: var(--font-display);
  font-size: var(--text-lg);
}
.ui-empty__text {
  max-width: 36ch;
  color: var(--color-ink-muted);
  font-size: var(--text-sm);
}
.ui-empty__action {
  margin-top: var(--space-2);
}
</style>
