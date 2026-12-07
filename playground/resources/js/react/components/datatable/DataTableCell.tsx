import { DataTableCell as BaseDataTableCell, type DataTableCellProps } from '@merq/datatable/react'

export default function DataTableCell({ className, ...props }: DataTableCellProps) {
  return <BaseDataTableCell className={`wrap-anywhere px-4 py-3 ${className ?? ''}`} {...props} />
}
