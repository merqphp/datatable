<template>
  <slot v-if="pagination?.mode === 'page'" v-bind="pagination">
    {{ pagination.currentPage }} / {{ pagination.lastPage }}
  </slot>
</template>

<script setup lang="ts">
import type { DataTableNumberedPaginationValue } from '../shared'
import { useDataTableContext } from './context'

defineSlots<{ default?: (pagination: DataTableNumberedPaginationValue) => unknown }>()
const { pagination } = useDataTableContext()
</script>
