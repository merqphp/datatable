import type { ReactNode } from 'react'
import type { DataTableNumberedPaginationValue } from '../shared'
import { useDataTableContext } from './context'

export function DataTablePaginationStatus({
  children,
}: {
  children?: (pagination: DataTableNumberedPaginationValue) => ReactNode
}) {
  const { pagination } = useDataTableContext()
  if (pagination?.mode !== 'page') return null

  return children ? children(pagination) : `${pagination.currentPage} / ${pagination.lastPage}`
}
