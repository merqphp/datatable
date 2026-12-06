<template>
  <slot :columns="columns" :rows="rows" />
</template>

<script setup lang="ts" generic="ResourceValue = unknown">
import { tableFeatures, useTable } from '@tanstack/vue-table'
import { computed, shallowRef, onScopeDispose } from 'vue'
import type { DataTableCellValue, DataTableRowValue } from '../shared'
import { provideDataTableContext } from './context'
import { tableControls } from '../shared/filter'
import { useFilter } from './useFilter'
import type { DataTableRootProps, DataTableRootSlotProps } from './types'

defineOptions({ inheritAttrs: false })

const props = defineProps<DataTableRootProps<ResourceValue>>()

defineSlots<{
  default: (props: DataTableRootSlotProps<ResourceValue>) => unknown
}>()

const features = tableFeatures({})

const table = useTable<typeof features, DataTableRowValue<ResourceValue>>({
  features,
  columns: computed(() =>
    props.table.columns.map((column) => ({
      id: column.id,
      accessorFn: (row: DataTableRowValue<ResourceValue>) =>
        row.cells.find((cell) => cell.column === column.id),
    })),
  ),
  data: computed(() => props.table.rows),
  getRowId: (row) => String(row.key),
})

const definitions = computed(
  () => new Map(props.table.columns.map((column) => [column.id, column])),
)

const columns = computed(() =>
  table.getAllLeafColumns().map((column) => definitions.value.get(column.id)!),
)

const rows = computed(() => table.getRowModel().rows.map((row) => row.original))

const pagination = computed(() => props.table.pagination)
const filter = useFilter(() => ({
  only: props.reloadOnly,
  resetQuery: pagination.value ? [pagination.value.pageName] : [],
}))

const draft = shallowRef(filter.snapshot())
onScopeDispose(
  filter.subscribe(() => {
    draft.value = filter.snapshot()
  }),
)
const controls = computed(() => tableControls(props.table, draft.value, filter))

function setPerPage(value: number) {
  const current = pagination.value

  if (current && current.perPageOptions.includes(value)) {
    filter.update({ [current.perPageName]: String(value) })
  }
}

provideDataTableContext({
  controls,
  footerColumns: computed(() =>
    columns.value.some((column) => column.summary) ? columns.value : [],
  ),
  pagination,
  visit: filter.visit,
  setPerPage,
  getCells: (key) =>
    table
      .getRow(String(key))
      .getAllCells()
      .map((cell) => cell.getValue<DataTableCellValue>()),
})
</script>
