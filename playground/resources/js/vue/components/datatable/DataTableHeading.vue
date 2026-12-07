<template>
  <DataTableHeading
    v-bind="props"
    :style="
      props.column.width
        ? { width: props.column.width + 'px', minWidth: props.column.width + 'px' }
        : undefined
    "
    class="relative data-[column-drop=before]:shadow-[inset_3px_0_0_var(--color-blue-600)] data-[column-drop=after]:shadow-[inset_-3px_0_0_var(--color-blue-600)] wrap-anywhere border-b-2 border-gray-300 px-4 py-3 font-semibold"
  >
    <DataTableColumnReorderHandle
      :column="props.column"
      class="mr-1 inline-flex size-5 cursor-grab touch-none select-none items-center justify-center rounded text-gray-500 hover:bg-gray-100 focus-visible:outline-2 data-[dragging]:cursor-grabbing"
      ><span aria-hidden="true">⠿</span></DataTableColumnReorderHandle
    >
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
    <DataTableColumnResizeHandle
      :column="props.column"
      class="absolute inset-y-0 right-0 flex w-3 cursor-col-resize touch-none select-none items-center justify-center after:h-5 after:w-px after:bg-gray-300 hover:after:bg-gray-700 focus-visible:outline-2 data-[resizing]:after:bg-gray-900"
    />
  </DataTableHeading>
</template>

<script setup lang="ts">
import {
  DataTableHeading,
  DataTableSorting,
  DataTableColumnResizeHandle,
  DataTableColumnReorderHandle,
  type DataTableHeadingProps,
} from '@merq/datatable/vue'

const props = defineProps<DataTableHeadingProps>()

defineSlots<{
  default?: (props: Pick<DataTableHeadingProps, 'column'>) => unknown
}>()
</script>
