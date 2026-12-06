<template>
  <slot :columns="columns" :rows="rows" :selection="selection" />
</template>

<script setup lang="ts" generic="ResourceValue = unknown">
import { usePage } from '@inertiajs/vue3'
import { paginationForUrl } from '../shared/pagination'
import { rowSelectionFeature, tableFeatures, useTable } from '@tanstack/vue-table'
import { computed, shallowRef, onScopeDispose, watch } from 'vue'
import type { DataTableCellValue, DataTableSelectionValue, DataTableRowValue } from '../shared'
import { provideDataTableContext } from './context'
import {
  currentSelection,
  initialSelection,
  pageSelection,
  rowSelection,
} from '../shared/selection'
import { tableControls } from '../shared/filter'
import { useFilter } from './useFilter'
import type { DataTableRootProps, DataTableRootSlotProps } from './types'

defineOptions({ inheritAttrs: false })

const props = defineProps<DataTableRootProps<ResourceValue>>()

defineSlots<{
  default: (props: DataTableRootSlotProps<ResourceValue>) => unknown
}>()

const emit = defineEmits<{ 'update:selection': [value: DataTableSelectionValue] }>()
const localSelection = shallowRef(initialSelection(props.table, props.defaultSelection))
const input = computed(() => props.selection ?? localSelection.value)
const active = computed(() => currentSelection(props.table, input.value))
function change(next: DataTableSelectionValue) {
  if (props.selection === undefined) localSelection.value = next
  emit('update:selection', next)
}
watch(
  active,
  (value) => {
    if (value !== input.value) change(value)
  },
  { immediate: true },
)
const page = computed(() => pageSelection(props.table, active.value, change))

const features = tableFeatures({ rowSelectionFeature })

const table = useTable<typeof features, DataTableRowValue<ResourceValue>>({
  features,
  state: computed(() => page.value.state),
  onRowSelectionChange: (update) => page.value.onRowSelectionChange(update),
  enableRowSelection: (row) => !!props.table.selectable && row.original.selectable !== false,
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

const selection = computed(() =>
  rowSelection(!!props.table.selectable, active.value, table, change),
)

const definitions = computed(
  () => new Map(props.table.columns.map((column) => [column.id, column])),
)

const columns = computed(() =>
  table.getAllLeafColumns().map((column) => definitions.value.get(column.id)!),
)

const rows = computed(() => table.getRowModel().rows.map((row) => row.original))

const inertiaPage = usePage()
const pagination = computed(() => paginationForUrl(props.table.pagination, inertiaPage.url))
const filter = useFilter(() => ({
  pagination: pagination.value,
  only: props.reloadOnly,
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
  selection,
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
