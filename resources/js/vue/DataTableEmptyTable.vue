<template>
  <slot v-if="controls.emptyState === 'table'" />
</template>

<script setup lang="ts">
import { useDataTableContext } from './context'

defineSlots<{ default(): unknown }>()
const { controls } = useDataTableContext()
</script>
