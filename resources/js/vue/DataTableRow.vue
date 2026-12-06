<template>
  <RenderRow />
</template>

<script setup lang="ts" generic="ResourceValue = unknown">
import { usePart } from '@ui-sdk/vue/primitive'
import { useAttrs, type VNode } from 'vue'
import { tableElements, tablePrimitive } from '../shared/primitive'
import { useDataTableContext } from './context'
import type { DataTableRenderScope, DataTableRowProps, DataTableRowSlotProps } from './types'

defineOptions({ inheritAttrs: false })
const props = defineProps<DataTableRowProps<ResourceValue>>()
const slots = defineSlots<{
  default?: (content: DataTableRowSlotProps<ResourceValue>) => VNode[]
  render?: (scope: DataTableRenderScope) => VNode[]
}>()
const table = useDataTableContext()
const attrs = useAttrs()
const RenderRow = usePart(
  tablePrimitive,
  'row',
  undefined,
  () => ({ 'data-highlight': props.row.highlight, ...attrs }),
  {
    tag: tableElements.row,
    children: () => slots.default?.({ row: props.row, cells: table.getCells(props.row.key) }),
  },
)
</script>
