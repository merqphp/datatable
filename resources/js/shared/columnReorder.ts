import type { DataTableColumnValue } from './types'

const headingSelector = 'th, [role="columnheader"]'

export function columnReorderHandle(
  column: DataTableColumnValue,
  order: string[],
  setOrder: (order: string[]) => void,
  busy: boolean,
) {
  const index = order.indexOf(column.id)
  const disabled = busy || order.length < 2

  function move(to: number) {
    if (disabled || to < 0 || to >= order.length || to === index) return
    const next = [...order]
    next.splice(index, 1)
    next.splice(to, 0, column.id)
    setOrder(next)
  }

  return {
    attrs: {
      role: 'slider',
      tabIndex: disabled ? -1 : 0,
      'aria-label': `Move ${column.title}`,
      'aria-valuemin': 1,
      'aria-valuemax': order.length,
      'aria-valuenow': index + 1,
      'aria-valuetext': `Position ${index + 1} of ${order.length}`,
      'aria-disabled': disabled,
      'data-column-reorder': column.id,
    },
    keydown(event: KeyboardEvent) {
      if (disabled || event.defaultPrevented) return
      const targets: Record<string, number> = {
        ArrowLeft: index - 1,
        ArrowRight: index + 1,
        Home: 0,
        End: order.length - 1,
      }
      const to = targets[event.key]
      if (typeof to !== 'number') return
      event.preventDefault()
      move(to)
    },
    start(event: PointerEvent) {
      if (disabled || event.defaultPrevented || !event.isPrimary || event.button !== 0) return
      const handle = (event.target as Element).closest<HTMLElement>('[data-column-reorder]')
      const source = handle?.closest(headingSelector)
      if (!handle || !source) return

      trackDrag(event.pointerId, handle, source, order, index, move)
    },
  }
}

function trackDrag(
  pointer: number,
  handle: HTMLElement,
  source: Element,
  order: string[],
  index: number,
  move: (to: number) => void,
) {
  const doc = handle.ownerDocument
  const listeners = new AbortController()
  const options = { signal: listeners.signal }
  let target: Element | null = null

  function preview(event: PointerEvent) {
    target?.removeAttribute('data-column-drop')
    target = doc.elementFromPoint(event.clientX, event.clientY)?.closest(headingSelector) ?? null
    if (!target || target === source || target.parentElement !== source.parentElement) return -1
    const id = target.querySelector<HTMLElement>('[data-column-reorder]')?.dataset.columnReorder
    const to = id === undefined ? -1 : order.indexOf(id)
    if (to >= 0) target.setAttribute('data-column-drop', to < index ? 'before' : 'after')
    return to
  }

  let viewport = source.parentElement
  while (
    viewport &&
    !(
      viewport.scrollWidth > viewport.clientWidth &&
      /^(auto|scroll)$/.test(getComputedStyle(viewport).overflowX)
    )
  ) {
    viewport = viewport.parentElement
  }
  let frame = 0
  function autoScroll(event: PointerEvent) {
    if (!viewport) return
    const { left, right, top, bottom } = viewport.getBoundingClientRect()
    if (
      event.clientY < top ||
      event.clientY > bottom ||
      event.clientX < left ||
      event.clientX > right
    )
      return
    const step = event.clientX > right - 28 ? 10 : event.clientX < left + 28 ? -10 : 0
    const previous = viewport.scrollLeft
    viewport.scrollLeft += step
    if (viewport.scrollLeft !== previous) {
      preview(event)
      frame = requestAnimationFrame(() => autoScroll(event))
    }
  }

  function cancel() {
    listeners.abort()
    cancelAnimationFrame(frame)
    target?.removeAttribute('data-column-drop')
    handle.removeAttribute('data-dragging')
    if (handle.hasPointerCapture(pointer)) handle.releasePointerCapture(pointer)
  }

  handle.focus({ preventScroll: true })
  handle.setPointerCapture(pointer)
  handle.setAttribute('data-dragging', '')
  handle.addEventListener(
    'pointermove',
    (event) => {
      if (event.pointerId !== pointer) return
      preview(event)
      cancelAnimationFrame(frame)
      frame = requestAnimationFrame(() => autoScroll(event))
    },
    options,
  )
  handle.addEventListener(
    'pointerup',
    (event) => {
      if (event.pointerId !== pointer) return
      const to = preview(event)
      cancel()
      move(to)
    },
    options,
  )
  doc.addEventListener(
    'lostpointercapture',
    (event) => {
      if (event.pointerId === pointer && (event.target === handle || !handle.isConnected)) cancel()
    },
    options,
  )
  handle.addEventListener(
    'pointercancel',
    (event) => {
      if (event.pointerId === pointer) cancel()
    },
    options,
  )
  doc.addEventListener(
    'keydown',
    (event) => {
      if (event.key === 'Escape') cancel()
    },
    options,
  )
  doc.defaultView?.addEventListener('blur', cancel, options)
}
