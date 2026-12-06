import type { RowSelectionState, Updater } from '@tanstack/react-table'
import type {
  DataTableRowKey,
  DataTableRowValue,
  DataTableSelection,
  DataTableSelectionValue,
  DataTableValue,
} from './types'

export function emptySelection(scope: string): DataTableSelectionValue {
  return { mode: 'explicit', keys: [], scope }
}

export function initialSelection(
  table: DataTableValue,
  defaults?: readonly DataTableRowKey[] | DataTableSelectionValue,
): DataTableSelectionValue {
  const scope = table.selectionScope ?? ''
  if (defaults && 'mode' in defaults) {
    const snapshot =
      defaults.mode === 'all'
        ? { ...defaults, except: [...new Set(defaults.except)] }
        : { ...defaults, keys: [...new Set(defaults.keys)] }
    return currentSelection(table, snapshot)
  }

  return currentSelection(table, { mode: 'explicit', keys: [...new Set(defaults)], scope })
}

export function currentSelection(
  table: DataTableValue,
  value: DataTableSelectionValue,
): DataTableSelectionValue {
  const scope = table.selectionScope ?? ''
  if (value.scope !== scope || !table.selectable) {
    return value.scope === scope && value.mode === 'explicit' && !value.keys.length
      ? value
      : emptySelection(scope)
  }
  if (value.mode === 'explicit') {
    const disabled = new Set(
      table.rows.filter((row) => row.selectable === false).map((row) => row.key),
    )
    const keys = value.keys.filter((key) => !disabled.has(key))
    if (keys.length !== value.keys.length) return { ...value, keys }
  }
  return value
}

export function pageSelection(
  table: DataTableValue,
  value: DataTableSelectionValue,
  change: (next: DataTableSelectionValue) => void,
) {
  const all = value.mode === 'all'
  const keys = new Set(all ? value.except : value.keys)
  const eligible = table.selectable ? table.rows.filter((row) => row.selectable !== false) : []
  const rowSelection: RowSelectionState = Object.create(null)
  for (const row of eligible) {
    if (keys.has(row.key) !== all) rowSelection[String(row.key)] = true
  }
  return {
    state: { rowSelection },
    onRowSelectionChange(update: Updater<RowSelectionState>) {
      const next = typeof update === 'function' ? update(rowSelection) : update
      const updated = new Set(keys)
      for (const row of eligible) {
        if ((next[String(row.key)] === true) !== all) updated.add(row.key)
        else updated.delete(row.key)
      }
      change(all ? { ...value, except: [...updated] } : { ...value, keys: [...updated] })
    },
  }
}

interface PageRow<Resource> {
  original: DataTableRowValue<Resource>
  getCanSelect(): boolean
  getIsSelected(): boolean
  toggleSelected(): void
}

interface SelectionTable<Resource> {
  getRowModel(): { rows: PageRow<Resource>[] }
  getSelectedRowModel(): { rows: PageRow<Resource>[] }
  getIsAllPageRowsSelected(): boolean
  getIsSomePageRowsSelected(): boolean
  toggleAllPageRowsSelected(): void
}

export function rowSelection<Resource>(
  enabled: boolean,
  value: DataTableSelectionValue,
  table: SelectionTable<Resource>,
  change: (next: DataTableSelectionValue) => void,
): DataTableSelection<Resource> {
  const page = new Map(table.getRowModel().rows.map((row) => [row.original.key, row]))
  const selectableKeys = [...page.values()]
    .filter((row) => row.getCanSelect())
    .map((row) => row.original.key)
  const rows = table.getSelectedRowModel().rows.map((row) => row.original)
  return {
    enabled,
    value,
    rows,
    resources: rows.flatMap((row) => (row.resource == null ? [] : [row.resource])),
    availableCount: selectableKeys.length,
    pageSelected: table.getIsAllPageRowsSelected(),
    pagePartiallySelected: table.getIsSomePageRowsSelected(),
    hasSelection: value.mode === 'all' || value.keys.length > 0,
    allSelected: value.mode === 'all' && value.except.length === 0,
    isSelected: (key) => page.get(key)?.getIsSelected() ?? false,
    canSelect: (key) => page.get(key)?.getCanSelect() ?? false,
    toggle(key) {
      const row = page.get(key)
      if (row?.getCanSelect()) row.toggleSelected()
    },
    togglePage: () => table.toggleAllPageRowsSelected(),
    selectPage: () => {
      if (enabled) change({ mode: 'explicit', keys: selectableKeys, scope: value.scope })
    },
    selectAll: () => {
      if (enabled) change({ mode: 'all', except: [], scope: value.scope })
    },
    clear: () => change(emptySelection(value.scope)),
  }
}

export function selectionCheckbox(
  selection: DataTableSelection,
  key?: DataTableRowKey,
  scope: 'page' | 'all' = 'page',
) {
  if (key === undefined && scope === 'all') {
    return {
      checked: selection.allSelected,
      disabled: !selection.enabled,
      indeterminate: !selection.allSelected && selection.hasSelection,
      label: 'Select all matching records',
      toggle: selection.allSelected ? selection.clear : selection.selectAll,
    }
  }
  const page = key === undefined
  return {
    checked: page ? selection.pageSelected : selection.isSelected(key),
    disabled: page ? selection.availableCount === 0 : !selection.canSelect(key),
    indeterminate: page && !selection.pageSelected && selection.pagePartiallySelected,
    label: page ? 'Select all rows on this page' : `Select row ${key}`,
    toggle: () => (page ? selection.togglePage() : selection.toggle(key)),
  }
}
