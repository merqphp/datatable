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

export function DataTableSearch({
  children,
}: {
  children: (props: DataTableSearchControl) => ReactNode
}) {
  const { controls } = useDataTableContext()
  return controls.search && children(controls.search)
}

export function DataTableFilters({
  children,
}: {
  children: (props: DataTableFiltersControl) => ReactNode
}) {
  const { controls } = useDataTableContext()
  return controls.selection.filters.length ? children(controls.selection) : null
}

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

export function DataTableSearchInput(
  props: Omit<PartProps<'input'>, 'value' | 'defaultValue' | 'children'>,
) {
  const { controls } = useDataTableContext()
  return <parts.SearchInput {...props} search={controls.search} />
}

export function DataTableClearFilterButton({
  filter,
  includeSearch,
  ...props
}: PartProps<'button'> & { filter?: DataTableFilterControl; includeSearch?: boolean }) {
  const { controls } = useDataTableContext()
  return (
    <parts.ClearFilterButton
      {...props}
      selection={controls.clearFilterButton({ filter, includeSearch })}
    />
  )
}
