import { nextSort } from './sorting'
import type { CancelToken, Router } from '@inertiajs/core'
import type {
  DataTableColumnValue,
  DataTableFilterControl,
  DataTableFiltersControl,
  DataTableRangeFilterControl,
  DataTableRangeFilterValue,
  RangeValue,
  RangeOperator,
  DataTableSearchControl,
  DataTableValue,
  SelectValue,
} from './types'

export interface FilterOptions {
  /**
   * Current URL used for filter visits.
   */
  url: string

  /**
   * Inertia properties to reload with the table.
   */
  only?: string[]

  /**
   * Page parameters cleared when the table controls change.
   */
  resetQuery: string[]
}

type Draft = Record<string, SelectValue | RangeValue>
/**
 * Shared snapshot used when there are no pending edits.
 */
const empty: Draft = {}

/**
 * Keep edits responsive and submit the latest values together through Inertia.
 */
export function createFilter(router: Router, getOptions: () => FilterOptions) {
  /**
   * Query edits waiting for the server response.
   */
  let draft = empty

  /**
   * Operator choices retained until the user enters an operand.
   */
  let operators = new Map<string, RangeOperator>()

  /**
   * Latest filter state exposed to subscribers.
   */
  let snapshot = { draft, operators }
  /**
   * Debounce timer for the next visit.
   */
  let timer: ReturnType<typeof setTimeout> | undefined

  /**
   * Cancellation handle for the current Inertia visit.
   */
  let cancelToken: CancelToken | undefined

  /**
   * Whether this controller initiated the visit.
   */
  let submitting = false

  /**
   * Version used to ignore callbacks from a superseded visit.
   */
  let generation = 0

  /**
   * Subscribers to local filter changes.
   */
  const listeners = new Set<() => void>()

  /**
   * Publish changed draft values to the controls.
   */
  function publish(value: Draft) {
    if (draft === value) return
    draft = value
    notify()
  }

  /**
   * Refresh the snapshot and notify subscribers.
   */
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

  /**
   * Discard operator choices held locally.
   */
  function forgetOperators() {
    if (operators.size) {
      operators = new Map()
      notify()
    }
  }

  /**
   * Cancel the scheduled or active visit.
   */
  function cancel() {
    generation++
    clearTimeout(timer)
    cancelToken?.cancel()
    cancelToken = undefined
  }

  /**
   * Discard unsent edits and local operator choices.
   */
  function discard() {
    cancel()
    forgetOperators()
    publish(empty)
  }

  /**
   * Visit the destination with the latest query edits.
   */
  function visit(url: string) {
    cancel()
    const version = generation
    const options = getOptions()
    const target = new URL(url, window.location.href)
    if (draft !== empty) {
      // Replace the complete field, including bracketed values from a previous selection.
      for (const [field, value] of Object.entries(draft)) {
        for (const key of Array.from(target.searchParams.keys())) {
          if (key === field || key.startsWith(field + '[')) target.searchParams.delete(key)
        }
        if (Array.isArray(value)) {
          value.forEach((item) => target.searchParams.append(field + '[]', item))
        } else if (value && typeof value === 'object') {
          for (const [bound, limit] of Object.entries(value)) {
            if (limit) target.searchParams.set(field + '[' + bound + ']', limit)
          }
        } else if (value !== null && value !== '') {
          target.searchParams.set(field, value)
        }
      }
      options.resetQuery.forEach((key) => target.searchParams.delete(key))
    }

    submitting = true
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
          },
          onFinish: () => {
            if (version === generation) {
              cancelToken = undefined
              publish(empty)
            }
          },
        },
      )
    } finally {
      submitting = false
    }
  }

  /**
   * Merge the new values and schedule their submission.
   */
  function update(data: Draft | ((current: Draft) => Draft), delay = 50) {
    cancel()
    publish({ ...draft, ...(typeof data === 'function' ? data(draft) : data) })
    timer = setTimeout(() => visit(getOptions().url), delay)
  }

  /**
   * Clear pending edits when navigation changes the page.
   */
  function listen() {
    const off = router.on('before', () => {
      if (!submitting) discard()
    })
    window.addEventListener('popstate', discard)
    return () => {
      off()
      window.removeEventListener('popstate', discard)
      discard()
    }
  }

  /**
   * Register a listener and return its unsubscribe function.
   */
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

/**
 * Determine whether the comparison accepts two bounds.
 */
function isInterval(operator: RangeOperator) {
  return operator === 'between' || operator === 'notBetween'
}

/**
 * Carry compatible bounds or operands into the new comparison.
 */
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

/**
 * Bind range inputs to the current query values.
 */
function rangeControl(
  { value, ...definition }: DataTableRangeFilterValue,
  { draft, operators }: FilterSnapshot,
  navigation: FilterNavigation,
): DataTableRangeFilterControl {
  const { field, inputType } = definition

  /**
   * Read the latest range from pending edits or the server value.
   */
  function read(current: Draft) {
    const range = Object.hasOwn(current, field) ? current[field] : value
    return range && typeof range === 'object' && !Array.isArray(range) ? range : null
  }
  const modelValue = read(draft)
  const operator = modelValue
    ? (modelValue.operator ?? 'between')
    : (operators.get(field) ?? 'between')

  /**
   * Choose the comparison and adapt any existing bounds.
   */
  function setOperator(next: RangeOperator) {
    navigation.rememberOperator(field, next)
    if (modelValue && next !== operator) {
      navigation.update({ [field]: changeRangeOperator(modelValue, next) })
    }
  }

  /**
   * Bind one range operand or bound to its input.
   */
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

/**
 * Build the controls for search, filters and column sorting.
 */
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
    if ('inputType' in definition) return rangeControl(definition, snapshot, navigation)

    const { value, ...field } = definition
    const selected = Object.hasOwn(draft, field.field) ? draft[field.field] : value
    return {
      ...field,
      modelValue: typeof selected === 'string' || Array.isArray(selected) ? selected : null,
      update: (next: SelectValue) => update({ [field.field]: next }),
      clear: () => update({ [field.field]: field.multiple ? [] : null }),
    }
  })
  const selection: DataTableFiltersControl = {
    filters,
    applied: filters.some(({ modelValue }) =>
      modelValue && typeof modelValue === 'object'
        ? Object.values(modelValue).some(Boolean)
        : modelValue !== null,
    ),
    reset: () => {
      navigation.forgetOperators()
      update(
        Object.fromEntries(
          definitions.map((filter) => [
            filter.field,
            'multiple' in filter && filter.multiple ? [] : null,
          ]),
        ),
      )
    },
  }
  /**
   * Update the sort fields together with any pending filter edits.
   */
  function toggleSort({ id, sorting }: DataTableColumnValue) {
    if (sorting) update((current) => nextSort(id, sorting, current), 0)
  }

  return { search, selection, toggleSort }
}

export type TableControls = ReturnType<typeof tableControls>

/**
 * Submit the search input value when the event is accepted.
 */
export function updateSearchFromInput(event: Event, search: DataTableSearchControl | null) {
  if (!event.defaultPrevented && event.target instanceof HTMLInputElement) {
    search?.update(event.target.value)
  }
}
