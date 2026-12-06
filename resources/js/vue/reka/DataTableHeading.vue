<template>
  <Primitive
    :ref="forwardRef"
    :as="as"
    :as-child="asChild"
    scope="col"
    :aria-sort="ariaSort(column)"
  >
    <slot :column="column">{{ column.title }}</slot>
  </Primitive>
</template>

<script setup lang="ts">
import { ariaSort } from '../../shared/sorting'
import { Primitive, useForwardExpose } from 'reka-ui'
import type { DataTableHeadingProps } from './types'

withDefaults(defineProps<DataTableHeadingProps>(), {
  as: 'th',
})

defineSlots<{
  default?: (props: Pick<DataTableHeadingProps, 'column'>) => unknown
}>()

const { forwardRef } = useForwardExpose()
</script>
