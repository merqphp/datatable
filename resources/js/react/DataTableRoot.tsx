import { router, usePage } from '@inertiajs/react'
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
} from '@tanstack/react-table'
import { useCallback, useEffect, useMemo, useState, useSyncExternalStore } from 'react'
import type { DataTableCellValue, DataTableSelectionValue, DataTableRowValue } from '../shared'
import {
  currentSelection,
  initialSelection,
  pageSelection,
  rowSelection,
} from '../shared/selection'
import { tableControls } from '../shared/filter'
import { parts } from './parts'
import { DataTableContext } from './context'
import { useFilter } from './useFilter'
import type { DataTableRootProps } from './types'

const features = tableFeatures({
  rowSelectionFeature,
  columnOrderingFeature,
  columnVisibilityFeature,
  columnSizingFeature,
  columnResizingFeature,
})

export function DataTableRoot<ResourceValue = unknown>({
  table: value,
  availableWidth,
  reloadOnly,
  submitTo,
  selection: controlledSelection,
  defaultSelection,
  onSelectionChange,
  children,
}: DataTableRootProps<ResourceValue>) {
  const [localSelection, setLocalSelection] = useState(() =>
    initialSelection(value, defaultSelection),
  )
  const input = controlledSelection ?? localSelection
  const active = useMemo(() => currentSelection(value, input), [value, input])
  const controlled = controlledSelection !== undefined
  const change = useCallback(
    (next: DataTableSelectionValue) => {
      if (!controlled) setLocalSelection(next)
      onSelectionChange?.(next)
    },
    [controlled, onSelectionChange],
  )
  const page = useMemo(() => pageSelection(value, active, change), [value, active, change])
  useEffect(() => {
    if (active !== input) change(active)
  }, [input, active, change])

  const scope = value.layout?.mode === 'client' ? value.layout.scope : undefined
  const storage = useMemo(() => browserLayout(scope), [scope])
  const raw = useSyncExternalStore(storage.subscribe, storage.snapshot, () => null)
  const saved = useMemo(
    () => (value.layout?.mode === 'server' ? value.layout.entries : parseBrowserLayout(raw)),
    [value.layout, raw],
  )
  const layout = useMemo(() => layoutState(saved), [saved])
  const sizes = useMemo(
    () => columnSizes(value.columns, saved, availableWidth),
    [value.columns, saved, availableWidth],
  )
  const columnDefinitions = useMemo(
    () =>
      value.columns.map((column) => ({
        id: column.id,
        ...columnSizeLimits(column),
        size: sizes.get(column.id),
        accessorFn: (row: DataTableRowValue<ResourceValue>) =>
          row.cells.find((cell) => cell.column === column.id),
      })),
    [value.columns, sizes],
  )

  const table = useTable<typeof features, DataTableRowValue<ResourceValue>>({
    features,
    columnResizeMode: 'onEnd',
    onColumnOrderChange: (update): void => commandControls.layout?.reorder(update),
    onColumnSizingChange: (update): void => commandControls.layout?.resize(update),
    ...page,
    state: { ...page.state, ...layout },
    enableRowSelection: (row) => !!value.selectable && row.original.selectable !== false,
    columns: columnDefinitions,
    data: value.rows,
    getRowId: (row) => String(row.key),
  })

  const selection = rowSelection(value, active, table, change)

  const commands = useMemo(() => createCommands(router), [])
  const commandState = useSyncExternalStore(
    commands.subscribe,
    commands.snapshot,
    commands.snapshot,
  )
  const commandControls = commands.controls(
    commandState,
    value,
    selection,
    saved,
    reloadOnly,
    submitTo,
  )
  const definitions = useMemo(
    () => new Map(value.columns.map((column) => [column.id, column])),
    [value.columns],
  )

  const headers = table.getLeafHeaders()
  const order = headers.map((header) => header.column.id)
  const columns = headers.map((header) => {
    const column = definitions.get(header.column.id)!
    const editor = commandControls.layout
    if (!editor) return column.sizing ? { ...column, width: header.getSize() } : column
    return {
      ...resizableColumn(column, header, table.state.columnResizing, editor.busy),
      reorder: columnReorderHandle(column, order, table.setColumnOrder, editor.busy),
    }
  })

  const rows = table.getRowModel().rows.map((row) => row.original)

  const { url } = usePage()
  const pagination = useMemo(() => paginationForUrl(value.pagination, url), [value.pagination, url])
  const filter = useFilter({
    pagination,
    only: reloadOnly,
  })

  const draft = useSyncExternalStore(filter.subscribe, filter.snapshot, filter.snapshot)
  const controls = tableControls(value, draft, filter)

  function setPerPage(value: number) {
    if (pagination && pagination.perPageOptions.includes(value)) {
      filter.update({ [pagination.perPageName]: String(value) })
    }
  }

  return (
    <DataTableContext
      value={{
        commands: commandControls,
        controls,
        selection,
        pagination,
        footerColumns: columns.some((column) => column.summary) ? columns : [],
        visit: filter.visit,
        setPerPage,
        getCells: (key) =>
          table
            .getRow(String(key))
            .getVisibleCells()
            .map((cell) => cell.getValue<DataTableCellValue>()),
      }}
    >
      <parts.Root>
        {typeof children === 'function'
          ? children({ columns, rows, selection, hasRowActions: commandControls.hasRowActions })
          : children}
      </parts.Root>
    </DataTableContext>
  )
}
