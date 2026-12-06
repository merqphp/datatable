<template>
  <slot v-if="controls.emptyState === 'results'" />
</template>

<script setup lang="ts">
import { useDataTableContext } from './context'

defineSlots<{ default(): unknown }>()
const { controls } = useDataTableContext()
</script>
