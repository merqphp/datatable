<template>
  <DataTableRoot
    :table="table"
    :default-selection="defaultSelection"
    :reload-only="reloadOnly"
    v-slot="{ columns, rows }"
  >
    <DataTableToolbar />
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-sm" v-bind="$attrs">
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
</script>
