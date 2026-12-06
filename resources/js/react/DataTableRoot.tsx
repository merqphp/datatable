import { usePage } from '@inertiajs/react'
import { paginationForUrl } from '../shared/pagination'
import { rowSelectionFeature, tableFeatures, useTable } from '@tanstack/react-table'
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

const features = tableFeatures({ rowSelectionFeature })

export function DataTableRoot<ResourceValue = unknown>({
  table: value,
  reloadOnly,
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

  const columnDefinitions = useMemo(
    () =>
      value.columns.map((column) => ({
        id: column.id,
        accessorFn: (row: DataTableRowValue<ResourceValue>) =>
          row.cells.find((cell) => cell.column === column.id),
      })),
    [value.columns],
  )

  const table = useTable<typeof features, DataTableRowValue<ResourceValue>>({
    features,
    ...page,
    enableRowSelection: (row) => !!value.selectable && row.original.selectable !== false,
    columns: columnDefinitions,
    data: value.rows,
    getRowId: (row) => String(row.key),
  })

  const selection = rowSelection(!!value.selectable, active, table, change)

  const definitions = useMemo(
    () => new Map(value.columns.map((column) => [column.id, column])),
    [value.columns],
  )

  const columns = table.getAllLeafColumns().map((column) => definitions.get(column.id)!)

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
        controls,
        selection,
        pagination,
        footerColumns: columns.some((column) => column.summary) ? columns : [],
        visit: filter.visit,
        setPerPage,
        getCells: (key) =>
          table
            .getRow(String(key))
            .getAllCells()
            .map((cell) => cell.getValue<DataTableCellValue>()),
      }}
    >
      <parts.Root>
        {typeof children === 'function' ? children({ columns, rows, selection }) : children}
      </parts.Root>
    </DataTableContext>
  )
}
