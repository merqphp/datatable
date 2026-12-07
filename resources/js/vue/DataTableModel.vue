<template>
  <slot
    :columns="columns"
    :rows="rows"
    :selection="selection"
    :hasRowActions="commandControls.hasRowActions"
  />
</template>

<script setup lang="ts" generic="ResourceValue = unknown">
import { router, usePage } from '@inertiajs/vue3'
import { browserLayout, parseBrowserLayout } from '../shared/browserLayout'
import { columnReorderHandle } from '../shared/columnReorder'
import { columnSizeLimits, columnSizes, resizableColumn } from '../shared/columnResize'
import { paginationForUrl } from '../shared/pagination'
import { createCommands, layoutState } from '../shared/commands'
import {
  columnOrderingFeature,
  columnSizingFeature,
  columnResizingFeature,
  columnVisibilityFeature,
  rowSelectionFeature,
  tableFeatures,
  useTable,
} from '@tanstack/vue-table'
import { computed, shallowRef, onMounted, onScopeDispose, watch } from 'vue'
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

const features = tableFeatures({
  rowSelectionFeature,
  columnOrderingFeature,
  columnVisibilityFeature,
  columnSizingFeature,
  columnResizingFeature,
})

const scope = computed(() =>
  props.table.layout?.mode === 'client' ? props.table.layout.scope : undefined,
)
const local = shallowRef<{ scope?: string; entries: ReturnType<typeof parseBrowserLayout> }>()
onMounted(() => {
  watch(
    scope,
    (key, _, onCleanup) => {
      const storage = browserLayout(key)
      const refresh = () => {
        local.value = { scope: key, entries: parseBrowserLayout(storage.snapshot()) }
      }
      onCleanup(storage.subscribe(refresh))
      refresh()
    },
    { immediate: true },
  )
})
const saved = computed(() =>
  props.table.layout?.mode === 'server'
    ? props.table.layout.entries
    : local.value && local.value.scope === scope.value
      ? local.value.entries
      : [],
)
const layout = computed(() => layoutState(saved.value))
const sizes = computed(() => columnSizes(props.table.columns, saved.value, props.availableWidth))
const table = useTable<typeof features, DataTableRowValue<ResourceValue>>({
  features,
  columnResizeMode: 'onEnd',
  onColumnOrderChange: (update): void => commandControls.value.layout?.reorder(update),
  onColumnSizingChange: (update): void => commandControls.value.layout?.resize(update),
  state: computed(() => ({ ...page.value.state, ...layout.value })),
  onRowSelectionChange: (update) => page.value.onRowSelectionChange(update),
  enableRowSelection: (row) => !!props.table.selectable && row.original.selectable !== false,
  columns: computed(() =>
    props.table.columns.map((column) => ({
      id: column.id,
      ...columnSizeLimits(column),
      size: sizes.value.get(column.id),
      accessorFn: (row: DataTableRowValue<ResourceValue>) =>
        row.cells.find((cell) => cell.column === column.id),
    })),
  ),
  data: computed(() => props.table.rows),
  getRowId: (row) => String(row.key),
})

const selection = computed(() => rowSelection(props.table, active.value, table, change))

const commands = createCommands(router)
const commandState = shallowRef(commands.snapshot())
onScopeDispose(
  commands.subscribe(() => {
    commandState.value = commands.snapshot()
  }),
)
const commandControls = computed(() =>
  commands.controls(
    commandState.value,
    props.table,
    selection.value,
    saved.value,
    props.reloadOnly,
    props.submitTo,
  ),
)

const definitions = computed(
  () => new Map(props.table.columns.map((column) => [column.id, column])),
)

const columns = computed(() => {
  const headers = table.getLeafHeaders()
  const order = headers.map((header) => header.column.id)
  return headers.map((header) => {
    const column = definitions.value.get(header.column.id)!
    const editor = commandControls.value.layout
    if (!editor) return column.sizing ? { ...column, width: header.getSize() } : column
    return {
      ...resizableColumn(column, header, table.atoms.columnResizing.get(), editor.busy),
      reorder: columnReorderHandle(column, order, table.setColumnOrder, editor.busy),
    }
  })
})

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
  commands: commandControls,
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
      .getVisibleCells()
      .map((cell) => cell.getValue<DataTableCellValue>()),
})
</script>
