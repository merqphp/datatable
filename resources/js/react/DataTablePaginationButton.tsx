import { paginationButtonState, type PageDestination } from '../shared/primitive'
import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTablePaginationButtonProps } from './types'

/**
 * Follow a server pagination URL through the table's Inertia navigation.
 */
function DataTablePaginationButton({
  destination,
  children,
  render,
  disabled: disabledProp,
  ...props
}: DataTablePaginationButtonProps & { destination: PageDestination }) {
  const { pagination, visit } = useDataTableContext()
  if (!pagination) return null

  const state = paginationButtonState(pagination, destination, disabledProp)
  return (
    <parts.PageButton
      {...props}
      render={render}
      target={state.href}
      unavailable={state.disabled}
      visit={visit}
    >
      {typeof children === 'function' ? children(state) : children}
    </parts.PageButton>
  )
}

/**
 * Render a control for the preceding page.
 */
export function DataTablePaginationPrevious(props: DataTablePaginationButtonProps) {
  return <DataTablePaginationButton {...props} destination="prevPageUrl" />
}

/**
 * Render a control for the following page.
 */
export function DataTablePaginationNext(props: DataTablePaginationButtonProps) {
  return <DataTablePaginationButton {...props} destination="nextPageUrl" />
}
