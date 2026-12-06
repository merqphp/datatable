import type { PartProps } from '@ui-sdk/react/primitive'
import type { DataTableRowValue } from '../shared'
import { selectionCheckbox } from '../shared/selection'
import { useDataTableSelection } from './context'
import { parts } from './parts'

export function DataTableSelectionCheckbox({
  row,
  scope,
  ref,
  onChange,
  ...props
}: Omit<PartProps<'input'>, 'type' | 'checked' | 'defaultChecked' | 'children'> & {
  scope?: 'page' | 'all'
  row?: DataTableRowValue
}) {
  const selection = useDataTableSelection()
  if (!selection.enabled) return null
  const checkbox = selectionCheckbox(selection, row?.key, scope)

  return (
    <parts.SelectionCheckbox
      aria-label={checkbox.label}
      {...props}
      type="checkbox"
      checked={checkbox.checked}
      disabled={checkbox.disabled || props.disabled}
      ref={(node) => {
        if (node) node.indeterminate = checkbox.indeterminate
        if (typeof ref === 'function') return ref(node)
        if (ref) ref.current = node
      }}
      onChange={(event) => {
        onChange?.(event)
        if (!event.defaultPrevented) checkbox.toggle()
      }}
    />
  )
}
