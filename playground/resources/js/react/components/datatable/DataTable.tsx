import { DataTableRoot, type DataTableRootProps, type DataTableValue } from '@merq/datatable/react'
import type { ComponentProps } from 'react'
import DataTableToolbar from './DataTableToolbar'
import DataTableHeader from './DataTableHeader'
import DataTableRow from './DataTableRow'
import DataTableFooter from './DataTableFooter'
import DataTableEmptyState from './DataTableEmptyState'
import DataTablePagination from './DataTablePagination'

interface DataTableProps<ResourceValue> extends Omit<ComponentProps<'table'>, 'children'> {
  table: DataTableValue<ResourceValue>

  defaultSelection?: DataTableRootProps['defaultSelection']
  reloadOnly?: string[]
}

export default function DataTable<ResourceValue = unknown>({
  table,
  className,
  defaultSelection,
  reloadOnly,
  ...props
}: DataTableProps<ResourceValue>) {
  return (
    <DataTableRoot table={table} defaultSelection={defaultSelection} reloadOnly={reloadOnly}>
      {({ columns, rows }) => (
        <>
          <DataTableToolbar />
          <div className="overflow-x-auto">
            <table
              className={`w-full border-collapse text-left text-sm ${className ?? ''}`}
              {...props}
            >
              <DataTableHeader columns={columns} />
              <tbody>
                {rows.map((row) => (
                  <DataTableRow key={row.key} row={row} />
                ))}
              </tbody>
              <DataTableFooter />
            </table>
          </div>
          <DataTableEmptyState />
          <DataTablePagination />
        </>
      )}
    </DataTableRoot>
  )
}
