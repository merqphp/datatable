<template>
  <Primitive :ref="forwardRef" :as="as" :as-child="asChild" :data-highlight="row.highlight">
    <slot :row="row" :cells="cells" />
  </Primitive>
</template>

<script setup lang="ts" generic="ResourceValue = unknown">
import { Primitive, useForwardExpose } from 'reka-ui'
import { computed } from 'vue'
import { useDataTableContext } from '../context'
import type { DataTableRowProps, DataTableRowSlotProps } from './types'

const props = withDefaults(defineProps<DataTableRowProps<ResourceValue>>(), {
  as: 'tr',
})

defineSlots<{
  default: (props: DataTableRowSlotProps<ResourceValue>) => unknown
}>()

const { forwardRef } = useForwardExpose()

const table = useDataTableContext()

const cells = computed(() => table.getCells(props.row.key))
</script>
