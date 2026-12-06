import type { TableControls } from '../shared/filter'
import { createContext, useContext } from 'react'
import type { DataTableColumnValue, DataTableCellValue, DataTablePaginationValue } from '../shared'

interface DataTableContextValue {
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
