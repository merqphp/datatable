<template>
  <RenderCheckbox v-if="selection.enabled" />
</template>

<script setup lang="ts">
import { usePart } from '@ui-sdk/vue/primitive'
import { computed, mergeProps, useAttrs } from 'vue'
import type { DataTableRowValue } from '../shared'
import { tableElements, tablePrimitive } from '../shared/primitive'
import { selectionCheckbox } from '../shared/selection'
import { useDataTableSelection } from './context'
import type { DataTableRenderScope } from './types'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ row?: DataTableRowValue; scope?: 'page' | 'all'; disabled?: boolean }>()
defineSlots<{ render?: (scope: DataTableRenderScope) => unknown }>()
const attrs = useAttrs()
const selection = useDataTableSelection()
const checkbox = computed(() => selectionCheckbox(selection.value, props.row?.key, props.scope))
const RenderCheckbox = usePart(
  tablePrimitive,
  'selection-checkbox',
  undefined,
  () =>
    mergeProps({ 'aria-label': checkbox.value.label }, attrs, {
      type: 'checkbox',
      checked: checkbox.value.checked,
      disabled: checkbox.value.disabled || props.disabled,
      indeterminate: checkbox.value.indeterminate,
      onChange: (event: Event) => {
        if (!event.defaultPrevented) checkbox.value.toggle()
      },
    }),
  tableElements['selection-checkbox'],
)
</script>
