<template>
  <Primitive
    v-if="column.reorder"
    :ref="forwardRef"
    :as="as"
    :as-child="asChild"
    v-bind="{ ...column.reorder.attrs, ...$attrs }"
    @pointerdown="column.reorder.start"
    @keydown="column.reorder.keydown"
    ><slot
  /></Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import type { DataTableColumn } from '../../shared'

defineOptions({ inheritAttrs: false })
withDefaults(defineProps<PrimitiveProps & { column: DataTableColumn }>(), { as: 'span' })
const { forwardRef } = useForwardExpose()
</script>
