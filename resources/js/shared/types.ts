/**
 * Directions supported by sortable columns.
 */
export type SortDirection = 'asc' | 'desc'

/**
 * Sort state available to custom heading content.
 */
export interface DataTableSortingSlotProps {
  /**
   * Current direction, or null when the column is inactive.
   */
  direction: SortDirection | null
}

/**
 * Column definition provided by the table.
 */
export interface DataTableColumnValue {
  /**
   * Resolved identifier of the column.
   */
  id: string

  /**
   * Sort controls defined for this column.
   */
  sorting?: {
    /**
     * Query parameter that selects the active column.
     */
    columnField: string

    /**
     * Query parameter that selects the sort direction.
     */
    directionField: string

    /**
     * Direction applied to the displayed rows.
     */
    direction: SortDirection | null

    /**
     * Direction restored for this column when sorting is cleared.
     */
    defaultDirection: SortDirection | null
  }

  /**
   * Display title of the column.
   */
  title: string
}

/**
 * Cell value associated with a column.
 */
export interface DataTableCellValue {
  /**
   * Identifier of the column this cell belongs to.
   */
  column: string

  /**
   * Name of the component registered by the consumer.
   */
  component: string

  /**
   * Props passed to the registered component.
   */
  props: Record<string, unknown>
}

/**
 * Table row with its cells and optional resource.
 */
export interface DataTableRowValue<ResourceValue = unknown> {
  /**
   * Key identifying the row within the table.
   */
  key: string | number

  /**
   * Cell values in column order.
   */
  cells: DataTableCellValue[]

  /**
   * Resource associated with the row, when provided by the backend.
   */
  resource?: ResourceValue | null
}

/**
 * Server pagination state and navigation for a table.
 */
export interface DataTablePaginationValue {
  /**
   * Current page, starting at one.
   */
  currentPage: number

  /**
   * Last available page, including an empty first page.
   */
  lastPage: number

  /**
   * Current number of rows per page.
   */
  perPage: number

  /**
   * Allowed page sizes, or an empty list for a fixed size.
   */
  perPageOptions: number[]

  /**
   * Total number of rows in the source.
   */
  total: number

  /**
   * First displayed row number, or null for an empty source.
   */
  from: number | null

  /**
   * Last displayed row number, or null for an empty source.
   */
  to: number | null

  /**
   * Query parameter identifying the current page.
   */
  pageName: string

  /**
   * Query parameter selecting the page size.
   */
  perPageName: string

  /**
   * URL of the first page when it precedes the current page.
   */
  firstPageUrl: string | null

  /**
   * URL of the previous page when available.
   */
  prevPageUrl: string | null

  /**
   * URL of the next page when available.
   */
  nextPageUrl: string | null

  /**
   * URL of the last page when it follows the current page.
   */
  lastPageUrl: string | null
}

export type SelectValue = string | string[] | null

interface FilterDefinition {
  /**
   * Query parameter name before any table prefix.
   */
  name: string

  /**
   * Label displayed by the filter widget.
   */
  title: string

  /**
   * Scoped query parameter for this filter.
   */
  field: string

  /**
   * Registered name of the filter widget.
   */
  component: string
}

export interface DataTableSelectFilterValue extends FilterDefinition {
  /**
   * Whether multiple options may be selected.
   */
  multiple: boolean

  /**
   * Available choices with their display labels.
   */
  options: { value: string; label: string }[]

  /**
   * Selection received from the server.
   */
  value: SelectValue
}

export type RangeOperator = 'between' | 'notBetween' | 'eq' | 'lt' | 'lte' | 'gt' | 'gte'

export interface RangeValue {
  /**
   * Comparison used for the supplied operand or bounds.
   */
  operator?: RangeOperator

  /**
   * Operand for a single-value comparison.
   */
  value?: string

  /**
   * Lower bound of an interval.
   */
  from?: string

  /**
   * Upper bound of an interval.
   */
  to?: string
}

export interface DataTableRangeFilterValue extends FilterDefinition {
  /**
   * Input type used for the range bounds.
   */
  inputType: 'number' | 'date'

  /**
   * Comparison and bounds received from the server.
   */
  value: RangeValue | null
}

export type DataTableFilterValue = DataTableSelectFilterValue | DataTableRangeFilterValue

export interface DataTableSelectFilterControl extends Omit<DataTableSelectFilterValue, 'value'> {
  /**
   * Current selection, including pending edits.
   */
  modelValue: SelectValue

  /**
   * Apply the selected option keys.
   */
  update: (value: SelectValue) => void

  /**
   * Remove the current selection.
   */
  clear: () => void
}

interface RangeInputProps {
  /**
   * Scoped name of this operand.
   */
  name: string

  /**
   * Native input type for this operand.
   */
  type: 'number' | 'date'

  /**
   * Allowed increment for numeric inputs.
   */
  step?: string

  /**
   * Current input value.
   */
  value: string

  /**
   * Apply a change to this operand.
   */
  onInput: (event: { currentTarget: EventTarget | null }) => void
}

export interface DataTableRangeFilterControl extends Omit<DataTableRangeFilterValue, 'value'> {
  /**
   * Current comparison and bounds.
   */
  modelValue: RangeValue | null

  /**
   * Replace the range selection.
   */
  update: (value: RangeValue | null) => void

  /**
   * Clear the comparison values.
   */
  clear: () => void

  /**
   * Selected comparison operator.
   */
  operator: RangeOperator

  /**
   * Change the operator while retaining compatible values.
   */
  setOperator: (operator: RangeOperator) => void

  /**
   * Whether the comparison uses an interval.
   */
  isInterval: boolean

  /**
   * Input for a single comparison value.
   */
  operand: RangeInputProps

  /**
   * Input for the lower bound.
   */
  from: RangeInputProps

  /**
   * Input for the upper bound.
   */
  to: RangeInputProps
}

export type DataTableFilterControl = DataTableSelectFilterControl | DataTableRangeFilterControl

export interface DataTableSearchControl {
  /**
   * Current search term.
   */
  modelValue: string

  /**
   * Apply a new search term.
   */
  update: (value: string) => void

  /**
   * Clear the search term.
   */
  clear: () => void
}

export interface DataTableFiltersControl {
  /**
   * Filters available in display order.
   */
  filters: DataTableFilterControl[]

  /**
   * Whether any filter has a value.
   */
  applied: boolean

  /**
   * Clear the active filters.
   */
  reset: () => void
}

/**
 * Table data provided by the backend through Inertia.
 */
export interface DataTableValue<ResourceValue = unknown> {
  /**
   * Search field and term supplied by the table.
   */
  search?: { field: string; value: string }
  /**
   * Filter definitions in display order.
   */
  filters?: DataTableFilterValue[]

  /**
   * Column definitions in display order.
   */
  columns: DataTableColumnValue[]

  /**
   * Rows retrieved from the table source.
   */
  rows: DataTableRowValue<ResourceValue>[]

  /**
   * Server pagination, or null when pagination is disabled or unavailable.
   */
  pagination: DataTablePaginationValue | null
}

/**
 * Columns and rows available to the table layout.
 */
export interface DataTableRootSlotProps<ResourceValue = unknown> {
  /**
   * Columns in their current display order.
   */
  columns: DataTableColumnValue[]

  /**
   * Rows in their current display order.
   */
  rows: DataTableRowValue<ResourceValue>[]
}

/**
 * Row and ordered cells available to the row layout.
 */
export interface DataTableRowSlotProps<ResourceValue = unknown> {
  /**
   * Row and its optional resource received from the backend.
   */
  row: DataTableRowValue<ResourceValue>

  /**
   * Cells in the current column order.
   */
  cells: DataTableCellValue[]
}

/**
 * Server state available to the pagination layout.
 */
export interface DataTablePaginationSlotProps {
  /**
   * Pagination received from the latest Inertia response.
   */
  pagination: DataTablePaginationValue
}

/**
 * Page size and actions available to a consumer's control.
 */
export interface DataTablePerPageSlotProps {
  /**
   * Current number of rows per page.
   */
  modelValue: number

  /**
   * Page sizes allowed by the backend.
   */
  options: number[]

  /**
   * Apply a page size through Inertia and reset the page.
   */
  update: (value: number) => void
}

/**
 * Availability and destination of a pagination control.
 */
export interface DataTablePaginationButtonSlotProps extends DataTablePaginationSlotProps {
  /**
   * Server-provided destination, or null at the pagination boundary.
   */
  href: string | null

  /**
   * Whether the destination is unavailable.
   */
  disabled: boolean
}
