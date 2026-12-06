<template>
  <Primitive
    v-if="pagination?.mode === 'page' && pagination.lastPage > 1"
    :ref="forwardRef"
    v-bind="$attrs"
    :as="as"
    :as-child="asChild"
    type="number"
    :name="pagination.pageName"
    required
    min="1"
    :max="pagination.lastPage"
    step="1"
  >
    <slot />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import { useDataTableContext } from '../context'

defineOptions({ inheritAttrs: false })
withDefaults(defineProps<PrimitiveProps>(), { as: 'input' })
const { pagination } = useDataTableContext()
const { forwardRef } = useForwardExpose()
</script>
