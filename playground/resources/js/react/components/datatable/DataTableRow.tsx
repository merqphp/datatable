import { DataTableRow as Row, type DataTableRowValue } from '@merq/datatable/react'
import DataTableCell from './DataTableCell'

export default function DataTableRow({ row }: { row: DataTableRowValue }) {
  return (
    <Row row={row} className="border-b border-gray-200">
      {({ cells }) => cells.map((cell) => <DataTableCell key={cell.column} cell={cell} />)}
    </Row>
  )
}
