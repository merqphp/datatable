<template>
  <Primitive
    v-if="controls.selection.applied"
    :ref="forwardRef"
    type="button"
    v-bind="$attrs"
    :as="as"
    :as-child="asChild"
    @click="clear"
  >
    <slot />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import { useDataTableContext } from '../context'

defineOptions({ inheritAttrs: false })
withDefaults(defineProps<PrimitiveProps>(), { as: 'button' })
const { controls } = useDataTableContext()
const { forwardRef } = useForwardExpose()

function clear(event: MouseEvent) {
  if (!event.defaultPrevented) controls.value.selection.reset()
}
</script>
