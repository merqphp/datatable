import { Link } from '@inertiajs/react'
import { useContext } from 'react'
import { resolveComponent } from '../shared/components'
import { DataTableComponentsContext } from './components'
import type { DataTableCellContentProps } from './types'

export function DataTableCellContent({ cell }: DataTableCellContentProps) {
  const components = useContext(DataTableComponentsContext)

  const Component = resolveComponent(components, cell.component)

  const content = <Component {...cell.props} />
  if (!cell.link) return content

  const Anchor = cell.link.external ? 'a' : Link
  return <Anchor href={cell.link.href}>{content}</Anchor>
}
