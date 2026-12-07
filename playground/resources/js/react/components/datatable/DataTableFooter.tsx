import {
  useDataTableCommands,
  useDataTableSelection,
  DataTableFooter as Footer,
  DataTableFooterCell,
} from '@merq/datatable/react'

export default function DataTableFooter() {
  const selection = useDataTableSelection()
  const commands = useDataTableCommands()
  return (
    <Footer className="border-t border-gray-300 bg-gray-50 font-semibold">
      {({ columns }) => (
        <tr>
          {selection.enabled && <td />}
          {columns.map((column) => (
            <DataTableFooterCell key={column.id} column={column} className="px-3 py-2" />
          ))}
          {commands.hasRowActions && <td />}
        </tr>
      )}
    </Footer>
  )
}
