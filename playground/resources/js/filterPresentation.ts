import type {
  DataTableFilterControl,
  DataTableSelectFilterControl,
  RangeOperator,
} from '@merq/datatable/vue'

export function selectedValues(filter: DataTableSelectFilterControl): string[] {
  const value = filter.modelValue
  return Array.isArray(value) ? value : value === null ? [] : [value]
}

export function chooseOption(filter: DataTableSelectFilterControl, value: string) {
  if (!filter.multiple) {
    filter.update(value)
    return
  }
  const selected = selectedValues(filter)
  filter.update(
    selected.includes(value) ? selected.filter((item) => item !== value) : [...selected, value],
  )
}

const comparisonLabels = {
  number: {
    between: 'Between',
    notBetween: 'Not between',
    eq: 'Equal to',
    lt: 'Less than',
    lte: 'Less than or equal to',
    gt: 'Greater than',
    gte: 'Greater than or equal to',
  },
  date: {
    between: 'Between',
    notBetween: 'Not between',
    eq: 'On',
    lt: 'Before',
    lte: 'On or before',
    gt: 'After',
    gte: 'On or after',
  },
} satisfies Record<'number' | 'date', Record<RangeOperator, string>>

export function comparisonOptions(type: 'number' | 'date') {
  return Object.entries(comparisonLabels[type]).map(([value, label]) => ({ value, label }))
}

export function filterSummary(filter: DataTableFilterControl): string {
  if (filter.kind === 'custom') return filter.applied ? 'Applied' : ''
  if ('options' in filter) {
    const selected = selectedValues(filter)
    const labels = filter.options
      .filter((option) => selected.includes(option.value))
      .map((option) => option.label)
    return labels.length > 2 ? `${labels.length} selected` : labels.join(', ')
  }
  const { from, to, value, operator = 'between' } = filter.modelValue ?? {}
  if (value) return `${comparisonLabels[filter.inputType][operator]} ${value}`
  if (operator === 'notBetween') {
    if (from && to) return `Outside ${from} – ${to}`
    if (from) return `${comparisonLabels[filter.inputType].lt} ${from}`
    if (to) return `${comparisonLabels[filter.inputType].gt} ${to}`
  }
  if (from && to) return from === to ? from : `${from} – ${to}`
  if (from) return `From ${from}`
  if (to) return `To ${to}`
  return ''
}

export type WorkloadValue = {
  activity: string
  projects: { min: string }
}
