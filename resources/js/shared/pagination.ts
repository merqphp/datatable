import type { DataTablePaginationValue } from './types'

export type PageDestination = 'firstPageUrl' | 'prevPageUrl' | 'nextPageUrl' | 'lastPageUrl'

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
