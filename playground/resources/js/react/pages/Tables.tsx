import { Head } from '@inertiajs/react'
import type { DataTableValue } from '@merq/datatable/react'
import DataTable from '../components/datatable/DataTable'

export default function Tables({
  active,
  inactive,
}: {
  active: DataTableValue
  inactive: DataTableValue
}) {
  return (
    <main className="mx-auto max-w-7xl space-y-6 p-6 text-gray-950">
      <Head title="Two tables" />
      <h1 className="text-2xl font-semibold">Two tables</h1>
      <section aria-label="Active users">
        <h2 className="text-lg font-semibold">Active users</h2>
        <DataTable table={active} reloadOnly={['active']} aria-label="Active users" />
      </section>
      <section aria-label="Inactive users">
        <h2 className="text-lg font-semibold">Inactive users</h2>
        <DataTable table={inactive} reloadOnly={['inactive']} aria-label="Inactive users" />
      </section>
    </main>
  )
}
