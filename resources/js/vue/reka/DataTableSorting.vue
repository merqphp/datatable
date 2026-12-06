<template>
  <Primitive
    v-if="column.sorting"
    :ref="forwardRef"
    v-bind="$attrs"
    :as="as"
    :as-child="asChild"
    type="button"
    @click="toggle"
  >
    <slot :direction="column.sorting.direction">{{ column.title }}</slot>
  </Primitive>
  <template v-else>{{ column.title }}</template>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose } from 'reka-ui'
import type { DataTableSortingSlotProps } from '../../shared'
import { useDataTableContext } from '../context'
import type { DataTableHeadingProps } from './types'

defineOptions({ inheritAttrs: false })
const props = withDefaults(defineProps<DataTableHeadingProps>(), { as: 'button' })
defineSlots<{ default?: (props: DataTableSortingSlotProps) => unknown }>()
const { forwardRef } = useForwardExpose()
const { controls } = useDataTableContext()

function toggle(event: MouseEvent) {
  if (!event.defaultPrevented) controls.value.toggleSort(props.column)
}
</script>
