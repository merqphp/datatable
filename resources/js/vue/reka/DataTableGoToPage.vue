<template>
  <Primitive
    v-if="pagination?.mode === 'page' && pagination.lastPage > 1"
    :ref="forwardRef"
    :as="as"
    :as-child="asChild"
    @submit="submitPageNumber($event, pagination, visit)"
  >
    <slot />
  </Primitive>
</template>

<script setup lang="ts">
import { Primitive, useForwardExpose, type PrimitiveProps } from 'reka-ui'
import { submitPageNumber } from '../../shared/pagination'
import { useDataTableContext } from '../context'

withDefaults(defineProps<PrimitiveProps>(), { as: 'form' })
const { pagination, visit } = useDataTableContext()
const { forwardRef } = useForwardExpose()
</script>
