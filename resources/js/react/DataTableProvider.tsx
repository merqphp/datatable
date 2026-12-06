import { DataTableComponentsContext } from './components'
import type { DataTableProviderProps } from './types'

export function DataTableProvider({ components, children }: DataTableProviderProps) {
  return <DataTableComponentsContext value={components}>{children}</DataTableComponentsContext>
}
