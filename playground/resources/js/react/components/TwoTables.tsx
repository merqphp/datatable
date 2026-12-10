import type { DataTableValue } from '@merq/datatable/react'
import { DataTable } from '@/Components/DataTable/react'

export default function TwoTables({
  active,
  inactive,
}: {
  active: DataTableValue
  inactive: DataTableValue
}) {
  return (
    <section id="two-tables" aria-labelledby="two-tables-title" className="space-y-4">
      <h2 id="two-tables-title" className="text-xl font-semibold">
        Two tables
      </h2>
      <div className="grid gap-6 xl:grid-cols-2">
        <section className="min-w-0 space-y-3" aria-label="Active users">
          <h3 className="font-semibold">Active users</h3>
          <DataTable table={active} reloadOnly={['active']} aria-label="Active users" />
        </section>
        <section className="min-w-0 space-y-3" aria-label="Inactive users">
          <h3 className="font-semibold">Inactive users</h3>
          <DataTable table={inactive} reloadOnly={['inactive']} aria-label="Inactive users" />
        </section>
      </div>
    </section>
  )
}
