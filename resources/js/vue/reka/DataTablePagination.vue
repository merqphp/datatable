<template>
  <Primitive v-if="pagination" :ref="forwardRef" :as="as" :as-child="asChild">
    <slot :pagination="pagination" />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose } from 'reka-ui'
import type { DataTablePaginationSlotProps } from '../../shared'
import { useDataTableContext } from '../context'
import type { DataTablePaginationProps } from './types'

withDefaults(defineProps<DataTablePaginationProps>(), { as: 'nav' })

defineSlots<{
  default: (props: DataTablePaginationSlotProps) => unknown
}>()

const { pagination } = useDataTableContext()

const { forwardRef } = useForwardExpose()
</script>
