import type { columnReorderHandle } from './columnReorder'

export type SortDirection = 'asc' | 'desc'

export interface DataTableSortingSlotProps {
  /**
   * Current direction, or null when the column is inactive.
   */
  direction: SortDirection | null
}

export type DataTableActionValue = {
  name: string
  label: string
  confirmation?: string
} & ({ type: 'link'; href: string } | { type: 'event'; event: string } | { type: 'server' })

export type DataTableLayoutEntry = { id: string; visible: boolean; width: number | null }

export interface DataTableColumnValue {
  sizing?: { default?: number; fixed?: number; min?: number; max?: number; grow?: boolean }
  width?: number
  summary?: DataTableCellValue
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

export interface DataTableColumn extends DataTableColumnValue {
  reorder?: ReturnType<typeof columnReorderHandle>
  resize?: {
    attrs: {
      role: 'separator'
      tabIndex: number
      'aria-label': string
      'aria-orientation': 'vertical'
      'aria-valuemin': number
      'aria-valuemax': number
      'aria-valuenow': number
      'aria-disabled': boolean
      'data-resizing'?: string
    }
    start(event: Event): void
    keydown(event: KeyboardEvent): void
  }
}

export interface DataTableCellValue {
  link?: { href: string; external: boolean }
  column: string
  component: string
  props: Record<string, unknown>
}

export type DataTableRowKey = string | number

export type DataTableSelectionValue =
  | { mode: 'explicit'; keys: readonly DataTableRowKey[]; scope: string }
  | { mode: 'all'; except: readonly DataTableRowKey[]; scope: string }

export interface DataTableSelection<ResourceValue = unknown> {
  enabled: boolean
  value: DataTableSelectionValue
  rows: readonly DataTableRowValue<ResourceValue>[]
  resources: readonly NonNullable<ResourceValue>[]
  headerCheckbox: {
    state: 'checked' | 'mixed' | 'unchecked'
    label: string
    disabled: boolean
  }
  canSelectPage: boolean
  canSelectAll: boolean
  availableCount: number
  pageSelected: boolean
  pagePartiallySelected: boolean
  hasSelection: boolean
  allSelected: boolean
  isSelected: (key: DataTableRowKey) => boolean
  canSelect: (key: DataTableRowKey) => boolean
  toggle: (key: DataTableRowKey) => void
  togglePage: () => void
  selectPage: () => void
  selectAll: () => void
  clear: () => void
}

export interface DataTableRowValue<ResourceValue = unknown> {
  actions?: DataTableActionValue[]
  key: DataTableRowKey
  selectable?: boolean
  cells: DataTableCellValue[]
  highlight?: string
  resource?: ResourceValue | null
}

interface PaginationNavigation {
  perPage: number
  perPageOptions: number[]
  pageName: string
  perPageName: string
  prevPageUrl: string | null
  nextPageUrl: string | null
}

export interface DataTableNumberedPaginationValue extends PaginationNavigation {
  mode: 'page'
  currentPage: number
  lastPage: number
  total: number
  from: number | null
  to: number | null
  firstPageUrl: string | null
  lastPageUrl: string | null
}

export interface DataTableCursorPaginationValue extends PaginationNavigation {
  mode: 'cursor'
  firstPageUrl?: never
  lastPageUrl?: never
}

export type DataTablePaginationValue =
  | DataTableNumberedPaginationValue
  | DataTableCursorPaginationValue

export type SelectValue = string | string[] | null

interface FilterDefinition {
  name: string
  title: string
  field: string
  component: string
}

export interface DataTableSelectFilterValue extends FilterDefinition {
  kind?: 'select'
  multiple: boolean
  options: { value: string; label: string }[]
  value: SelectValue
}

export type RangeOperator = 'between' | 'notBetween' | 'eq' | 'lt' | 'lte' | 'gt' | 'gte'

export type RangeValue = {
  operator?: RangeOperator
  value?: string
  from?: string
  to?: string
}

export interface DataTableRangeFilterValue extends FilterDefinition {
  kind?: 'range'
  inputType: 'number' | 'date'
  value: RangeValue | null
}

export type FilterQueryValue =
  | string
  | number
  | boolean
  | null
  | FilterQueryValue[]
  | { [key: string]: FilterQueryValue | undefined }

export interface DataTableCustomFilterValue extends FilterDefinition {
  kind: 'custom'
  value: FilterQueryValue
  defaultValue?: FilterQueryValue
}

export type DataTableFilterValue =
  | DataTableSelectFilterValue
  | DataTableRangeFilterValue
  | DataTableCustomFilterValue

export interface DataTableSelectFilterControl extends Omit<DataTableSelectFilterValue, 'value'> {
  applied: boolean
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
  applied: boolean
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

export interface DataTableCustomFilterControl<Value = FilterQueryValue> extends FilterDefinition {
  kind: 'custom'
  modelValue: Value | null
  applied: boolean
  update: (value: Value | null) => void
  clear: () => void
}

export type DataTableFilterControl =
  | DataTableSelectFilterControl
  | DataTableRangeFilterControl
  | DataTableCustomFilterControl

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
  layout?:
    | { mode: 'client'; scope: string }
    | { mode: 'server'; scope: string; entries: DataTableLayoutEntry[] }
  bulkActions?: DataTableActionValue[]
  selectionScope?: string
  selectable?: boolean
  emptyState?: 'table' | 'results'
  search?: { field: string; value: string }
  filters?: DataTableFilterValue[]
  hiddenFilterFields?: string[]
  columns: DataTableColumnValue[]
  rows: DataTableRowValue<ResourceValue>[]
  pagination: DataTablePaginationValue | null
}

export interface DataTableRootSlotProps<ResourceValue = unknown> {
  hasRowActions: boolean
  selection: DataTableSelection<ResourceValue>
  columns: DataTableColumn[]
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
