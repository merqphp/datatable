import { availableDataWidth, observeWidth, tableStyle } from '../../../tableWidth'
import { DataTableRoot, type DataTableRootProps, type DataTableValue } from '@merq/datatable/react'
import { useCallback, useState, type ComponentProps } from 'react'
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
  style,
  ...rest
}: DataTableProps<ResourceValue>) {
  const [width, setWidth] = useState(0)
  const viewport = useCallback((element: HTMLDivElement | null) => {
    if (element) return observeWidth(element, setWidth)
  }, [])
  return (
    <DataTableRoot
      table={table}
      availableWidth={availableDataWidth(width, table)}
      defaultSelection={defaultSelection}
      reloadOnly={reloadOnly}
    >
      {({ columns, rows, selection, hasRowActions }) => (
        <>
          <DataTableToolbar />
          <div ref={viewport} className="overflow-x-auto">
            <table
              className={`w-full border-collapse text-left text-sm ${className ?? ''}`}
              style={{ ...tableStyle(columns, selection.enabled, hasRowActions), ...style }}
              {...rest}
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
