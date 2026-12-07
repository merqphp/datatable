import {
  DataTableHeading as BaseDataTableHeading,
  DataTableSorting,
  DataTableColumnResizeHandle,
  DataTableColumnReorderHandle,
  type DataTableHeadingProps,
} from '@merq/datatable/react'

export default function DataTableHeading({
  column,
  children,
  className,
  ...props
}: DataTableHeadingProps) {
  return (
    <BaseDataTableHeading
      className={`relative data-[column-drop=before]:shadow-[inset_3px_0_0_var(--color-blue-600)] data-[column-drop=after]:shadow-[inset_-3px_0_0_var(--color-blue-600)] wrap-anywhere border-b-2 border-gray-300 px-4 py-3 font-semibold ${className ?? ''}`}
      style={{ width: column.width, minWidth: column.width }}
      column={column}
      {...props}
    >
      <DataTableColumnReorderHandle
        column={column}
        className="mr-1 inline-flex size-5 cursor-grab touch-none select-none items-center justify-center rounded text-gray-500 hover:bg-gray-100 focus-visible:outline-2 data-[dragging]:cursor-grabbing"
      >
        <span aria-hidden="true">⠿</span>
      </DataTableColumnReorderHandle>
      {(typeof children === 'function' ? children({ column }) : children) ?? (
        <DataTableSorting column={column} className="cursor-pointer rounded-sm hover:underline">
          {({ direction }) => (
            <>
              {column.title}{' '}
              <span aria-hidden="true">
                {direction === 'asc' ? '↑' : direction === 'desc' ? '↓' : '↕'}
              </span>
            </>
          )}
        </DataTableSorting>
      )}
      <DataTableColumnResizeHandle
        column={column}
        className="absolute inset-y-0 right-0 flex w-3 cursor-col-resize touch-none select-none items-center justify-center after:h-5 after:w-px after:bg-gray-300 hover:after:bg-gray-700 focus-visible:outline-2 data-[resizing]:after:bg-gray-900"
      />
    </BaseDataTableHeading>
  )
}
