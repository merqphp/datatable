<template>
  <Primitive
    v-if="column.resize"
    :ref="forwardRef"
    :as="as"
    :as-child="asChild"
    v-bind="{ ...column.resize.attrs, ...$attrs }"
    @mousedown="column.resize.start"
    @touchstart="column.resize.start"
    @keydown="column.resize.keydown"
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
