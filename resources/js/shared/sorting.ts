import type { DataTableColumnValue, SortDirection } from './types'

/**
 * Describe the active column order to assistive technology.
 */
export function ariaSort(column: DataTableColumnValue) {
  switch (column.sorting?.direction) {
    case 'asc':
      return 'ascending'
    case 'desc':
      return 'descending'
  }
}

/**
 * Resolve a click against the latest edits, including a previous click awaiting its response.
 */
export function nextSort(
  id: string,
  sorting: NonNullable<DataTableColumnValue['sorting']>,
  draft: Record<string, unknown>,
) {
  /**
   * Query fields and default direction for this column.
   */
  const { columnField, directionField, defaultDirection } = sorting

  /**
   * Current direction, including edits awaiting an Inertia response.
   */
  let direction = sorting.direction
  if (Object.hasOwn(draft, columnField)) {
    direction = draft[columnField] === null ? defaultDirection : null
    if (draft[columnField] === id) {
      direction = draft[directionField] === 'desc' ? 'desc' : 'asc'
    }
  }

  /**
   * Direction selected by the next click.
   */
  let next: SortDirection | null = 'asc'
  if (direction === 'asc') next = 'desc'
  if (direction === 'desc' && defaultDirection !== 'desc') next = null

  /**
   * Whether the URL can use the default ordering.
   */
  const clear = next === null || next === defaultDirection
  return { [columnField]: clear ? null : id, [directionField]: clear ? null : next }
}
