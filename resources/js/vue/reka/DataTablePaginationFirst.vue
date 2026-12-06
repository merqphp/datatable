<template>
  <DataTablePaginationButton :ref="forwardRef" v-bind="props" destination="firstPageUrl">
    <template #default="state"><slot v-bind="state" /></template>
  </DataTablePaginationButton>
</template>

<script setup lang="ts">
import { useForwardExpose } from 'reka-ui'
import type { DataTablePaginationButtonSlotProps } from '../../shared'
import DataTablePaginationButton from './DataTablePaginationButton.vue'
import type { DataTablePaginationButtonProps } from './types'

const props = defineProps<DataTablePaginationButtonProps>()

defineSlots<{
  default?: (props: DataTablePaginationButtonSlotProps) => unknown
}>()

const { forwardRef } = useForwardExpose()
</script>
