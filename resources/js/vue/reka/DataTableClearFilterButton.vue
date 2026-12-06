<template>
  <Primitive
    v-if="button.applied"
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
import type { DataTableFilterControl } from '../../shared'
import { computed } from 'vue'
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import { useDataTableContext } from '../context'

defineOptions({ inheritAttrs: false })
const props = withDefaults(
  defineProps<PrimitiveProps & { filter?: DataTableFilterControl; includeSearch?: boolean }>(),
  {
    as: 'button',
  },
)
const { controls } = useDataTableContext()
const button = computed(() => controls.value.clearFilterButton(props))
const { forwardRef } = useForwardExpose()

function clear(event: MouseEvent) {
  if (!event.defaultPrevented) button.value.reset()
}
</script>
