import type { PartProps } from '@ui-sdk/react/primitive'
import type { ComponentType, ReactNode } from 'react'
import type {
  DataTableCellValue,
  DataTableColumnValue,
  DataTableSortingSlotProps,
  DataTableRootSlotProps,
  DataTableRowSlotProps,
  DataTableSelectionValue,
  DataTableRowKey,
  DataTableRowValue,
  DataTableValue,
  DataTablePaginationSlotProps,
  DataTablePaginationButtonSlotProps,
  DataTablePerPageSlotProps,
} from '../shared'

export type DataTableComponents = Readonly<Record<string, ComponentType<any>>>

export interface DataTableOptions {
  components: DataTableComponents
}

export interface DataTableProviderProps extends DataTableOptions {
  children: ReactNode
}

export interface DataTableCellContentProps {
  cell: DataTableCellValue
}

export interface DataTableRootProps<ResourceValue = unknown> {
  availableWidth?: number
  table: DataTableValue<ResourceValue>
  selection?: DataTableSelectionValue
  defaultSelection?: readonly DataTableRowKey[] | DataTableSelectionValue
  onSelectionChange?: (selection: DataTableSelectionValue) => void

  /**
   * Inertia properties to reload, or all properties when omitted.
   */
  reloadOnly?: string[]
  submitTo?: string
  children: ReactNode | ((props: DataTableRootSlotProps<ResourceValue>) => ReactNode)
}

export interface DataTablePaginationProps extends Omit<PartProps<'nav'>, 'children'> {
  children: ReactNode | ((props: DataTablePaginationSlotProps) => ReactNode)
}

export interface DataTablePaginationButtonProps extends Omit<PartProps<'button'>, 'children'> {
  children: ReactNode | ((props: DataTablePaginationButtonSlotProps) => ReactNode)
}

export interface DataTableFooterProps extends Omit<PartProps<'tfoot'>, 'children'> {
  children: ReactNode | ((props: { columns: DataTableColumnValue[] }) => ReactNode)
}

export interface DataTableFooterCellProps extends Omit<PartProps<'td'>, 'children'> {
  column: DataTableColumnValue
  children?: ReactNode | ((props: { column: DataTableColumnValue }) => ReactNode)
}

export interface DataTablePerPageProps {
  children: (props: DataTablePerPageSlotProps) => ReactNode
}

export interface DataTableHeadingProps extends Omit<PartProps<'th'>, 'children'> {
  column: DataTableColumnValue

  /**
   * Custom heading content, falling back to the column title.
   */
  children?: ReactNode | ((props: { column: DataTableColumnValue }) => ReactNode)
}

export interface DataTableRowProps<ResourceValue = unknown> extends Omit<
  PartProps<'tr'>,
  'children'
> {
  row: DataTableRowValue<ResourceValue>
  children: ReactNode | ((props: DataTableRowSlotProps<ResourceValue>) => ReactNode)
}

export interface DataTableCellProps extends Omit<PartProps<'td'>, 'children'> {
  cell: DataTableCellValue

  /**
   * Custom cell content, falling back to its registered component.
   */
  children?: ReactNode | ((props: { cell: DataTableCellValue }) => ReactNode)
}

export interface DataTableSortingProps extends Omit<PartProps<'button'>, 'children'> {
  column: DataTableColumnValue
  children?: ReactNode | ((props: DataTableSortingSlotProps) => ReactNode)
}
