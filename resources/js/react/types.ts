import type { PartProps } from '@ui-sdk/react/primitive'
import type { ComponentType, ReactNode } from 'react'
import type {
  DataTableCellValue,
  DataTableColumnValue,
  DataTableSortingSlotProps,
  DataTableRootSlotProps,
  DataTableRowSlotProps,
  DataTableRowValue,
  DataTableValue,
  DataTablePaginationSlotProps,
  DataTablePaginationButtonSlotProps,
  DataTablePerPageSlotProps,
} from '../shared'

/**
 * Consumer components accepting props defined by their PHP columns and filters.
 */
export type DataTableComponents = Readonly<Record<string, ComponentType<any>>>

/**
 * Components and descendants belonging to a registry.
 */
export interface DataTableProviderProps {
  /**
   * Cell and filter components supplied by the consumer.
   */
  components: DataTableComponents

  /**
   * Application content using the registered components.
   */
  children: ReactNode
}

/**
 * Cell whose registered component should be rendered.
 */
export interface DataTableCellContentProps {
  /**
   * Component name and props received from the backend.
   */
  cell: DataTableCellValue
}

/**
 * Data and content provided to the table root.
 */
export interface DataTableRootProps<ResourceValue = unknown> {
  /**
   * Table definition and rows received from the backend.
   */
  table: DataTableValue<ResourceValue>

  /**
   * Inertia properties to reload, or all properties when omitted.
   */
  reloadOnly?: string[]

  /**
   * Table layout with access to the resolved columns and rows.
   */
  children: ReactNode | ((props: DataTableRootSlotProps<ResourceValue>) => ReactNode)
}

/**
 * Pagination layout, rendering options and native navigation attributes.
 */
export interface DataTablePaginationProps extends Omit<PartProps<'nav'>, 'children'> {
  /**
   * Pagination layout with access to the server state.
   */
  children: ReactNode | ((props: DataTablePaginationSlotProps) => ReactNode)
}

/**
 * Rendering options and native attributes for a pagination button.
 */
export interface DataTablePaginationButtonProps extends Omit<PartProps<'button'>, 'children'> {
  /**
   * Button content with access to the destination and availability.
   */
  children: ReactNode | ((props: DataTablePaginationButtonSlotProps) => ReactNode)
}

/**
 * Consumer layout for choosing the number of rows per page.
 */
export interface DataTablePerPageProps {
  /**
   * Page size control receiving its value, options and update action.
   */
  children: (props: DataTablePerPageSlotProps) => ReactNode
}

/**
 * Column definition, rendering options and native heading attributes.
 */
export interface DataTableHeadingProps extends Omit<PartProps<'th'>, 'children'> {
  /**
   * Column definition used to render the heading.
   */
  column: DataTableColumnValue

  /**
   * Custom heading content, falling back to the column title.
   */
  children?: ReactNode | ((props: { column: DataTableColumnValue }) => ReactNode)
}

/**
 * Row data, rendering options and native row attributes.
 */
export interface DataTableRowProps<ResourceValue = unknown> extends Omit<
  PartProps<'tr'>,
  'children'
> {
  /**
   * Row and its optional resource received from the backend.
   */
  row: DataTableRowValue<ResourceValue>

  /**
   * Row layout with access to its ordered cells.
   */
  children: ReactNode | ((props: DataTableRowSlotProps<ResourceValue>) => ReactNode)
}

/**
 * Cell value, rendering options and native cell attributes.
 */
export interface DataTableCellProps extends Omit<PartProps<'td'>, 'children'> {
  /**
   * Cell value received from the backend.
   */
  cell: DataTableCellValue

  /**
   * Custom cell content, falling back to its registered component.
   */
  children?: ReactNode | ((props: { cell: DataTableCellValue }) => ReactNode)
}

/**
 * Column and button attributes for a sortable heading.
 */
export interface DataTableSortingProps extends Omit<PartProps<'button'>, 'children'> {
  /**
   * Column whose order the button controls.
   */
  column: DataTableColumnValue

  /**
   * Button content with access to the current direction.
   */
  children?: ReactNode | ((props: DataTableSortingSlotProps) => ReactNode)
}
