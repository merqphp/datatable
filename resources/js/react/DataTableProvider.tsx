import { DataTableComponentsContext } from './components'
import type { ReactNode } from 'react'
import type { DataTableOptions, DataTableProviderProps } from './types'

export function DataTableProvider({ components, children }: DataTableProviderProps) {
  return <DataTableComponentsContext value={components}>{children}</DataTableComponentsContext>
}

export function createDataTable({ components }: DataTableOptions) {
  return function ConfiguredDataTableProvider({ children }: { children: ReactNode }) {
    return <DataTableProvider components={components}>{children}</DataTableProvider>
  }
}
