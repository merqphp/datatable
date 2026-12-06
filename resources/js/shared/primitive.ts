import { updateSearchFromInput } from './filter'
import { definePrimitive } from '@ui-sdk/core'
import type {
  DataTableFiltersControl,
  DataTablePaginationValue,
  DataTableSearchControl,
} from './types'

export type PageDestination = 'prevPageUrl' | 'nextPageUrl'

/**
 * Resolve the destination and availability of a pagination button.
 */
export function paginationButtonState(
  pagination: DataTablePaginationValue,
  destination: PageDestination,
  disabled = false,
) {
  const href = pagination[destination]
  return { pagination, href, disabled: disabled || !href }
}

/**
 * Default HTML elements for the table parts.
 */
export const tableElements = {
  heading: 'th',
  row: 'tr',
  cell: 'td',
  pagination: 'nav',
  'page-button': 'button',
  sorting: 'button',
  'search-input': 'input',
  'clear-filter-button': 'button',
} as const

/**
 * Define the attributes and interactions shared by the UI SDK adapters.
 */
export const tablePrimitive = definePrimitive({
  name: 'data-table',
  state: () => ({}),
  api: () => ({}),
  slots: (slot) => ({
    heading: slot({ attrs: () => ({ scope: 'col' }) }),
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
    'clear-filter-button': slot<{ selection: DataTableFiltersControl }>({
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
    'page-button': slot<{
      target: string | null
      unavailable: boolean
      visit: (url: string) => void
    }>({
      // Each mounted button needs its own part so clicks read its own destination.
      props: { id: 'id', target: 'value', unavailable: 'boolean', visit: 'action' },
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
