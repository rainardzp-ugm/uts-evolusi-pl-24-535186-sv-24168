<template>
  <header class="app-header">
    <div class="app-header__inner">
      <p class="app-header__brand">Sistem Manajemen Buku</p>
      <div class="app-header__user">
        <span v-if="email" class="app-header__email" :title="email">{{ email }}</span>
        <UiButton variant="ghost" size="sm" :loading="loggingOut" @click="emit('logout')">
          Keluar
        </UiButton>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { UiButton } from '../ui'

defineProps<{ email: string | null; loggingOut: boolean }>()
const emit = defineEmits<{ logout: [] }>()
</script>

<style scoped>
.app-header {
  border-bottom: 1px solid var(--color-border);
  background: var(--color-surface);
}
.app-header__inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-4);
  max-width: var(--layout-max);
  height: 3.5rem;
  margin: 0 auto;
  padding: 0 var(--space-6);
}
.app-header__brand {
  font-family: var(--font-display);
  font-size: var(--text-lg);
  font-weight: var(--weight-semibold);
  color: var(--color-accent);
  white-space: nowrap;
}
.app-header__user {
  display: flex;
  align-items: center;
  gap: var(--space-3);
  min-width: 0;
}
.app-header__email {
  overflow: hidden;
  color: var(--color-ink-muted);
  font-size: var(--text-sm);
  text-overflow: ellipsis;
  white-space: nowrap;
}

@media (max-width: 640px) {
  .app-header__inner {
    padding: 0 var(--space-4);
  }
  .app-header__email {
    display: none;
  }
}
</style>
