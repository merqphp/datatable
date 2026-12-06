import type { ReactNode } from 'react'
import {
  Popover,
  PopoverClose,
  PopoverContent,
  PopoverTitle,
  PopoverTrigger,
} from '@ui-sdk/react/popover'
import type { DataTableFilterControl } from '@merq/datatable/react'
import { filterSummary } from '../../../../filterPresentation'

export default function FilterPopover({
  filter,
  children,
}: {
  filter: DataTableFilterControl
  children: ReactNode
}) {
  const summary = filterSummary(filter)
  return (
    <Popover presentation="popover">
      <PopoverTrigger className="filter-trigger" data-filter={filter.name}>
        <span className="filter-plus" aria-hidden="true">
          +
        </span>
        {filter.title}
        {summary && <span className="filter-summary">{summary}</span>}
      </PopoverTrigger>
      <PopoverContent className="filter-panel" align="start" sideOffset={6} collisionPadding={8}>
        <PopoverTitle className="filter-title">{filter.title}</PopoverTitle>
        {children}
        {summary && (
          <PopoverClose className="filter-clear" onClick={filter.clear}>
            Clear selection
          </PopoverClose>
        )}
      </PopoverContent>
    </Popover>
  )
}
