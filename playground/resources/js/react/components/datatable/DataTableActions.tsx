import type { TableActionControl } from '@merq/datatable/react'

export default function DataTableActions({ actions }: { actions: TableActionControl[] }) {
  return actions.map((action) => (
    <span key={action.name} className="inline-flex items-center gap-2 text-sm">
      {action.confirming ? (
        <span role="group" aria-label={action.label} className="inline-flex items-center gap-2">
          {action.confirmation}
          <button type="button" className="underline" onClick={action.cancel}>
            Cancel
          </button>
          <button type="button" className="font-semibold" onClick={action.confirm}>
            Confirm
          </button>
        </span>
      ) : action.type === 'link' ? (
        <a className="underline" href={action.href} onClick={action.activate}>
          {action.label}
        </a>
      ) : (
        <button
          type="button"
          className="rounded border px-2 py-1"
          disabled={action.disabled}
          onClick={action.activate}
        >
          {action.label}
        </button>
      )}
    </span>
  ))
}
