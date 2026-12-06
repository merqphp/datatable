import type { PartProps } from '@ui-sdk/react/primitive'
import { useDataTableContext } from './context'
import { parts } from './parts'

export function DataTableGoToPage(props: PartProps<'form'>) {
  const { pagination, visit } = useDataTableContext()
  return <parts.GoToPage {...props} pagination={pagination} visit={visit} />
}

export function DataTablePaginationInput(props: PartProps<'input'>) {
  const { pagination } = useDataTableContext()
  return <parts.PageInput {...props} pagination={pagination} />
}
