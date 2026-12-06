<template>
  <Primitive
    v-if="state"
    :ref="forwardRef"
    v-bind="$attrs"
    :as="as"
    :as-child="asChild"
    type="button"
    :disabled="state.disabled"
    :aria-disabled="state.disabled"
    :data-disabled="state.disabled ? '' : undefined"
    @click="navigate"
  >
    <slot v-bind="state" />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose } from 'reka-ui'
import { computed } from 'vue'
import { paginationButtonState, type PageDestination } from '../../shared/pagination'
import type { DataTablePaginationButtonSlotProps } from '../../shared'
import { useDataTableContext } from '../context'
import type { DataTablePaginationButtonProps } from './types'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<
    DataTablePaginationButtonProps & {
      destination: PageDestination
    }
  >(),
  { as: 'button' },
)

defineSlots<{
  default?: (props: DataTablePaginationButtonSlotProps) => unknown
}>()

const { pagination, visit } = useDataTableContext()
const state = computed(
  () =>
    pagination.value && paginationButtonState(pagination.value, props.destination, props.disabled),
)

const { forwardRef } = useForwardExpose()

function navigate(event: MouseEvent) {
  if (event.defaultPrevented) return

  event.preventDefault()

  if (state.value?.href && !state.value.disabled) visit(state.value.href)
}
</script>
