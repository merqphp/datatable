import { useDataTableSelection, type DataTableColumnValue } from '@merq/datatable/react'
import DataTableSelectionMenu from './DataTableSelectionMenu'
import DataTableHeading from './DataTableHeading'

export default function DataTableHeader({ columns }: { columns: DataTableColumnValue[] }) {
  const selection = useDataTableSelection()
  return (
    <thead>
      <tr>
        {selection.enabled && (
          <th scope="col" className="px-3 text-left">
            <DataTableSelectionMenu />
          </th>
        )}
        {columns.map((column) => (
          <DataTableHeading key={column.id} column={column} />
        ))}
      </tr>
    </thead>
  )
}
