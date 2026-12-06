<template>
  <slot v-if="controls.selection.filters.length" v-bind="controls.selection" />
</template>

<script setup lang="ts">
import type { DataTableFiltersControl } from '../shared'
import { useDataTableContext } from './context'

defineSlots<{ default(props: DataTableFiltersControl): unknown }>()
const { controls } = useDataTableContext()
</script>
