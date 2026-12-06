import type { Component, FunctionalComponent, HTMLAttributes } from 'vue'
import type {
  DataTableCellValue,
  DataTableColumnValue,
  DataTableRowValue,
  DataTableValue,
} from '../shared'

export type { DataTableRootSlotProps, DataTableRowSlotProps } from '../shared'

/**
 * Consumer components indexed by the names sent by the backend.
 */
export type DataTableComponents = Readonly<Record<string, Component>>

/**
 * Components registered for a Vue application.
 */
export interface DataTablePluginOptions {
  /**
   * Cell and filter components supplied by the consumer.
   */
  components: DataTableComponents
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
 * Data provided to the table root.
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
}

/**
 * Rendering options for the pagination container.
 */
export type DataTablePaginationProps = HTMLAttributes

/**
 * Rendering options for a pagination button.
 */
export interface DataTablePaginationButtonProps {
  /**
   * Disable navigation even when a destination is available.
   */
  disabled?: boolean
}

/**
 * Column represented by a heading.
 */
export interface DataTableHeadingProps {
  /**
   * Column definition used to render the heading.
   */
  column: DataTableColumnValue
}

/**
 * Row represented by a table row element.
 */
export interface DataTableRowProps<ResourceValue = unknown> {
  /**
   * Row and its optional resource received from the backend.
   */
  row: DataTableRowValue<ResourceValue>
}

/**
 * Cell represented by a table cell element.
 */
export interface DataTableCellProps {
  /**
   * Cell value received from the backend.
   */
  cell: DataTableCellValue
}

/**
 * Scope of the UI SDK slot that renders a custom table element.
 */
export interface DataTableRenderScope {
  props: Record<string, unknown>
  state: {}
  children: FunctionalComponent
}
