import type { DataTableLayoutEntry } from './types'

const changeEvent = 'merq:datatable-layout'

export function parseBrowserLayout(raw: string | null): DataTableLayoutEntry[] {
  if (!raw) return []
  try {
    const entries: unknown = JSON.parse(raw)
    if (!Array.isArray(entries)) return []
    return validEntries(entries)
  } catch {
    return []
  }
}

function validEntries(entries: unknown[]): DataTableLayoutEntry[] {
  const ids = new Set<string>()
  return entries.filter((entry): entry is DataTableLayoutEntry => {
    if (
      typeof entry !== 'object' ||
      !entry ||
      !('id' in entry) ||
      !('visible' in entry) ||
      !('width' in entry)
    )
      return false
    if (typeof entry.id !== 'string' || typeof entry.visible !== 'boolean' || ids.has(entry.id))
      return false
    if (
      entry.width !== null &&
      !(
        typeof entry.width === 'number' &&
        Number.isInteger(entry.width) &&
        entry.width >= 1 &&
        entry.width <= 2147483647
      )
    )
      return false
    ids.add(entry.id)
    return true
  })
}

function storageKey(scope: string) {
  return 'merq:datatable:layout:v1:' + scope
}

export function browserLayout(scope?: string) {
  const key = scope && storageKey(scope)
  return {
    snapshot() {
      if (!key) return null
      try {
        return window.localStorage.getItem(key)
      } catch {
        return null
      }
    },
    subscribe(notify: () => void) {
      if (!key) return () => {}
      function storage(event: StorageEvent) {
        if (event.key === key || event.key === null) notify()
      }
      function local(event: Event) {
        if ((event as CustomEvent<string>).detail === key) notify()
      }
      window.addEventListener('storage', storage)
      window.addEventListener(changeEvent, local)
      return () => {
        window.removeEventListener('storage', storage)
        window.removeEventListener(changeEvent, local)
      }
    },
  }
}

// Keep temporarily unavailable columns in their slots when reordering the editable columns.
export function mergeLayout(previous: DataTableLayoutEntry[], edited: DataTableLayoutEntry[]) {
  const ids = new Set(edited.map((entry) => entry.id))
  let index = 0
  const merged = previous.map((entry) => (ids.has(entry.id) ? edited[index++]! : entry))
  return [...merged, ...edited.slice(index)]
}

export function writeBrowserLayout(scope: string, entries: DataTableLayoutEntry[]) {
  const key = storageKey(scope)
  if (entries.length === 0) {
    window.localStorage.removeItem(key)
  } else {
    if (validEntries(entries).length !== entries.length)
      throw new RangeError('Invalid column layout')
    const previous = parseBrowserLayout(window.localStorage.getItem(key))
    window.localStorage.setItem(key, JSON.stringify(mergeLayout(previous, entries)))
  }
  window.dispatchEvent(new CustomEvent(changeEvent, { detail: key }))
}
