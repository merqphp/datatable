<template>
  <DataTableHeading v-bind="props" class="border-b-2 border-gray-300 px-4 py-3 font-semibold">
    <slot :column="props.column">
      <DataTableSorting
        :column="props.column"
        class="cursor-pointer rounded-sm hover:underline"
        v-slot="{ direction }"
      >
        {{ props.column.title }}
        <span aria-hidden="true">{{
          direction === 'asc' ? '↑' : direction === 'desc' ? '↓' : '↕'
        }}</span>
      </DataTableSorting>
    </slot>
  </DataTableHeading>
</template>

<script setup lang="ts">
import { DataTableHeading, DataTableSorting, type DataTableHeadingProps } from '@merq/datatable/vue'

/**
 * Column definition passed to the heading and sort button.
 */
const props = defineProps<DataTableHeadingProps>()

defineSlots<{
  default?: (props: Pick<DataTableHeadingProps, 'column'>) => unknown
}>()
</script>
