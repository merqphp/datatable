import type { ColumnSizingState, Updater, columnResizingState } from '@tanstack/react-table'
import type { DataTableColumn, DataTableColumnValue, DataTableLayoutEntry } from './types'

export function columnSizeLimits({ sizing }: DataTableColumnValue) {
  if (sizing?.fixed !== undefined) return { minSize: sizing.fixed, maxSize: sizing.fixed }
  const minSize = sizing?.min ?? Math.min(40, sizing?.max ?? 40, sizing?.default ?? 40)
  const maxSize =
    sizing?.max ?? (sizing?.grow ? 2147483647 : Math.max(2000, minSize, sizing?.default ?? 0))
  return { minSize, maxSize }
}

export function clampColumnWidth(
  width: number,
  { minSize, maxSize }: ReturnType<typeof columnSizeLimits>,
) {
  return Math.min(maxSize, Math.max(minSize, Math.round(width)))
}

export function columnSizes(
  columns: DataTableColumnValue[],
  saved: DataTableLayoutEntry[],
  availableWidth = 0,
) {
  const entries = new Map(saved.map((entry) => [entry.id, entry]))
  const sizes = new Map<string, number>()
  let remaining = Math.floor(availableWidth)
  let growing: { id: string; max: number }[] = []
  for (const column of columns) {
    const limits = columnSizeLimits(column)
    const entry = entries.get(column.id)
    const size = clampColumnWidth(
      entry?.width ?? column.sizing?.default ?? (column.sizing?.grow ? limits.minSize : 150),
      limits,
    )
    sizes.set(column.id, size)
    if (entry?.visible === false) continue
    remaining -= size
    if (column.sizing?.grow && entry?.width == null && size < limits.maxSize) {
      growing.push({ id: column.id, max: limits.maxSize })
    }
  }

  while (remaining > 0 && growing.length) {
    const share = Math.floor(remaining / growing.length)
    const extra = remaining % growing.length
    growing = growing.filter(({ id, max }, index) => {
      const current = sizes.get(id)!
      const increase = Math.min(max - current, share + (index < extra ? 1 : 0))
      sizes.set(id, current + increase)
      remaining -= increase
      return current + increase < max
    })
  }
  return sizes
}

interface ResizableHeader {
  getSize(): number
  getResizeHandler(): (event: unknown) => void
  table: { setColumnSizing: (update: Updater<ColumnSizingState>) => void }
}

export function resizableColumn(
  column: DataTableColumnValue,
  header: ResizableHeader,
  drag: columnResizingState,
  busy: boolean,
): DataTableColumn {
  const size = header.getSize()
  const limits = columnSizeLimits(column)
  if (limits.minSize === limits.maxSize) return { ...column, width: size }
  const dragging = drag.isResizingColumn === column.id
  const width = dragging ? clampColumnWidth(size + (drag.deltaOffset ?? 0), limits) : size
  const start = header.getResizeHandler()
  return {
    ...column,
    width,
    resize: {
      attrs: {
        role: 'separator',
        tabIndex: busy ? -1 : 0,
        'aria-label': `Resize ${column.title}`,
        'aria-orientation': 'vertical',
        'aria-valuemin': limits.minSize,
        'aria-valuemax': limits.maxSize,
        'aria-valuenow': width,
        'aria-disabled': busy,
        'data-resizing': dragging ? '' : undefined,
      },
      start(event: Event) {
        if (busy || event.defaultPrevented || ('button' in event && event.button !== 0)) return
        start(event)
      },
      keydown(event: KeyboardEvent) {
        if (busy || event.defaultPrevented) return
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return
        event.preventDefault()
        const step = event.key === 'ArrowRight' ? 10 : -10
        header.table.setColumnSizing((old) => ({
          ...old,
          [column.id]: clampColumnWidth(size + step, limits),
        }))
      },
    },
  }
}
