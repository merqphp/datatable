<template>
  <Primitive :ref="forwardRef" :as="as" :as-child="asChild">
    <slot :column="column">
      <DataTableCellContent v-if="column.summary" :cell="column.summary" />
    </slot>
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import type { DataTableColumnValue } from '../../shared'
import DataTableCellContent from '../DataTableCellContent.vue'

withDefaults(defineProps<PrimitiveProps & { column: DataTableColumnValue }>(), { as: 'td' })
defineSlots<{ default?(props: { column: DataTableColumnValue }): unknown }>()
const { forwardRef } = useForwardExpose()
</script>
