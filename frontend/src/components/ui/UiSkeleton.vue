<template>
  <span class="ui-skeleton" :style="{ width, height }" aria-hidden="true" />
</template>

<script setup lang="ts">
withDefaults(defineProps<{ width?: string; height?: string }>(), {
  width: '100%',
  height: '1rem',
})
</script>

<style scoped>
.ui-skeleton {
  display: block;
  border-radius: var(--radius-sm);
  background: var(--color-surface-sunken);
  animation: ui-pulse 1.4s ease-in-out infinite;
}

@keyframes ui-pulse {
  50% {
    opacity: 0.5;
  }
}
</style>
