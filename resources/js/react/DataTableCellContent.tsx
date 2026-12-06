import { useContext } from 'react'
import { resolveComponent } from '../shared/components'
import { DataTableComponentsContext } from './components'
import type { DataTableCellContentProps } from './types'

export function DataTableCellContent({ cell }: DataTableCellContentProps) {
  const components = useContext(DataTableComponentsContext)

  const Component = resolveComponent(components, cell.component)

  return <Component {...cell.props} />
}
