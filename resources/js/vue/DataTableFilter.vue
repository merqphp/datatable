<template>
  <slot v-bind="filter">
    <component :is="resolveComponent(components, filter.component, 'filter')" v-bind="filter" />
  </slot>
</template>

<script setup lang="ts">
import type { DataTableFilterControl } from '../shared'
import { resolveComponent } from '../shared/components'
import { useDataTableComponents } from './components'

defineProps<{ filter: DataTableFilterControl }>()
defineSlots<{ default?(props: DataTableFilterControl): unknown }>()
const components = useDataTableComponents()
</script>
