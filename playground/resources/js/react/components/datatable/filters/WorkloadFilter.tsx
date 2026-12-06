import type { DataTableCustomFilterControl } from '@merq/datatable/react'
import type { WorkloadValue } from '../../../../filterPresentation'

export default function WorkloadFilter({
  modelValue,
  update,
}: DataTableCustomFilterControl<WorkloadValue>) {
  if (!modelValue) return null
  return (
    <fieldset className="grid gap-2">
      <label>
        Activity
        <select
          value={modelValue.activity}
          onChange={(event) => update({ ...modelValue, activity: event.target.value })}
        >
          <option value="any">Any activity</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </label>
      <label>
        Minimum projects
        <input
          type="number"
          min="0"
          value={modelValue.projects.min}
          onChange={(event) => update({ ...modelValue, projects: { min: event.target.value } })}
        />
      </label>
    </fieldset>
  )
}
