import type { TableLayoutControl } from '@merq/datatable/react'
import {
  Popover,
  PopoverTrigger,
  PopoverContent,
  PopoverTitle,
  PopoverClose,
} from '@ui-sdk/react/popover'

export default function DataTableSettings({ layout }: { layout: TableLayoutControl }) {
  return (
    <Popover presentation="popover">
      <PopoverTrigger
        type="button"
        className="inline-flex min-h-8 items-center rounded-md border border-gray-300 bg-white px-2.5 text-sm font-medium hover:bg-slate-50"
      >
        Table settings
      </PopoverTrigger>
      <PopoverContent
        align="end"
        sideOffset={6}
        collisionPadding={8}
        initialFocus="input"
        className="z-50 grid w-64 max-w-[calc(100vw-1rem)] gap-2 rounded-lg border border-slate-200 bg-white p-3 text-sm text-slate-900 shadow-lg"
      >
        <PopoverTitle className="font-semibold">Table settings</PopoverTitle>
        <fieldset disabled={layout.busy} className="grid gap-2">
          <div className="grid max-h-[min(50dvh,20rem)] gap-1 overflow-y-auto">
            {layout.columns.map((column) => (
              <label
                key={column.id}
                className="flex cursor-pointer items-center gap-2 rounded px-2 py-1 hover:bg-slate-50"
              >
                <input type="checkbox" checked={column.visible} onChange={column.toggle} />
                {column.title}
              </label>
            ))}
          </div>
          <div className="grid gap-1 border-t border-slate-200 pt-2">
            <PopoverClose
              type="button"
              className="rounded-md border border-gray-300 px-2.5 py-1 font-medium hover:bg-slate-50"
              onClick={() => layout.save()}
            >
              Save layout
            </PopoverClose>
            <PopoverClose
              type="button"
              className="rounded px-2 py-1 text-slate-600 hover:bg-slate-50"
              onClick={() => layout.resetWidths()}
            >
              Restore widths
            </PopoverClose>
            <PopoverClose
              type="button"
              className="rounded px-2 py-1 text-slate-600 hover:bg-slate-50"
              onClick={() => layout.reset()}
            >
              Restore full layout
            </PopoverClose>
          </div>
        </fieldset>
      </PopoverContent>
    </Popover>
  )
}
