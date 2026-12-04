<template>
  <Heading v-bind="props" class="border-b-2 border-gray-300 px-4 py-3 font-semibold">
    <template v-if="$slots.default" #default="slotProps">
      <slot v-bind="slotProps" />
    </template>
  </Heading>
</template>

<script setup lang="ts">
import { DataTableHeading as Heading, type DataTableHeadingProps } from '@merq/datatable/vue/reka'

const props = defineProps<DataTableHeadingProps>()

defineSlots<{
  default?: (props: Pick<DataTableHeadingProps, 'column'>) => unknown
}>()
</script>
