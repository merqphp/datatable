<template>
  <Cell v-bind="props" class="wrap-anywhere px-4 py-3">
    <template v-if="$slots.default" #default="slotProps">
      <slot v-bind="slotProps" />
    </template>
  </Cell>
</template>

<script setup lang="ts">
import { DataTableCell as Cell, type DataTableCellProps } from '@merq/datatable/vue/reka'

const props = defineProps<DataTableCellProps>()

defineSlots<{
  default?: (props: Pick<DataTableCellProps, 'cell'>) => unknown
}>()
</script>
