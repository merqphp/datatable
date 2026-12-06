import { useId, useState } from 'react'
import type { DataTableSelectFilterControl } from '@merq/datatable/react'
import { chooseOption, selectedValues } from '../../../../filterPresentation'

/**
 * Show the available options for a selection filter.
 */
export default function SelectFilter(filter: DataTableSelectFilterControl) {
  /**
   * Name shared by this filter’s option inputs.
   */
  const group = useId()

  /**
   * Search text used to narrow the visible options.
   */
  const [query, setQuery] = useState('')

  /**
   * Options matching the local search text.
   */
  const options = filter.options.filter((option) =>
    option.label.toLowerCase().includes(query.trim().toLowerCase()),
  )

  /**
   * Option keys selected in this filter.
   */
  const selected = selectedValues(filter)
  return (
    <>
      {filter.multiple && (
        <input
          className="min-w-0 w-full rounded-md border border-slate-300 px-2 py-1.5"
          aria-label={`Find ${filter.title} options`}
          placeholder="Find an option…"
          value={query}
          onChange={(event) => setQuery(event.target.value)}
        />
      )}
      <fieldset className="grid max-h-56 gap-0.5 overflow-y-auto">
        <legend className="sr-only">{filter.title}</legend>
        {options.map((option) => (
          <label
            key={option.value}
            className="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 hover:bg-slate-50 focus-within:bg-slate-50"
          >
            <input
              type={filter.multiple ? 'checkbox' : 'radio'}
              name={group}
              value={option.value}
              checked={selected.includes(option.value)}
              onChange={() => chooseOption(filter, option.value)}
            />
            {option.label}
          </label>
        ))}
        {!options.length && <p className="px-2 py-1 text-slate-500">No matching options.</p>}
      </fieldset>
    </>
  )
}
