import { parts } from './parts'
import { DataTableCellContent } from './DataTableCellContent'
import type { DataTableCellProps } from './types'

export function DataTableCell({ cell, children, render, ...props }: DataTableCellProps) {
  return (
    <parts.Cell {...props} render={render}>
      {typeof children === 'function' ? (
        children({ cell })
      ) : children === undefined ? (
        <DataTableCellContent cell={cell} />
      ) : (
        children
      )}
    </parts.Cell>
  )
}
