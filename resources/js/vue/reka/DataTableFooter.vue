<template>
  <Primitive v-if="footerColumns.length" :ref="forwardRef" :as="as" :as-child="asChild">
    <slot :columns="footerColumns" />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import type { DataTableColumnValue } from '../../shared'
import { useDataTableContext } from '../context'

withDefaults(defineProps<PrimitiveProps>(), { as: 'tfoot' })
defineSlots<{ default(props: { columns: DataTableColumnValue[] }): unknown }>()
const { footerColumns } = useDataTableContext()
const { forwardRef } = useForwardExpose()
</script>
