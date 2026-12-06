import { useId, useState } from 'react'
import { Popover, PopoverContent, PopoverTitle, PopoverTrigger } from '@ui-sdk/react/popover'
import {
  DataTablePagination as Pagination,
  DataTableGoToPage,
  DataTablePaginationInput,
  DataTablePaginationFirst,
  DataTablePaginationLast,
  DataTablePaginationStatus,
  DataTablePaginationPrevious,
  DataTablePaginationNext,
  DataTablePerPage,
} from '@merq/datatable/react'

export default function DataTablePagination() {
  const formId = useId()
  const [open, setOpen] = useState(false)

  return (
    <Pagination
      aria-label="Table pagination"
      className="mt-4 flex flex-wrap items-center justify-between gap-4 text-sm"
    >
      <DataTablePaginationStatus>
        {({ from, to, total }) => (
          <p>
            {from ?? 0}–{to ?? 0} of {total} rows
          </p>
        )}
      </DataTablePaginationStatus>
      <div className="flex flex-wrap items-center gap-4">
        <DataTablePerPage>
          {({ modelValue, options, update }) => (
            <label className="flex items-center gap-2">
              Rows per page
              <select
                aria-label="Rows per page"
                className="rounded-md border border-gray-300 px-2 py-1.5"
                value={modelValue}
                onChange={(event) => update(Number(event.target.value))}
              >
                {options.map((option) => (
                  <option key={option} value={option}>
                    {option}
                  </option>
                ))}
              </select>
            </label>
          )}
        </DataTablePerPage>
        <DataTablePaginationStatus>
          {({ currentPage, lastPage }) => (
            <span>
              Page {currentPage} of {lastPage}
            </span>
          )}
        </DataTablePaginationStatus>
        <DataTablePaginationFirst className="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40">
          First
        </DataTablePaginationFirst>
        <DataTablePaginationPrevious className="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40">
          Previous
        </DataTablePaginationPrevious>
        <DataTablePaginationNext className="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40">
          Next
        </DataTablePaginationNext>
        <DataTablePaginationLast className="rounded-md border border-gray-300 px-3 py-1.5 disabled:opacity-40">
          Last
        </DataTablePaginationLast>
        <DataTableGoToPage id={formId} onSubmit={() => setOpen(false)}>
          <Popover open={open} onOpenChange={setOpen} presentation="popover">
            <PopoverTrigger type="button" className="rounded-md border border-gray-300 px-3 py-1.5">
              Go to
            </PopoverTrigger>
            <PopoverContent
              align="end"
              sideOffset={6}
              collisionPadding={8}
              initialFocus="input"
              className="z-50 grid gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
            >
              <PopoverTitle className="font-semibold">Go to page</PopoverTitle>
              <div className="flex items-center gap-2">
                <DataTablePaginationInput
                  form={formId}
                  aria-label="Page number"
                  className="w-20 rounded-md border border-gray-300 px-2 py-1.5"
                />
                <button
                  form={formId}
                  type="submit"
                  className="rounded-md border border-gray-300 px-3 py-1.5"
                >
                  Go
                </button>
              </div>
            </PopoverContent>
          </Popover>
        </DataTableGoToPage>
      </div>
    </Pagination>
  )
}
