import type { ReactNode } from 'react'
import { useDataTableContext } from './context'

export function DataTableEmptyTable({ children }: { children: ReactNode }) {
  const { controls } = useDataTableContext()
  return controls.emptyState === 'table' ? children : null
}

export function DataTableEmptyResults({ children }: { children: ReactNode }) {
  const { controls } = useDataTableContext()
  return controls.emptyState === 'results' ? children : null
}
