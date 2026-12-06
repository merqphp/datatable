import type { TableControls } from '../shared/filter'
import { inject, provide, type InjectionKey, type ComputedRef } from 'vue'
import type { DataTableColumnValue, DataTableCellValue, DataTablePaginationValue } from '../shared'

interface DataTableContext {
  controls: ComputedRef<TableControls>
  footerColumns: ComputedRef<DataTableColumnValue[]>
  getCells: (key: string | number) => DataTableCellValue[]
  pagination: ComputedRef<DataTablePaginationValue | null>
  visit: (url: string) => void
  setPerPage: (value: number) => void
}

const dataTableContextKey: InjectionKey<DataTableContext> = Symbol('DataTable')

export function provideDataTableContext(context: DataTableContext): void {
  provide(dataTableContextKey, context)
}

export function useDataTableContext(): DataTableContext {
  const context = inject(dataTableContextKey)

  if (!context) {
    throw new Error('DataTable components must be used inside DataTableRoot.')
  }

  return context
}
