import DataTableSettings from './DataTableSettings'
import DataTableActions from './DataTableActions'
import {
  useDataTableCommands,
  DataTableClearFilterButton,
  DataTableFilter,
  DataTableFilters,
  DataTableSearchInput,
} from '@merq/datatable/react'

import FilterPopover from './filters/FilterPopover'

export default function DataTableToolbar() {
  const commands = useDataTableCommands()
  return (
    <div className="mb-4 flex flex-wrap items-center gap-2 text-sm">
      <DataTableSearchInput
        aria-label="Search"
        placeholder="Search…"
        className="rounded-md border border-gray-300 px-2 py-1.5"
      />
      <DataTableFilters>
        {({ filters }) =>
          filters.map((filter) => (
            <FilterPopover key={filter.name} filter={filter}>
              <DataTableFilter filter={filter} />
            </FilterPopover>
          ))
        }
      </DataTableFilters>
      <DataTableClearFilterButton className="rounded px-2 py-1 text-sm text-slate-600 hover:bg-slate-50">
        Clear filters
      </DataTableClearFilterButton>
      {commands.layout && <DataTableSettings layout={commands.layout} />}
      <DataTableActions actions={commands.actions()} />
      {commands.error && <span role="alert">{commands.error}</span>}
    </div>
  )
}
