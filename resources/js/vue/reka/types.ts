import type { PrimitiveProps } from 'reka-ui'
import type {
  DataTablePaginationButtonProps as PaginationButtonProps,
  DataTableRowProps as RowProps,
  DataTableHeadingProps as HeadingProps,
  DataTableCellProps as CellProps,
} from '../types'

export * from '../types'
export type DataTablePaginationProps = PrimitiveProps
export type DataTablePaginationButtonProps = PaginationButtonProps & PrimitiveProps
export type DataTableRowProps<ResourceValue = unknown> = RowProps<ResourceValue> & PrimitiveProps
export type DataTableHeadingProps = HeadingProps & PrimitiveProps
export type DataTableCellProps = CellProps & PrimitiveProps
