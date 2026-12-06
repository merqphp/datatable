import { useDataTableSelection } from '@merq/datatable/react'
import {
  Popover,
  PopoverClose,
  PopoverContent,
  PopoverTitle,
  PopoverTrigger,
} from '@ui-sdk/react/popover'

export default function DataTableSelectionMenu() {
  const selection = useDataTableSelection()
  const state = selection.allSelected
    ? 'All selected'
    : selection.hasSelection
      ? 'Partially selected'
      : 'None selected'

  return (
    <Popover presentation="popover">
      <PopoverTrigger
        type="button"
        aria-label={`Row selection. ${state}`}
        className="inline-flex min-h-8 items-center gap-1 rounded pr-1 hover:bg-slate-100"
      >
        <span
          aria-hidden="true"
          className="selection-checkbox"
          data-state={
            selection.allSelected ? 'checked' : selection.hasSelection ? 'mixed' : 'unchecked'
          }
        />
        <span aria-hidden="true" className="text-xs text-slate-600">
          ▾
        </span>
      </PopoverTrigger>
      <PopoverContent
        align="start"
        sideOffset={4}
        collisionPadding={8}
        initialFocus="button"
        className="z-50 grid min-w-36 rounded-md border border-slate-200 bg-white p-1 text-sm text-slate-900 shadow-lg"
      >
        <PopoverTitle className="sr-only">Row selection</PopoverTitle>
        <PopoverClose
          type="button"
          className="rounded px-3 py-2 text-left hover:bg-slate-100"
          onClick={selection.selectAll}
        >
          Select all
        </PopoverClose>
        <PopoverClose
          type="button"
          className="rounded px-3 py-2 text-left hover:bg-slate-100 disabled:opacity-40"
          disabled={!selection.availableCount}
          onClick={selection.selectPage}
        >
          Select visible
        </PopoverClose>
        {selection.hasSelection && (
          <PopoverClose
            type="button"
            className="rounded px-3 py-2 text-left hover:bg-slate-100"
            onClick={selection.clear}
          >
            Clear selection
          </PopoverClose>
        )}
      </PopoverContent>
    </Popover>
  )
}
