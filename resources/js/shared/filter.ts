import { paginationUrl } from './pagination'
import { nextSort } from './sorting'
import type { CancelToken, Router } from '@inertiajs/core'
import type {
  DataTableColumnValue,
  DataTableFilterControl,
  FilterQueryValue,
  DataTableFiltersControl,
  DataTablePaginationValue,
  DataTableRangeFilterControl,
  DataTableRangeFilterValue,
  RangeValue,
  RangeOperator,
  DataTableSearchControl,
  DataTableValue,
  SelectValue,
} from './types'

export interface FilterOptions {
  only?: string[]

  pagination: DataTablePaginationValue | null
}

type Draft = Record<string, FilterQueryValue>
const empty: Draft = {}

// Inertia visits share a page URL. Let a sibling table finish before applying a pending edit to it.
const tableVisits = new WeakMap<Router, Promise<void>>()
const startingVisit = new WeakSet<Router>()

function appendQuery(params: URLSearchParams, field: string, value: FilterQueryValue | undefined) {
  if (value == null || value === '') return
  if (Array.isArray(value)) {
    const indexed = value.some((entry) => entry !== null && typeof entry === 'object')
    value.forEach((entry, index) =>
      appendQuery(params, field + '[' + (indexed ? index : '') + ']', entry),
    )
  } else if (typeof value === 'object') {
    for (const [key, entry] of Object.entries(value))
      appendQuery(params, field + '[' + key + ']', entry)
  } else {
    params.append(field, typeof value === 'boolean' ? String(Number(value)) : String(value))
  }
}

function sameValue(a: FilterQueryValue | undefined, b: FilterQueryValue | undefined): boolean {
  if (a === b) return true
  if (!a || !b || typeof a !== 'object' || typeof b !== 'object') return false
  if (Array.isArray(a) || Array.isArray(b)) {
    return (
      Array.isArray(a) &&
      Array.isArray(b) &&
      a.length === b.length &&
      a.every((v, i) => sameValue(v, b[i]))
    )
  }
  return (
    Object.keys(a).length === Object.keys(b).length &&
    Object.keys(a).every((key) => Object.hasOwn(b, key) && sameValue(a[key], b[key]))
  )
}

export function createFilter(router: Router, getOptions: () => FilterOptions) {
  let draft = empty

  let operators = new Map<string, RangeOperator>()

  let snapshot = { draft, operators }
  let timer: ReturnType<typeof setTimeout> | undefined

  let cancelToken: CancelToken | undefined

  /**
   * Version used to ignore callbacks from a superseded visit.
   */
  let generation = 0

  const listeners = new Set<() => void>()

  function publish(value: Draft) {
    if (draft === value) return
    draft = value
    notify()
  }

  function notify() {
    snapshot = { draft, operators }
    listeners.forEach((listener) => listener())
  }

  /**
   * Keep the chosen operator while its operand is empty.
   */
  function rememberOperator(field: string, operator: RangeOperator) {
    if (operators.get(field) === operator) return
    operators = new Map(operators).set(field, operator)
    notify()
  }

  function forgetOperators() {
    if (operators.size) {
      operators = new Map()
      notify()
    }
  }

  function cancel() {
    generation++
    clearTimeout(timer)
    cancelToken?.cancel()
    cancelToken = undefined
  }

  function discard() {
    cancel()
    forgetOperators()
    publish(empty)
  }

  async function visit(url?: string) {
    cancel()
    const version = generation
    while (tableVisits.has(router)) {
      await tableVisits.get(router)
      if (version !== generation) return
    }
    const options = getOptions()
    const current = window.location.href
    const target = new URL(
      url && options.pagination ? paginationUrl(url, current, options.pagination) : current,
    )
    if (draft !== empty) {
      // Replace the complete field, including bracketed values from a previous selection.
      for (const [field, value] of Object.entries(draft)) {
        for (const key of Array.from(target.searchParams.keys())) {
          if (key === field || key.startsWith(field + '[')) target.searchParams.delete(key)
        }
        appendQuery(target.searchParams, field, value)
      }
      if (options.pagination) target.searchParams.delete(options.pagination.pageName)
    }

    let finishVisit: (() => void) | undefined
    startingVisit.add(router)
    try {
      router.get(
        target.href,
        {},
        {
          only: options.only ?? [],
          preserveState: true,
          preserveScroll: true,
          onCancelToken: (token) => {
            cancelToken = token
            tableVisits.set(
              router,
              new Promise<void>((resolve) => {
                finishVisit = resolve
              }),
            )
          },
          onFinish: () => {
            if (finishVisit) {
              tableVisits.delete(router)
              finishVisit()
            }
            if (version === generation) {
              cancelToken = undefined
              publish(empty)
            }
          },
        },
      )
    } finally {
      startingVisit.delete(router)
    }
  }

  function update(data: Draft | ((current: Draft) => Draft), delay = 50) {
    cancel()
    publish({ ...draft, ...(typeof data === 'function' ? data(draft) : data) })
    timer = setTimeout(() => visit(), delay)
  }

  function listen() {
    const off = router.on('before', () => {
      if (!startingVisit.has(router)) discard()
    })
    window.addEventListener('popstate', discard)
    return () => {
      off()
      window.removeEventListener('popstate', discard)
      discard()
    }
  }

  function subscribe(listener: () => void) {
    listeners.add(listener)
    return () => {
      listeners.delete(listener)
    }
  }

  return {
    update,
    visit,
    listen,
    subscribe,
    rememberOperator,
    forgetOperators,
    snapshot: () => snapshot,
  }
}

type FilterNavigation = ReturnType<typeof createFilter>
type FilterSnapshot = ReturnType<FilterNavigation['snapshot']>

function isInterval(operator: RangeOperator) {
  return operator === 'between' || operator === 'notBetween'
}

function changeRangeOperator(range: RangeValue, operator: RangeOperator): RangeValue {
  const previous = range.operator ?? 'between'
  if (isInterval(operator)) {
    if (isInterval(previous)) return { ...range, operator }
    if (previous === 'lt' || previous === 'lte') return { operator, to: range.value }
    if (previous === 'gt' || previous === 'gte') return { operator, from: range.value }
    return { operator, from: range.value, to: range.value }
  }
  const upper = operator === 'lt' || operator === 'lte'
  const bound = upper ? (range.to ?? range.from) : (range.from ?? range.to)
  return { operator, value: range.value ?? bound }
}

function rangeControl(
  { value, ...definition }: DataTableRangeFilterValue,
  { draft, operators }: FilterSnapshot,
  navigation: FilterNavigation,
): DataTableRangeFilterControl {
  const { field, inputType } = definition

  function read(current: Draft) {
    const range = Object.hasOwn(current, field) ? current[field] : value
    return range && typeof range === 'object' && !Array.isArray(range)
      ? (range as RangeValue)
      : null
  }
  const modelValue = read(draft)
  const operator = modelValue
    ? (modelValue.operator ?? 'between')
    : (operators.get(field) ?? 'between')

  function setOperator(next: RangeOperator) {
    navigation.rememberOperator(field, next)
    if (modelValue && next !== operator) {
      navigation.update({ [field]: changeRangeOperator(modelValue, next) })
    }
  }

  function input(bound: 'from' | 'to' | 'value'): DataTableRangeFilterControl['from'] {
    return {
      type: inputType,
      name: field + '[' + bound + ']',
      step: inputType === 'number' ? 'any' : undefined,
      value: modelValue?.[bound] ?? '',
      onInput: ({ currentTarget }) => {
        if (!(currentTarget instanceof HTMLInputElement)) return
        const text = currentTarget.value
        navigation.rememberOperator(field, operator)
        navigation.update((current) => {
          const range: RangeValue = { ...read(current) }
          if (operator !== 'between') range.operator = operator
          if (text) range[bound] = text
          else delete range[bound]
          return { [field]: range.from || range.to || range.value ? range : null }
        }, 250)
      },
    }
  }

  return {
    ...definition,
    modelValue,
    applied: [modelValue?.from, modelValue?.to, modelValue?.value].some(
      (bound) => bound != null && bound !== '',
    ),
    operator,
    setOperator,
    isInterval: isInterval(operator),
    operand: input('value'),
    from: input('from'),
    to: input('to'),
    update: (next) => navigation.update({ [field]: next }),
    clear: () => {
      navigation.rememberOperator(field, 'between')
      navigation.update({ [field]: null })
    },
  }
}

export function tableControls(
  table: DataTableValue,
  snapshot: FilterSnapshot,
  navigation: FilterNavigation,
) {
  const { draft } = snapshot
  const { update } = navigation
  const definition = table.search
  const search: DataTableSearchControl | null = definition
    ? {
        modelValue: String(draft[definition.field] ?? definition.value),
        update: (value) => update({ [definition.field]: value }, 250),
        clear: () => update({ [definition.field]: '' }),
      }
    : null

  const definitions = table.filters ?? []
  const filters = definitions.map((definition): DataTableFilterControl => {
    const selected = Object.hasOwn(draft, definition.field)
      ? draft[definition.field]
      : definition.value
    if (definition.kind === 'custom') {
      const { value, defaultValue = null, ...field } = definition
      const applied =
        selected != null &&
        selected !== '' &&
        !(Array.isArray(selected) && !selected.length) &&
        !sameValue(selected, defaultValue)
      return {
        ...field,
        applied,
        modelValue: applied ? selected : defaultValue,
        update: (next: FilterQueryValue) =>
          update({ [field.field]: sameValue(next, defaultValue) ? null : next }),
        clear: () => update({ [field.field]: null }),
      }
    }
    if ('inputType' in definition) return rangeControl(definition, snapshot, navigation)

    const { value, ...field } = definition
    const modelValue =
      typeof selected === 'string' || Array.isArray(selected) ? (selected as SelectValue) : null
    return {
      ...field,
      modelValue,
      applied: Boolean(modelValue?.length),
      update: (next: SelectValue) => update({ [field.field]: next }),
      clear: () => update({ [field.field]: field.multiple ? [] : null }),
    }
  })
  function resetFilters(includeSearch = false) {
    navigation.forgetOperators()
    const fields: Draft = Object.fromEntries(
      definitions.map((filter) => [
        filter.field,
        filter.kind !== 'custom' && 'multiple' in filter && filter.multiple ? [] : null,
      ]),
    )
    for (const field of table.hiddenFilterFields ?? []) fields[field] = null
    if (includeSearch && definition) fields[definition.field] = ''
    update(fields)
  }

  const selection: DataTableFiltersControl = {
    filters,
    applied: filters.some((filter) => filter.applied),
    reset: () => resetFilters(),
  }

  function clearFilterButton({
    filter,
    includeSearch = false,
  }: {
    filter?: DataTableFilterControl
    includeSearch?: boolean
  }) {
    if (filter) return { applied: filter.applied, reset: filter.clear }
    return {
      applied: selection.applied || (includeSearch && Boolean(search?.modelValue)),
      reset: () => resetFilters(includeSearch),
    }
  }

  function toggleSort({ id, sorting }: DataTableColumnValue) {
    if (sorting) update((current) => nextSort(id, sorting, current), 0)
  }

  return { search, selection, toggleSort, clearFilterButton, emptyState: table.emptyState }
}

export type TableControls = ReturnType<typeof tableControls>

export function updateSearchFromInput(event: Event, search: DataTableSearchControl | null) {
  if (!event.defaultPrevented && event.target instanceof HTMLInputElement) {
    search?.update(event.target.value)
  }
}
