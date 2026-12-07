import { paginationButtonState, type PageDestination } from '../shared/pagination'
import { ariaSort } from '../shared/sorting'
import { usePart, type PartSlots } from '@ui-sdk/vue/primitive'
import { computed, defineComponent, h, useId, type SlotsType, type VNode } from 'vue'
import { tableElements, tablePrimitive } from '../shared/primitive'
import type {
  DataTableColumn,
  DataTableColumnValue,
  DataTableFilterControl,
  DataTablePaginationButtonSlotProps,
  DataTablePaginationSlotProps,
  DataTableSortingSlotProps,
} from '../shared'
import DataTableCellContent from './DataTableCellContent.vue'
import { useDataTableContext } from './context'
import type {
  DataTableRenderScope,
  DataTableCellProps,
  DataTableHeadingProps,
  DataTablePaginationButtonProps,
} from './types'

type TableSlots<Content> = SlotsType<{
  default?: (content: Content) => VNode[]
  render?: (scope: DataTableRenderScope) => VNode[]
}>

export const DataTableHeading = defineComponent(
  (props: DataTableHeadingProps, { slots, attrs }) =>
    usePart(
      tablePrimitive,
      'heading',
      undefined,
      () => ({ 'aria-sort': ariaSort(props.column), ...attrs }),
      {
        tag: tableElements.heading,
        children: () => slots.default?.({ column: props.column }) ?? props.column.title,
      },
    ),
  {
    name: 'DataTableHeading',
    props: ['column'],
    inheritAttrs: false,
    slots: Object as TableSlots<DataTableHeadingProps>,
  },
)

export const DataTableSorting = defineComponent(
  (props: DataTableHeadingProps, { slots }) => {
    const { controls } = useDataTableContext()

    const id = useId()

    const render = usePart(
      tablePrimitive,
      'sorting',
      () => ({ id, toggle: () => controls.value.toggleSort(props.column) }),
      undefined,
      {
        tag: tableElements.sorting,
        children: () =>
          slots.default?.({ direction: props.column.sorting!.direction }) ?? props.column.title,
      },
    )
    return () => (props.column.sorting ? render() : props.column.title)
  },
  {
    name: 'DataTableSorting',
    props: ['column'],
    inheritAttrs: false,
    slots: Object as TableSlots<DataTableSortingSlotProps>,
  },
)

export const DataTableCell = defineComponent(
  (props: DataTableCellProps, { slots }) =>
    usePart(tablePrimitive, 'cell', undefined, undefined, {
      tag: tableElements.cell,
      children: () =>
        slots.default?.({ cell: props.cell }) ?? h(DataTableCellContent, { cell: props.cell }),
    }),
  {
    name: 'DataTableCell',
    props: ['cell'],
    inheritAttrs: false,
    slots: Object as TableSlots<DataTableCellProps>,
  },
)

export const DataTableFooter = defineComponent(
  (_, { slots }) => {
    const { footerColumns } = useDataTableContext()
    const render = usePart(tablePrimitive, 'footer', undefined, undefined, {
      tag: tableElements.footer,
      children: () => slots.default?.({ columns: footerColumns.value }),
    })
    return () => (footerColumns.value.length ? render() : null)
  },
  {
    name: 'DataTableFooter',
    inheritAttrs: false,
    slots: Object as TableSlots<{ columns: DataTableColumnValue[] }>,
  },
)

export const DataTableFooterCell = defineComponent(
  (props: { column: DataTableColumnValue }, { slots }) =>
    usePart(tablePrimitive, 'cell', undefined, undefined, {
      tag: tableElements.cell,
      children: () =>
        slots.default?.({ column: props.column }) ??
        (props.column.summary && h(DataTableCellContent, { cell: props.column.summary })),
    }),
  {
    name: 'DataTableFooterCell',
    props: ['column'],
    inheritAttrs: false,
    slots: Object as TableSlots<{ column: DataTableColumnValue }>,
  },
)

export const DataTablePagination = defineComponent(
  (_, { slots }) => {
    const { pagination } = useDataTableContext()
    const render = usePart(tablePrimitive, 'pagination', undefined, undefined, {
      tag: tableElements.pagination,
      children: () => pagination.value && slots.default?.({ pagination: pagination.value }),
    })
    return () => pagination.value && render()
  },
  {
    name: 'DataTablePagination',
    inheritAttrs: false,
    slots: Object as TableSlots<DataTablePaginationSlotProps>,
  },
)

function paginationButton(name: string, destination: PageDestination) {
  return defineComponent(
    (props: DataTablePaginationButtonProps, { slots }) => {
      const id = useId()
      const { pagination, visit } = useDataTableContext()
      const state = computed(
        () =>
          pagination.value && paginationButtonState(pagination.value, destination, props.disabled),
      )
      const render = usePart(
        tablePrimitive,
        'page-button',
        () => ({
          id,
          target: state.value?.href ?? null,
          unavailable: state.value?.disabled ?? true,
          visit,
        }),
        undefined,
        {
          tag: tableElements['page-button'],
          children: () => state.value && slots.default?.(state.value),
        },
      )
      return () => state.value && render()
    },
    {
      name,
      props: { disabled: Boolean },
      inheritAttrs: false,
      slots: Object as TableSlots<DataTablePaginationButtonSlotProps>,
    },
  )
}

export const DataTableGoToPage = defineComponent(
  () => {
    const { pagination, visit } = useDataTableContext()
    const id = useId()
    return usePart(
      tablePrimitive,
      'go-to-page',
      () => ({ id, pagination: pagination.value, visit }),
      undefined,
      tableElements['go-to-page'],
    )
  },
  {
    name: 'DataTableGoToPage',
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'go-to-page'>,
  },
)

export const DataTablePaginationInput = defineComponent(
  () => {
    const { pagination } = useDataTableContext()
    const id = useId()
    return usePart(
      tablePrimitive,
      'page-input',
      () => ({ id, pagination: pagination.value }),
      undefined,
      tableElements['page-input'],
    )
  },
  {
    name: 'DataTablePaginationInput',
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'page-input'>,
  },
)

export const DataTablePaginationFirst = paginationButton('DataTablePaginationFirst', 'firstPageUrl')
export const DataTablePaginationLast = paginationButton('DataTablePaginationLast', 'lastPageUrl')
export const DataTablePaginationPrevious = paginationButton(
  'DataTablePaginationPrevious',
  'prevPageUrl',
)
export const DataTablePaginationNext = paginationButton('DataTablePaginationNext', 'nextPageUrl')

export const DataTableSearchInput = defineComponent(
  () => {
    const { controls } = useDataTableContext()
    const id = useId()
    return usePart(
      tablePrimitive,
      'search-input',
      () => ({ id, search: controls.value.search }),
      undefined,
      tableElements['search-input'],
    )
  },
  {
    name: 'DataTableSearchInput',
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'search-input'>,
  },
)

export const DataTableClearFilterButton = defineComponent(
  (props: { filter?: DataTableFilterControl; includeSearch?: boolean }) => {
    const { controls } = useDataTableContext()
    const id = useId()
    return usePart(
      tablePrimitive,
      'clear-filter-button',
      () => ({ id, selection: controls.value.clearFilterButton(props) }),
      undefined,
      tableElements['clear-filter-button'],
    )
  },
  {
    name: 'DataTableClearFilterButton',
    props: { filter: Object, includeSearch: Boolean },
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'clear-filter-button'>,
  },
)

export const DataTableColumnResizeHandle = defineComponent(
  (props: { column: DataTableColumn }) => {
    const id = useId()
    return usePart(
      tablePrimitive,
      'column-resize-handle',
      () => ({ id, handle: props.column.resize }),
      undefined,
      tableElements['column-resize-handle'],
    )
  },
  {
    name: 'DataTableColumnResizeHandle',
    props: ['column'],
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'column-resize-handle'>,
  },
)

export const DataTableColumnReorderHandle = defineComponent(
  (props: { column: DataTableColumn }) => {
    const id = useId()
    return usePart(
      tablePrimitive,
      'column-reorder-handle',
      () => ({ id, handle: props.column.reorder }),
      undefined,
      tableElements['column-reorder-handle'],
    )
  },
  {
    name: 'DataTableColumnReorderHandle',
    props: ['column'],
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'column-reorder-handle'>,
  },
)
