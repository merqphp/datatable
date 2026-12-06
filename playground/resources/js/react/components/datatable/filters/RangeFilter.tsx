import type { DataTableRangeFilterControl, RangeOperator } from '@merq/datatable/react'
import { comparisonOptions } from '../../../../filterPresentation'

export default function RangeFilter(filter: DataTableRangeFilterControl) {
  return (
    <fieldset className="grid gap-2">
      <legend className="sr-only">{filter.title}</legend>
      <label>
        Comparison
        <select
          className="filter-bound"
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
            From <input {...filter.from} className="filter-bound" />
          </label>
          <label>
            To <input {...filter.to} className="filter-bound" />
          </label>
        </>
      ) : (
        <label>
          {filter.inputType === 'date' ? 'Date' : 'Value'}{' '}
          <input {...filter.operand} className="filter-bound" />
        </label>
      )}
    </fieldset>
  )
}
