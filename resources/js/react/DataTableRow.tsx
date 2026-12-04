import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTableRowProps } from './types'

/**
 * Render a row and provide its ordered cells to the layout.
 */
export function DataTableRow<ResourceValue = unknown>({
  row,
  children,
  render,
  ...props
}: DataTableRowProps<ResourceValue>) {
  /**
   * Operations provided by the enclosing table root.
   */
  const table = useDataTableContext()

  return (
    <parts.Row {...props} render={render}>
      {typeof children === 'function'
        ? children({ row, cells: table.getCells(row.key) })
        : children}
    </parts.Row>
  )
}
