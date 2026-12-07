import { Head, router } from '@inertiajs/react'
import type { DataTableRootProps, DataTableValue } from '@merq/datatable/react'
import { frontends, sources, type Source } from '../../examples'
import type { User } from '../../types'
import DataTable from '../components/datatable/DataTable'
import TwoTables from '../components/TwoTables'

export default function Users({
  users,
  source,
  active,
  inactive,
  defaultSelection,
}: {
  users: DataTableValue<User>
  active?: DataTableValue
  inactive?: DataTableValue
  source: Source
  defaultSelection?: DataTableRootProps['defaultSelection']
}) {
  return (
    <main className="mx-auto max-w-7xl space-y-6 p-6 text-gray-950">
      <Head title="Users — React" />
      <h1 className="text-2xl font-semibold">DataTable Playground</h1>
      <nav aria-label="Frontend" className="flex flex-wrap gap-4 text-sm">
        {Object.entries(frontends).map(([frontend, label]) => (
          <a
            key={frontend}
            href={`/${frontend}/users/${source}`}
            aria-current={frontend === 'react' ? 'page' : undefined}
            className="text-gray-600 hover:text-gray-950 aria-[current=page]:font-semibold aria-[current=page]:text-gray-950"
          >
            {label}
          </a>
        ))}
      </nav>
      <nav aria-label="Data source" className="flex flex-wrap items-center gap-2 text-sm">
        <span className="mr-1 font-medium">Data source</span>
        {Object.entries(sources).map(([key, label]) => (
          <a
            key={key}
            href={`/react/users/${key}`}
            aria-current={source === key ? 'page' : undefined}
            className="rounded-md border border-gray-300 px-3 py-1 hover:bg-gray-50 aria-[current=page]:bg-gray-900 aria-[current=page]:text-white"
          >
            {label}
          </a>
        ))}
      </nav>

      <section id="directory" aria-label="User directory" className="space-y-4">
        <div className="flex items-center justify-between gap-4">
          <h2 className="text-lg font-semibold">Users</h2>
          <button
            type="button"
            className="rounded-md border border-gray-300 px-3 py-2 text-sm font-medium hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2"
            onClick={() => router.reload({ only: ['users'] })}
          >
            Reload users
          </button>
        </div>

        <DataTable
          table={users}
          defaultSelection={defaultSelection}
          reloadOnly={['users']}
          aria-label="Users"
        />
      </section>
      {active && inactive && <TwoTables active={active} inactive={inactive} />}
    </main>
  )
}
