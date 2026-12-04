export * from '../shared'

export { default as DataTableRoot } from './DataTableRoot.vue'
export { default as DataTableRow } from './DataTableRow.vue'
export { default as DataTableCellContent } from './DataTableCellContent.vue'
export { DataTablePlugin } from './components'
export { default as DataTablePerPage } from './DataTablePerPage.vue'

export {
  DataTableCell,
  DataTableHeading,
  DataTablePagination,
  DataTablePaginationNext,
  DataTablePaginationPrevious,
} from './parts'

export type {
  DataTableRenderScope,
  DataTableRootProps,
  DataTableRootSlotProps,
  DataTableHeadingProps,
  DataTableRowProps,
  DataTableRowSlotProps,
  DataTableCellProps,
  DataTableCellContentProps,
  DataTableComponents,
  DataTablePluginOptions,
  DataTablePaginationProps,
  DataTablePaginationButtonProps,
} from './types'
