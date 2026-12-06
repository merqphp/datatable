import { useDataTableContext } from './context'
import { DataTableCellContent } from './DataTableCellContent'
import { parts } from './parts'
import type { DataTableFooterProps, DataTableFooterCellProps } from './types'

export function DataTableFooter({ children, ...props }: DataTableFooterProps) {
  const { footerColumns } = useDataTableContext()
  if (!footerColumns.length) return null
  return (
    <parts.Footer {...props}>
      {typeof children === 'function' ? children({ columns: footerColumns }) : children}
    </parts.Footer>
  )
}

export function DataTableFooterCell({ column, children, ...props }: DataTableFooterCellProps) {
  return (
    <parts.Cell {...props}>
      {typeof children === 'function' ? (
        children({ column })
      ) : children === undefined && column.summary ? (
        <DataTableCellContent cell={column.summary} />
      ) : (
        children
      )}
    </parts.Cell>
  )
}
