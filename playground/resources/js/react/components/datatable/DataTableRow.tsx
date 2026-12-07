import DataTableActions from './DataTableActions'
import {
  useDataTableCommands,
  useDataTableSelection,
  DataTableRow as Row,
  DataTableSelectionCheckbox,
  type DataTableRowValue,
} from '@merq/datatable/react'
import DataTableCell from './DataTableCell'

export default function DataTableRow({ row }: { row: DataTableRowValue }) {
  const selection = useDataTableSelection()
  const commands = useDataTableCommands()
  return (
    <Row
      row={row}
      className="border-b border-gray-200 data-[highlight=inactive]:bg-slate-50 data-[highlight=inactive]:text-slate-600"
    >
      {({ cells }) => (
        <>
          {selection.enabled && (
            <td className="px-3">
              <DataTableSelectionCheckbox row={row} className="selection-checkbox" />
            </td>
          )}
          {cells.map((cell) => (
            <DataTableCell key={cell.column} cell={cell} />
          ))}
          {commands.hasRowActions && (
            <td className="px-3">
              <DataTableActions actions={commands.actions(row)} />
            </td>
          )}
        </>
      )}
    </Row>
  )
}
