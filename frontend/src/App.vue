<template>
  <RouterView />
  <UiToastHost />
</template>

<script setup lang="ts">
import { RouterView } from 'vue-router'
import { UiToastHost } from './components/ui'
</script>
