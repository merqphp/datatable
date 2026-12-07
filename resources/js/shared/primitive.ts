import { submitPageNumber } from './pagination'
import { updateSearchFromInput } from './filter'
import { definePrimitive } from '@ui-sdk/core'
import type {
  DataTableColumn,
  DataTableFiltersControl,
  DataTablePaginationValue,
  DataTableSearchControl,
} from './types'

export const tableElements = {
  heading: 'th',
  'column-resize-handle': 'span',
  'column-reorder-handle': 'span',
  'selection-checkbox': 'input',
  footer: 'tfoot',
  row: 'tr',
  cell: 'td',
  pagination: 'nav',
  'page-button': 'button',
  'go-to-page': 'form',
  'page-input': 'input',
  sorting: 'button',
  'search-input': 'input',
  'clear-filter-button': 'button',
} as const

export const tablePrimitive = definePrimitive({
  name: 'data-table',
  state: () => ({}),
  api: () => ({}),
  slots: (slot) => ({
    'selection-checkbox': slot({}),
    'column-reorder-handle': slot<{ handle: DataTableColumn['reorder'] }>({
      props: { id: 'id', handle: 'value' },
      present: (_, { props }) => !!props.handle,
      attrs: (_, { props }) => props.handle?.attrs ?? {},
      on: {
        pointerdown: (event, { props }) => props.handle?.start(event as PointerEvent),
        keydown: (event, { props }) => props.handle?.keydown(event as KeyboardEvent),
      },
    }),
    'column-resize-handle': slot<{ handle: DataTableColumn['resize'] }>({
      props: { id: 'id', handle: 'value' },
      present: (_, { props }) => !!props.handle,
      attrs: (_, { props }) => props.handle?.attrs ?? {},
      on: {
        mousedown: (event, { props }) => props.handle?.start(event),
        touchstart: (event, { props }) => props.handle?.start(event),
        keydown: (event, { props }) => props.handle?.keydown(event as KeyboardEvent),
      },
    }),
    heading: slot({ attrs: () => ({ scope: 'col' }) }),
    footer: slot({}),
    row: slot({}),
    cell: slot({}),
    pagination: slot({}),
    'search-input': slot<{ search: DataTableSearchControl | null }>({
      props: { id: 'id', search: 'value' },
      present: (_, { props }) => !!props.search,
      attrs: (_, { props }) => ({ type: 'search', value: props.search?.modelValue ?? '' }),
      on: {
        input: (event, { props }) => updateSearchFromInput(event, props.search),
      },
    }),
    'clear-filter-button': slot<{ selection: Pick<DataTableFiltersControl, 'applied' | 'reset'> }>({
      props: { id: 'id', selection: 'value' },
      present: (_, { props }) => props.selection.applied,
      attrs: () => ({ type: 'button' }),
      on: {
        click: (event, { props }) => {
          if (!event.defaultPrevented) props.selection.reset()
        },
      },
    }),
    sorting: slot<{ toggle: () => void }>({
      props: { id: 'id', toggle: 'action' },
      attrs: () => ({ type: 'button' }),
      on: {
        click: (event, { props }) => {
          if (!event.defaultPrevented) props.toggle()
        },
      },
    }),
    'go-to-page': slot<{
      pagination: DataTablePaginationValue | null
      visit: (url: string) => void
    }>({
      props: { id: 'id', pagination: 'value', visit: 'action' },
      present: (_, { props }) => props.pagination?.mode === 'page' && props.pagination.lastPage > 1,
      on: { submit: (event, { props }) => submitPageNumber(event, props.pagination, props.visit) },
    }),
    'page-input': slot<{ pagination: DataTablePaginationValue | null }>({
      props: { id: 'id', pagination: 'value' },
      present: (_, { props }) => props.pagination?.mode === 'page' && props.pagination.lastPage > 1,
      attrs: (_, { props }) => ({
        type: 'number',
        name: props.pagination?.pageName,
        required: '',
        min: '1',
        max: props.pagination?.mode === 'page' ? String(props.pagination.lastPage) : undefined,
        step: '1',
      }),
    }),
    'page-button': slot<{
      target: string | null
      unavailable: boolean
      visit: (url: string) => void
    }>({
      // Each mounted button needs its own part so clicks read its own destination.
      props: {
        id: 'id',
        target: 'value',
        unavailable: 'boolean',
        visit: 'action',
      },
      attrs: (_, { props }) => ({
        type: 'button',
        disabled: props.unavailable ? '' : undefined,
        'aria-disabled': String(props.unavailable),
        'data-disabled': props.unavailable ? '' : undefined,
      }),
      on: {
        click: (event, { props }) => {
          if (event.defaultPrevented) return
          event.preventDefault()
          if (!props.unavailable && props.target) props.visit(props.target)
        },
      },
    }),
  }),
})
