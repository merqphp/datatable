<template>
  <DataTableRoot
    :table="table"
    :available-width="availableDataWidth(width, table)"
    :default-selection="defaultSelection"
    :reload-only="reloadOnly"
    v-slot="{ columns, rows, selection, hasRowActions }"
  >
    <DataTableToolbar />
    <div ref="viewport" class="overflow-x-auto">
      <table
        class="w-full border-collapse text-left text-sm"
        v-bind="$attrs"
        :style="tableStyle(columns, selection.enabled, hasRowActions)"
      >
        <DataTableHeader :columns="columns" />
        <tbody>
          <DataTableRow v-for="row in rows" :key="row.key" :row="row" />
        </tbody>
        <DataTableFooter />
      </table>
    </div>
    <DataTableEmptyState />
    <DataTablePagination />
  </DataTableRoot>
</template>

<script setup lang="ts" generic="ResourceValue">
import { ref, useTemplateRef, watchPostEffect } from 'vue'
import { availableDataWidth, observeWidth, tableStyle } from '../../../tableWidth'
import {
  DataTableRoot,
  type DataTableRootProps,
  type DataTableValue,
} from '@merq/datatable/vue/reka'
import DataTableToolbar from './DataTableToolbar.vue'
import DataTableHeader from './DataTableHeader.vue'
import DataTableRow from './DataTableRow.vue'
import DataTableFooter from './DataTableFooter.vue'
import DataTableEmptyState from './DataTableEmptyState.vue'
import DataTablePagination from './DataTablePagination.vue'

defineProps<{
  table: DataTableValue<ResourceValue>
  reloadOnly?: string[]
  defaultSelection?: DataTableRootProps['defaultSelection']
}>()
defineOptions({ inheritAttrs: false })

const viewport = useTemplateRef<HTMLDivElement>('viewport')
const width = ref(0)
watchPostEffect((onCleanup) => {
  if (viewport.value)
    onCleanup(
      observeWidth(viewport.value, (size) => {
        width.value = size
      }),
    )
})
</script>
