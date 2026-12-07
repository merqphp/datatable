import type { TableCommands } from '../shared/commands'
import type { DataTableSelection } from '../shared'
import type { TableControls } from '../shared/filter'
import { createContext, useContext } from 'react'
import type { DataTableColumnValue, DataTableCellValue, DataTablePaginationValue } from '../shared'

interface DataTableContextValue {
  commands: TableCommands
  selection: DataTableSelection
  controls: TableControls
  footerColumns: DataTableColumnValue[]
  getCells: (key: string | number) => DataTableCellValue[]
  pagination: DataTablePaginationValue | null
  visit: (url: string) => void
  setPerPage: (value: number) => void
}

export const DataTableContext = createContext<DataTableContextValue | null>(null)

export function useDataTableContext(): DataTableContextValue {
  const context = useContext(DataTableContext)

  if (!context) {
    throw new Error('DataTable components must be used inside DataTableRoot.')
  }

  return context
}

export function useDataTableSelection<Resource = unknown>() {
  return useDataTableContext().selection as DataTableSelection<Resource>
}

export function useDataTableCommands() {
  return useDataTableContext().commands
}
