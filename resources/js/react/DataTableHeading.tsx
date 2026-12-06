import { ariaSort } from '../shared/sorting'
import { parts } from './parts'
import type { DataTableHeadingProps } from './types'

/**
 * Render a column heading with optional custom content.
 */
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
