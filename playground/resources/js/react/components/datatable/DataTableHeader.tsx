import type { DataTableColumnValue } from '@merq/datatable/react'
import DataTableHeading from './DataTableHeading'

export default function DataTableHeader({ columns }: { columns: DataTableColumnValue[] }) {
  return (
    <thead>
      <tr>
        {columns.map((column) => (
          <DataTableHeading key={column.id} column={column} />
        ))}
      </tr>
    </thead>
  )
}
