import type { DataTableColumnValue, DataTableValue } from '@merq/datatable/react'

function utilityWidth(selectable: boolean, actions: boolean) {
  return (selectable ? 48 : 0) + (actions ? 120 : 0)
}

export function observeWidth(element: HTMLElement, update: (width: number) => void) {
  let frame = 0
  const observer = new ResizeObserver(([entry]) => {
    if (!entry) return
    cancelAnimationFrame(frame)
    frame = requestAnimationFrame(() => update(entry.contentRect.width))
  })
  observer.observe(element)
  return () => {
    observer.disconnect()
    cancelAnimationFrame(frame)
  }
}

export function availableDataWidth(containerWidth: number, table: DataTableValue) {
  return Math.max(
    0,
    containerWidth -
      utilityWidth(
        !!table.selectable,
        table.rows.some((row) => row.actions?.length),
      ),
  )
}

export function tableStyle(columns: DataTableColumnValue[], selectable: boolean, actions: boolean) {
  if (!columns.some((column) => column.width !== undefined)) return undefined
  const width = columns.reduce(
    (width, column) => width + (column.width ?? 150),
    utilityWidth(selectable, actions),
  )
  return { width: width + 'px', tableLayout: 'fixed' as const }
}
