import type { DataTableRangeFilterControl, RangeOperator } from '@merq/datatable/react'
import { comparisonOptions } from '../../../../filterPresentation'

/**
 * Show the comparison and its numeric or date inputs.
 */
export default function RangeFilter(filter: DataTableRangeFilterControl) {
  return (
    <fieldset className="grid gap-2">
      <legend className="sr-only">{filter.title}</legend>
      <label>
        Comparison
        <select
          className="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
          value={filter.operator}
          onChange={(event) => filter.setOperator(event.currentTarget.value as RangeOperator)}
        >
          {comparisonOptions(filter.inputType).map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      </label>
      {filter.isInterval ? (
        <>
          <label>
            From{' '}
            <input
              {...filter.from}
              className="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
            />
          </label>
          <label>
            To{' '}
            <input
              {...filter.to}
              className="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
            />
          </label>
        </>
      ) : (
        <label>
          {filter.inputType === 'date' ? 'Date' : 'Value'}{' '}
          <input
            {...filter.operand}
            className="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
          />
        </label>
      )}
    </fieldset>
  )
}
