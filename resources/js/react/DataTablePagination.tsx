import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTablePaginationProps } from './types'

/**
 * Render a pagination layout when the table provides pagination.
 */
export function DataTablePagination({ children, render, ...props }: DataTablePaginationProps) {
  const { pagination } = useDataTableContext()

  if (!pagination) return null

  return (
    <parts.Pagination {...props} render={render}>
      {typeof children === 'function' ? children({ pagination }) : children}
    </parts.Pagination>
  )
}
