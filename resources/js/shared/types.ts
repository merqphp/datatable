export type SortDirection = 'asc' | 'desc'

export interface DataTableSortingSlotProps {
  /**
   * Current direction, or null when the column is inactive.
   */
  direction: SortDirection | null
}

export interface DataTableColumnValue {
  id: string
  sorting?: {
    columnField: string
    directionField: string
    direction: SortDirection | null

    /**
     * Direction restored for this column when sorting is cleared.
     */
    defaultDirection: SortDirection | null
  }

  title: string
}

export interface DataTableCellValue {
  column: string
  component: string
  props: Record<string, unknown>
}

export interface DataTableRowValue<ResourceValue = unknown> {
  key: string | number
  cells: DataTableCellValue[]
  resource?: ResourceValue | null
}

export interface DataTablePaginationValue {
  /**
   * Current page, starting at one.
   */
  currentPage: number

  /**
   * Last available page, including an empty first page.
   */
  lastPage: number
  perPage: number

  /**
   * Allowed page sizes, or an empty list for a fixed size.
   */
  perPageOptions: number[]
  total: number

  /**
   * First displayed row number, or null for an empty source.
   */
  from: number | null

  /**
   * Last displayed row number, or null for an empty source.
   */
  to: number | null
  pageName: string
  perPageName: string
  firstPageUrl: string | null
  prevPageUrl: string | null
  nextPageUrl: string | null
  lastPageUrl: string | null
}

export type SelectValue = string | string[] | null

interface FilterDefinition {
  name: string
  title: string
  field: string
  component: string
}

export interface DataTableSelectFilterValue extends FilterDefinition {
  multiple: boolean
  options: { value: string; label: string }[]
  value: SelectValue
}

export type RangeOperator = 'between' | 'notBetween' | 'eq' | 'lt' | 'lte' | 'gt' | 'gte'

export interface RangeValue {
  operator?: RangeOperator
  value?: string
  from?: string
  to?: string
}

export interface DataTableRangeFilterValue extends FilterDefinition {
  inputType: 'number' | 'date'
  value: RangeValue | null
}

export type DataTableFilterValue = DataTableSelectFilterValue | DataTableRangeFilterValue

export interface DataTableSelectFilterControl extends Omit<DataTableSelectFilterValue, 'value'> {
  modelValue: SelectValue
  update: (value: SelectValue) => void
  clear: () => void
}

interface RangeInputProps {
  name: string
  type: 'number' | 'date'
  step?: string
  value: string
  onInput: (event: { currentTarget: EventTarget | null }) => void
}

export interface DataTableRangeFilterControl extends Omit<DataTableRangeFilterValue, 'value'> {
  modelValue: RangeValue | null
  update: (value: RangeValue | null) => void
  clear: () => void
  operator: RangeOperator
  setOperator: (operator: RangeOperator) => void
  isInterval: boolean
  operand: RangeInputProps
  from: RangeInputProps
  to: RangeInputProps
}

export type DataTableFilterControl = DataTableSelectFilterControl | DataTableRangeFilterControl

export interface DataTableSearchControl {
  modelValue: string
  update: (value: string) => void
  clear: () => void
}

export interface DataTableFiltersControl {
  filters: DataTableFilterControl[]
  applied: boolean
  reset: () => void
}

export interface DataTableValue<ResourceValue = unknown> {
  emptyState?: 'table' | 'results'
  search?: { field: string; value: string }
  filters?: DataTableFilterValue[]
  columns: DataTableColumnValue[]
  rows: DataTableRowValue<ResourceValue>[]
  pagination: DataTablePaginationValue | null
}

export interface DataTableRootSlotProps<ResourceValue = unknown> {
  columns: DataTableColumnValue[]
  rows: DataTableRowValue<ResourceValue>[]
}

export interface DataTableRowSlotProps<ResourceValue = unknown> {
  row: DataTableRowValue<ResourceValue>
  cells: DataTableCellValue[]
}

export interface DataTablePaginationSlotProps {
  pagination: DataTablePaginationValue
}

export interface DataTablePerPageSlotProps {
  modelValue: number
  options: number[]

  /**
   * Apply a page size through Inertia and reset the page.
   */
  update: (value: number) => void
}

export interface DataTablePaginationButtonSlotProps extends DataTablePaginationSlotProps {
  href: string | null
  disabled: boolean
}
