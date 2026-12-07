import type { Component, FunctionalComponent, HTMLAttributes } from 'vue'
import type {
  DataTableCellValue,
  DataTableColumnValue,
  DataTableSelectionValue,
  DataTableRowKey,
  DataTableRowValue,
  DataTableValue,
} from '../shared'

export type { DataTableRootSlotProps, DataTableRowSlotProps } from '../shared'

export type DataTableComponents = Readonly<Record<string, Component>>

export interface DataTablePluginOptions {
  components: DataTableComponents
}

export interface DataTableCellContentProps {
  cell: DataTableCellValue
}

export interface DataTableRootProps<ResourceValue = unknown> {
  availableWidth?: number
  table: DataTableValue<ResourceValue>
  selection?: DataTableSelectionValue
  defaultSelection?: readonly DataTableRowKey[] | DataTableSelectionValue

  /**
   * Inertia properties to reload, or all properties when omitted.
   */
  reloadOnly?: string[]
  submitTo?: string
}

export type DataTablePaginationProps = HTMLAttributes

export interface DataTablePaginationButtonProps {
  disabled?: boolean
}

export interface DataTableHeadingProps {
  column: DataTableColumnValue
}

export interface DataTableRowProps<ResourceValue = unknown> {
  row: DataTableRowValue<ResourceValue>
}

export interface DataTableCellProps {
  cell: DataTableCellValue
}

export interface DataTableRenderScope {
  props: Record<string, unknown>
  state: {}
  children: FunctionalComponent
}
