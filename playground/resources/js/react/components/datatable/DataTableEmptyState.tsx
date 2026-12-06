import {
  DataTableClearFilterButton,
  DataTableEmptyResults,
  DataTableEmptyTable,
} from '@merq/datatable/react'

export default function DataTableEmptyState() {
  return (
    <div role="status" className="text-center text-sm text-gray-600">
      <DataTableEmptyTable>
        <p className="py-6">No records yet.</p>
      </DataTableEmptyTable>
      <DataTableEmptyResults>
        <div className="space-y-2 py-6">
          <p>No matching records.</p>
          <DataTableClearFilterButton
            includeSearch
            className="rounded px-2 py-1 font-medium text-gray-900 underline hover:bg-gray-100"
          >
            Clear search and filters
          </DataTableClearFilterButton>
        </div>
      </DataTableEmptyResults>
    </div>
  )
}
