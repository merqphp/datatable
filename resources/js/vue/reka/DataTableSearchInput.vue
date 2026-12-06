<template>
  <Primitive
    v-if="controls.search"
    :ref="forwardRef"
    type="search"
    v-bind="$attrs"
    :as="as"
    :as-child="asChild"
    :value="controls.search.modelValue"
    @input="updateSearchFromInput($event, controls.search)"
  >
    <slot />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import { updateSearchFromInput } from '../../shared/filter'
import { useDataTableContext } from '../context'

defineOptions({ inheritAttrs: false })
withDefaults(defineProps<PrimitiveProps>(), { as: 'input' })
const { controls } = useDataTableContext()
const { forwardRef } = useForwardExpose()
</script>
