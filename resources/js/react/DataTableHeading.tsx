import type { PartProps } from '@ui-sdk/react/primitive'
import type { DataTableColumn } from '../shared'
import { ariaSort } from '../shared/sorting'
import { parts } from './parts'
import type { DataTableHeadingProps } from './types'

export function DataTableHeading({ column, children, render, ...props }: DataTableHeadingProps) {
  return (
    <parts.Heading aria-sort={ariaSort(column)} {...props} render={render}>
      {typeof children === 'function'
        ? children({ column })
        : children === undefined
          ? column.title
          : children}
    </parts.Heading>
  )
}

export function DataTableColumnResizeHandle({
  column,
  ...props
}: PartProps<'span'> & { column: DataTableColumn }) {
  return <parts.ColumnResizeHandle {...props} handle={column.resize} />
}

export function DataTableColumnReorderHandle({
  column,
  ...props
}: PartProps<'span'> & { column: DataTableColumn }) {
  return <parts.ColumnReorderHandle {...props} handle={column.reorder} />
}
