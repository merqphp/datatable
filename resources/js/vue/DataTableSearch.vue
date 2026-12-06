<template>
  <slot v-if="controls.search" v-bind="controls.search" />
</template>

<script setup lang="ts">
import type { DataTableSearchControl } from '../shared'
import { useDataTableContext } from './context'

defineSlots<{ default(props: DataTableSearchControl): unknown }>()
const { controls } = useDataTableContext()
</script>
