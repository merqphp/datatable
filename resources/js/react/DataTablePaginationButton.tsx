import { paginationButtonState, type PageDestination } from '../shared/pagination'
import { parts } from './parts'
import { useDataTableContext } from './context'
import type { DataTablePaginationButtonProps } from './types'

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
  if (!state) return null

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

export function DataTablePaginationPrevious(props: DataTablePaginationButtonProps) {
  return <DataTablePaginationButton {...props} destination="prevPageUrl" />
}

export function DataTablePaginationNext(props: DataTablePaginationButtonProps) {
  return <DataTablePaginationButton {...props} destination="nextPageUrl" />
}

export function DataTablePaginationFirst(props: DataTablePaginationButtonProps) {
  return <DataTablePaginationButton {...props} destination="firstPageUrl" />
}

export function DataTablePaginationLast(props: DataTablePaginationButtonProps) {
  return <DataTablePaginationButton {...props} destination="lastPageUrl" />
}
