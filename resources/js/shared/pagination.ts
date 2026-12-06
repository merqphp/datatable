import type { DataTablePaginationValue } from './types'

export type PageDestination = 'firstPageUrl' | 'prevPageUrl' | 'nextPageUrl' | 'lastPageUrl'

// A partial reload can leave another table's pagination links on the previous query string.
export function paginationUrl(
  href: string,
  currentUrl: string,
  pagination: DataTablePaginationValue,
) {
  const target = new URL(href)
  const current = new URL(currentUrl, target)
  if (current.origin !== target.origin || current.pathname !== target.pathname) return href
  for (const name of [pagination.pageName, pagination.perPageName]) {
    const value = target.searchParams.get(name)
    if (value !== null) current.searchParams.set(name, value)
  }
  return current.href
}

export function paginationForUrl(pagination: DataTablePaginationValue | null, currentUrl: string) {
  if (!pagination) return null
  const result = { ...pagination }
  for (const destination of [
    'firstPageUrl',
    'prevPageUrl',
    'nextPageUrl',
    'lastPageUrl',
  ] as const) {
    const href = pagination[destination]
    if (href) result[destination] = paginationUrl(href, currentUrl, pagination)
  }
  return result
}

export function paginationButtonState(
  pagination: DataTablePaginationValue,
  destination: PageDestination,
  disabled = false,
) {
  const href = pagination[destination]
  if (href === undefined) return null
  return { pagination, href, disabled: disabled || !href }
}

export function submitPageNumber(
  event: Event,
  pagination: DataTablePaginationValue | null,
  visit: (url: string) => void,
) {
  if (event.defaultPrevented) return
  event.preventDefault()

  const form = event.target
  if (!(form instanceof HTMLFormElement) || pagination?.mode !== 'page') return
  const input = form.elements.namedItem(pagination.pageName)
  if (!(input instanceof HTMLInputElement)) return

  const page = input.valueAsNumber
  if (!Number.isSafeInteger(page) || page < 1 || page > pagination.lastPage) return
  input.value = ''

  const base = pagination.firstPageUrl ?? pagination.lastPageUrl
  if (!base || page === pagination.currentPage) return
  const url = new URL(base)
  url.searchParams.set(pagination.pageName, String(page))
  visit(url.href)
}
