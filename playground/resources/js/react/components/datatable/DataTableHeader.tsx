import {
  useDataTableCommands,
  useDataTableSelection,
  type DataTableColumnValue,
} from '@merq/datatable/react'
import DataTableSelectionMenu from './DataTableSelectionMenu'
import DataTableHeading from './DataTableHeading'

export default function DataTableHeader({ columns }: { columns: DataTableColumnValue[] }) {
  const selection = useDataTableSelection()
  const commands = useDataTableCommands()
  return (
    <thead>
      <tr>
        {selection.enabled && (
          <th scope="col" className="w-12 px-3 text-left">
            <DataTableSelectionMenu />
          </th>
        )}
        {columns.map((column) => (
          <DataTableHeading key={column.id} column={column} />
        ))}
        {commands.hasRowActions && (
          <th scope="col" className="w-[120px]">
            Actions
          </th>
        )}
      </tr>
    </thead>
  )
}
