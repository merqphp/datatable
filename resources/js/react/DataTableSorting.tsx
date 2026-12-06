import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTableSortingProps } from './types'

export function DataTableSorting({ column, children, ...props }: DataTableSortingProps) {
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
