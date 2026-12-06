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

/**
 * Show a filter widget in a popover.
 */
export default function FilterPopover({
  filter,
  children,
}: {
  filter: DataTableFilterControl
  children: ReactNode
}) {
  /**
   * Selection summary shown beside the filter title.
   */
  const summary = filterSummary(filter)
  return (
    <Popover presentation="popover">
      <PopoverTrigger
        className="inline-flex min-h-8 max-w-full items-center gap-2 rounded-md border border-dashed border-slate-400 bg-white px-2.5 text-sm font-medium hover:bg-slate-50"
        data-filter={filter.name}
      >
        <span
          className="inline-flex size-4 shrink-0 items-center justify-center rounded-full border border-current text-sm leading-none text-slate-500"
          aria-hidden="true"
        >
          +
        </span>
        {filter.title}
        {summary && (
          <span className="truncate rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-700">
            {summary}
          </span>
        )}
      </PopoverTrigger>
      <PopoverContent
        className="z-50 grid w-64 max-w-[calc(100vw-1rem)] gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
        align="start"
        sideOffset={6}
        collisionPadding={8}
      >
        <PopoverTitle className="font-semibold">{filter.title}</PopoverTitle>
        {children}
        {summary && (
          <PopoverClose
            className="border-t border-slate-200 pt-2 text-sm text-slate-600 hover:text-slate-950"
            onClick={filter.clear}
          >
            Clear selection
          </PopoverClose>
        )}
      </PopoverContent>
    </Popover>
  )
}
