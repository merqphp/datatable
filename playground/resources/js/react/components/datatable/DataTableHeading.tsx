import {
  DataTableHeading as BaseDataTableHeading,
  DataTableSorting,
  type DataTableHeadingProps,
} from '@merq/datatable/react'

/**
 * Style the headless column heading with Tailwind utilities.
 */
export default function DataTableHeading({
  column,
  children,
  className,
  ...props
}: DataTableHeadingProps) {
  return (
    <BaseDataTableHeading
      className={`border-b-2 border-gray-300 px-4 py-3 font-semibold ${className ?? ''}`}
      column={column}
      {...props}
    >
      {children ?? (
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
    </BaseDataTableHeading>
  )
}
