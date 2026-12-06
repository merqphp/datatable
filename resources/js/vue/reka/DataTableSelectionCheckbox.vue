<template>
  <Primitive
    v-if="selection.enabled"
    :ref="forwardRef"
    :as="as"
    :as-child="asChild"
    :aria-label="checkbox.label"
    v-bind="$attrs"
    type="checkbox"
    :checked="checkbox.checked"
    :disabled="checkbox.disabled || disabled"
    :indeterminate="checkbox.indeterminate"
    @change="toggle"
    ><slot
  /></Primitive>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import type { DataTableRowValue } from '../../shared'
import { selectionCheckbox } from '../../shared/selection'
import { useDataTableSelection } from '../context'

defineOptions({ inheritAttrs: false })
const props = withDefaults(
  defineProps<
    PrimitiveProps & { row?: DataTableRowValue; scope?: 'page' | 'all'; disabled?: boolean }
  >(),
  { as: 'input' },
)
const { forwardRef } = useForwardExpose()
const selection = useDataTableSelection()
const checkbox = computed(() => selectionCheckbox(selection.value, props.row?.key, props.scope))

function toggle(event: Event) {
  if (!event.defaultPrevented) checkbox.value.toggle()
}
</script>
