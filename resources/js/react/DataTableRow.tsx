import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTableRowProps } from './types'

export function DataTableRow<ResourceValue = unknown>({
  row,
  children,
  render,
  ...props
}: DataTableRowProps<ResourceValue>) {
  const table = useDataTableContext()

  return (
    <parts.Row data-highlight={row.highlight} {...props} render={render}>
      {typeof children === 'function'
        ? children({ row, cells: table.getCells(row.key) })
        : children}
    </parts.Row>
  )
}
