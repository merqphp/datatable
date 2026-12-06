import { parts } from './parts'
import type { PartProps } from '@ui-sdk/react/primitive'
import { useContext, type ReactNode } from 'react'
import type {
  DataTableFiltersControl,
  DataTableFilterControl,
  DataTableSearchControl,
} from '../shared'
import { resolveComponent } from '../shared/components'
import { useDataTableContext } from './context'
import { DataTableComponentsContext } from './components'

/**
 * Provide the search control to custom content.
 */
export function DataTableSearch({
  children,
}: {
  children: (props: DataTableSearchControl) => ReactNode
}) {
  const { controls } = useDataTableContext()
  return controls.search && children(controls.search)
}

/**
 * Provide the available filters to custom content.
 */
export function DataTableFilters({
  children,
}: {
  children: (props: DataTableFiltersControl) => ReactNode
}) {
  const { controls } = useDataTableContext()
  return controls.selection.filters.length ? children(controls.selection) : null
}

/**
 * Render a registered filter widget or custom filter content.
 */
export function DataTableFilter({
  filter,
  children,
}: {
  filter: DataTableFilterControl
  children?: (props: DataTableFilterControl) => ReactNode
}) {
  const components = useContext(DataTableComponentsContext)
  if (children) return children(filter)
  const Component = resolveComponent(components, filter.component, 'filter')
  return <Component {...filter} />
}

/**
 * Bind the input to the table search term.
 */
export function DataTableSearchInput(
  props: Omit<PartProps<'input'>, 'value' | 'defaultValue' | 'children'>,
) {
  const { controls } = useDataTableContext()
  return <parts.SearchInput {...props} search={controls.search} />
}

/**
 * Clear the active filter selection.
 */
export function DataTableClearFilterButton(props: PartProps<'button'>) {
  const { controls } = useDataTableContext()
  return <parts.ClearFilterButton {...props} selection={controls.selection} />
}
