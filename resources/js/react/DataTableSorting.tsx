import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTableSortingProps } from './types'

/**
 * Render the heading title as a sort button when the column supports sorting.
 */
export function DataTableSorting({ column, children, ...props }: DataTableSortingProps) {
  /**
   * Sort navigation for the nearest table.
   */
  const { controls } = useDataTableContext()
  if (!column.sorting) return column.title

  return (
    <parts.Sorting {...props} toggle={() => controls.toggleSort(column)}>
      {typeof children === 'function'
        ? children({ direction: column.sorting.direction })
        : (children ?? column.title)}
    </parts.Sorting>
  )
}
