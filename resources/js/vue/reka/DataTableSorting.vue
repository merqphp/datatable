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
/**
 * Column and element used for the sort control.
 */
const props = withDefaults(defineProps<DataTableHeadingProps>(), { as: 'button' })
defineSlots<{ default?: (props: DataTableSortingSlotProps) => unknown }>()
/**
 * Ref forwarded to the rendered button.
 */
const { forwardRef } = useForwardExpose()
/**
 * Sort navigation for the nearest table.
 */
const { controls } = useDataTableContext()

/**
 * Change the column order unless the consumer cancels the click.
 */
function toggle(event: MouseEvent) {
  if (!event.defaultPrevented) controls.value.toggleSort(props.column)
}
</script>
