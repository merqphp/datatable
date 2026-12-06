import { ariaSort } from '../shared/sorting'
import { usePart, type PartSlots } from '@ui-sdk/vue/primitive'
import { defineComponent, h, useId, type SlotsType, type VNode } from 'vue'
import {
  paginationButtonState,
  tableElements,
  tablePrimitive,
  type PageDestination,
} from '../shared/primitive'
import type {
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
      const state = () =>
        pagination.value && paginationButtonState(pagination.value, destination, props.disabled)
      const render = usePart(
        tablePrimitive,
        'page-button',
        () => {
          const button = state()
          return { id, target: button?.href ?? null, unavailable: button?.disabled ?? true, visit }
        },
        undefined,
        {
          tag: tableElements['page-button'],
          children: () => {
            const button = state()
            return button && slots.default?.(button)
          },
        },
      )
      return () => pagination.value && render()
    },
    {
      name,
      props: { disabled: Boolean },
      inheritAttrs: false,
      slots: Object as TableSlots<DataTablePaginationButtonSlotProps>,
    },
  )
}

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
  (props: { includeSearch?: boolean }) => {
    const { controls } = useDataTableContext()
    const id = useId()
    return usePart(
      tablePrimitive,
      'clear-filter-button',
      () => ({ id, selection: controls.value.clearFilterButton(props.includeSearch) }),
      undefined,
      tableElements['clear-filter-button'],
    )
  },
  {
    name: 'DataTableClearFilterButton',
    props: { includeSearch: Boolean },
    inheritAttrs: false,
    slots: Object as PartSlots<typeof tablePrimitive, 'clear-filter-button'>,
  },
)
