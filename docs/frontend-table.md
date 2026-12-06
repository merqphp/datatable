# Compose a DataTable

Build your application’s `DataTable` from unstyled, composable primitives. Keep the whole table in one component or extract the parts you want to reuse. You choose the markup and styles, and you can add interactions such as a menu of actions for each row.

A compact picker and a full-page table can use the same primitives with different layouts and controls. Both get the same pagination behavior, including keeping active filters when moving between pages. Pass a `DataTableValue` to either variant through its `table` prop.

<SyncedCodeGroups>

## Register cell renderers

Use cell renderers to give a column the same presentation across tables. For example, register `EmailCell` under the column’s component name, `App::Columns/Email`, to display email addresses as links. Register these components once in your app’s Inertia entry point.

::: code-group

```tsx [React]
import { createRoot } from 'react-dom/client'
import { DataTableProvider } from '@merq/datatable/react'

import TextCell from './components/datatable/columns/TextCell'
import EmailCell from './components/datatable/columns/EmailCell'

const components = {
  'DataTable::Columns/Text': TextCell,
  'App::Columns/Email': EmailCell,
}

// Inside the existing Inertia setup({ el, App, props }) callback
createRoot(el).render(
  <DataTableProvider components={components}>
    <App {...props} />
  </DataTableProvider>,
)
```

```ts [Vue]
import { createApp, h } from 'vue'
import { DataTablePlugin } from '@merq/datatable/vue'

import TextCell from './components/datatable/columns/TextCell.vue'
import EmailCell from './components/datatable/columns/EmailCell.vue'

const components = {
  'DataTable::Columns/Text': TextCell,
  'App::Columns/Email': EmailCell,
}

// Inside the existing Inertia setup({ el, App, props, plugin }) callback
createApp({ render: () => h(App, props) })
  .use(plugin)
  .use(DataTablePlugin, { components })
  .mount(el)
```

```ts [Vue + Reka UI]
import { createApp, h } from 'vue'
import { DataTablePlugin } from '@merq/datatable/vue/reka'

import TextCell from './components/datatable/columns/TextCell.vue'
import EmailCell from './components/datatable/columns/EmailCell.vue'

const components = {
  'DataTable::Columns/Text': TextCell,
  'App::Columns/Email': EmailCell,
}

// Inside the existing Inertia setup({ el, App, props, plugin }) callback
createApp({ render: () => h(App, props) })
  .use(plugin)
  .use(DataTablePlugin, { components })
  .mount(el)
```

:::

## Table layout

This example uses local components for the toolbar, header, rows, empty states and pagination footer so you can see each part on its own. You can also place their contents directly inside `DataTableRoot` or group them differently to fit your application. For the toolbar example, see [Search and filters](./search-and-filters.md#search-and-filter-toolbar).

::: code-group

```tsx [React]
import { DataTableRoot, type DataTableValue } from '@merq/datatable/react'

import DataTableToolbar from './DataTableToolbar'
import DataTableHeader from './DataTableHeader'
import DataTableRow from './DataTableRow'
import DataTableEmptyState from './DataTableEmptyState'
import DataTablePagination from './DataTablePagination'

export default function DataTable({ table }: { table: DataTableValue }) {
  return (
    <DataTableRoot table={table}>
      {({ columns, rows }) => (
        <>
          <DataTableToolbar />
          <table>
            <DataTableHeader columns={columns} />
            <tbody>
              {rows.map((row) => (
                <DataTableRow key={row.key} row={row} />
              ))}
            </tbody>
          </table>
          <DataTableEmptyState />
          <DataTablePagination />
        </>
      )}
    </DataTableRoot>
  )
}
```

```vue [Vue]
<template>
  <DataTableRoot :table="table" v-slot="{ columns, rows }">
    <DataTableToolbar />
    <table>
      <DataTableHeader :columns="columns" />
      <tbody>
        <DataTableRow v-for="row in rows" :key="row.key" :row="row" />
      </tbody>
    </table>
    <DataTableEmptyState />
    <DataTablePagination />
  </DataTableRoot>
</template>

<script setup lang="ts">
import { DataTableRoot, type DataTableValue } from '@merq/datatable/vue'

import DataTableToolbar from './DataTableToolbar.vue'
import DataTableHeader from './DataTableHeader.vue'
import DataTableRow from './DataTableRow.vue'
import DataTableEmptyState from './DataTableEmptyState.vue'
import DataTablePagination from './DataTablePagination.vue'

defineProps<{ table: DataTableValue }>()
</script>
```

```vue [Vue + Reka UI]
<template>
  <DataTableRoot :table="table" v-slot="{ columns, rows }">
    <DataTableToolbar />
    <table>
      <DataTableHeader :columns="columns" />
      <tbody>
        <DataTableRow v-for="row in rows" :key="row.key" :row="row" />
      </tbody>
    </table>
    <DataTableEmptyState />
    <DataTablePagination />
  </DataTableRoot>
</template>

<script setup lang="ts">
import { DataTableRoot, type DataTableValue } from '@merq/datatable/vue/reka'

import DataTableToolbar from './DataTableToolbar.vue'
import DataTableHeader from './DataTableHeader.vue'
import DataTableRow from './DataTableRow.vue'
import DataTableEmptyState from './DataTableEmptyState.vue'
import DataTablePagination from './DataTablePagination.vue'

defineProps<{ table: DataTableValue }>()
</script>
```

:::

## Header

The header names the columns so readers can tell what the values below them mean. If your application offers a column-specific filter, the header is a natural place for it, next to the label it applies to.

::: code-group

```tsx [React]
import type { DataTableColumnValue } from '@merq/datatable/react'

import DataTableHeading from './DataTableHeading'

export default function DataTableHeader({ columns }: { columns: DataTableColumnValue[] }) {
  return (
    <thead>
      <tr>
        {columns.map((column) => (
          <DataTableHeading key={column.id} column={column} />
        ))}
      </tr>
    </thead>
  )
}
```

```vue [Vue]
<template>
  <thead>
    <tr>
      <DataTableHeading v-for="column in columns" :key="column.id" :column="column" />
    </tr>
  </thead>
</template>

<script setup lang="ts">
import type { DataTableColumnValue } from '@merq/datatable/vue'

import DataTableHeading from './DataTableHeading.vue'

defineProps<{ columns: DataTableColumnValue[] }>()
</script>
```

```vue [Vue + Reka UI]
<template>
  <thead>
    <tr>
      <DataTableHeading v-for="column in columns" :key="column.id" :column="column" />
    </tr>
  </thead>
</template>

<script setup lang="ts">
import type { DataTableColumnValue } from '@merq/datatable/vue/reka'

import DataTableHeading from './DataTableHeading.vue'

defineProps<{ columns: DataTableColumnValue[] }>()
</script>
```

:::

### Sortable headings

Call `sortable()` on each column readers can use to order the table. For a formatted or computed cell, pass the attribute to sort by. For example, a heading can show a formatted date and still sort by its timestamp.

```php
use Merq\DataTable\Columns\Text;

public function columns(): array
{
    return [
        Text::make('Name')->sortable(),
        Text::make('Joined', fn ($row) => $row->created_at->format('d M Y'))
            ->name('joined')->sortable('created_at'),
        Text::make('Notes'),
    ];
}
```

To start with the newest records, use `->defaultSort('joined', 'desc')` when building this table. The name refers to the column defined with `->name('joined')`. For a custom ordering rule, `sortable()` also accepts a callback that receives the source and direction. An Eloquent callback can return `$query->orderBy('last_name', $direction)->orderBy('id')`. A collection callback returns the ordered collection.

In your local heading, place `DataTableSorting` inside `DataTableHeading`. It provides a button for sortable columns and displays the title as plain text for the others. A heading cycles through ascending, descending and the initial order. A column with a default direction switches directly between its two orders. Changing the sort keeps the search and filters and returns to the first page.

::: code-group

```tsx [React]
import {
  DataTableHeading,
  DataTableSorting,
  type DataTableColumnValue,
} from '@merq/datatable/react'

export default function Heading({ column }: { column: DataTableColumnValue }) {
  return (
    <DataTableHeading column={column}>
      <DataTableSorting column={column}>
        {({ direction }) => (
          <>
            {column.title}{' '}
            <span aria-hidden="true">
              {direction === 'asc' ? '↑' : direction === 'desc' ? '↓' : '↕'}
            </span>
          </>
        )}
      </DataTableSorting>
    </DataTableHeading>
  )
}
```

```vue [Vue]
<template>
  <DataTableHeading :column="column">
    <DataTableSorting :column="column" v-slot="{ direction }">
      {{ column.title }}
      <span aria-hidden="true">{{
        direction === 'asc' ? '↑' : direction === 'desc' ? '↓' : '↕'
      }}</span>
    </DataTableSorting>
  </DataTableHeading>
</template>

<script setup lang="ts">
import { DataTableHeading, DataTableSorting, type DataTableColumnValue } from '@merq/datatable/vue'

defineProps<{ column: DataTableColumnValue }>()
</script>
```

```vue [Vue + Reka UI]
<template>
  <DataTableHeading :column="column">
    <DataTableSorting :column="column" v-slot="{ direction }">
      {{ column.title }}
      <span aria-hidden="true">{{
        direction === 'asc' ? '↑' : direction === 'desc' ? '↓' : '↕'
      }}</span>
    </DataTableSorting>
  </DataTableHeading>
</template>

<script setup lang="ts">
import {
  DataTableHeading,
  DataTableSorting,
  type DataTableColumnValue,
} from '@merq/datatable/vue/reka'

defineProps<{ column: DataTableColumnValue }>()
</script>
```

:::

## Body and rows

The body presents the records. Each row keeps the details of one record together, while the column layout makes the same detail easy to compare across records.

::: code-group

```tsx [React]
import { DataTableRow as Row, type DataTableRowValue } from '@merq/datatable/react'

import DataTableCell from './DataTableCell'

export default function DataTableRow({ row }: { row: DataTableRowValue }) {
  return (
    <Row row={row}>
      {({ cells }) => cells.map((cell) => <DataTableCell key={cell.column} cell={cell} />)}
    </Row>
  )
}
```

```vue [Vue]
<template>
  <Row :row="row" v-slot="{ cells }">
    <DataTableCell v-for="cell in cells" :key="cell.column" :cell="cell" />
  </Row>
</template>

<script setup lang="ts">
import { DataTableRow as Row, type DataTableRowValue } from '@merq/datatable/vue'

import DataTableCell from './DataTableCell.vue'

defineProps<{ row: DataTableRowValue }>()
</script>
```

```vue [Vue + Reka UI]
<template>
  <Row :row="row" v-slot="{ cells }">
    <DataTableCell v-for="cell in cells" :key="cell.column" :cell="cell" />
  </Row>
</template>

<script setup lang="ts">
import { DataTableRow as Row, type DataTableRowValue } from '@merq/datatable/vue/reka'

import DataTableCell from './DataTableCell.vue'

defineProps<{ row: DataTableRowValue }>()
</script>
```

:::

## Empty states

Place `DataTableEmptyTable` where you want to tell the reader that the table has no records yet. Place `DataTableEmptyResults` where you want to offer a way back when records exist but none match the current search or filters. Both primitives render only their children, so you choose the message, markup and placement.

The example keeps the column headings visible. Its `DataTableClearFilterButton` includes the search term in the reset and returns to the first page with the current sorting and page size.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableEmptyState.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableEmptyState.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableEmptyState.vue [Vue + Reka UI]

:::

## Pagination footer

The footer shows which part of the result set is visible. Readers can move between pages or change how many records they see at once.

::: code-group

```tsx [React]
import {
  DataTablePagination as Pagination,
  DataTablePerPage,
  DataTablePaginationPrevious,
  DataTablePaginationNext,
} from '@merq/datatable/react'

export default function DataTablePagination() {
  return (
    <Pagination aria-label="Table pagination">
      {({ pagination }) => (
        <>
          <p>
            {pagination.from ?? 0}–{pagination.to ?? 0} of {pagination.total} rows
          </p>
          <DataTablePerPage>
            {({ modelValue, options, update }) => (
              <label>
                Rows per page
                <select value={modelValue} onChange={(event) => update(Number(event.target.value))}>
                  {options.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </label>
            )}
          </DataTablePerPage>
          <span>
            Page {pagination.currentPage} of {pagination.lastPage}
          </span>
          <DataTablePaginationPrevious render={<button />}>Previous</DataTablePaginationPrevious>
          <DataTablePaginationNext render={<button />}>Next</DataTablePaginationNext>
        </>
      )}
    </Pagination>
  )
}
```

```vue [Vue]
<template>
  <Pagination aria-label="Table pagination" v-slot="{ pagination }">
    <p>{{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} of {{ pagination.total }} rows</p>
    <DataTablePerPage v-slot="{ modelValue, options, update }">
      <label>
        Rows per page
        <select
          :value="modelValue"
          @change="update(Number(($event.target as HTMLSelectElement).value))"
        >
          <option v-for="option in options" :value="option">{{ option }}</option>
        </select>
      </label>
    </DataTablePerPage>
    <span>Page {{ pagination.currentPage }} of {{ pagination.lastPage }}</span>
    <DataTablePaginationPrevious>
      <template #render="{ props }">
        <button v-bind="props">Previous</button>
      </template>
    </DataTablePaginationPrevious>
    <DataTablePaginationNext>
      <template #render="{ props }">
        <button v-bind="props">Next</button>
      </template>
    </DataTablePaginationNext>
  </Pagination>
</template>

<script setup lang="ts">
import {
  DataTablePagination as Pagination,
  DataTablePerPage,
  DataTablePaginationPrevious,
  DataTablePaginationNext,
} from '@merq/datatable/vue'
</script>
```

```vue [Vue + Reka UI]
<template>
  <Pagination aria-label="Table pagination" v-slot="{ pagination }">
    <p>{{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} of {{ pagination.total }} rows</p>
    <DataTablePerPage v-slot="{ modelValue, options, update }">
      <label>
        Rows per page
        <select
          :value="modelValue"
          @change="update(Number(($event.target as HTMLSelectElement).value))"
        >
          <option v-for="option in options" :value="option">{{ option }}</option>
        </select>
      </label>
    </DataTablePerPage>
    <span>Page {{ pagination.currentPage }} of {{ pagination.lastPage }}</span>
    <DataTablePaginationPrevious as-child>
      <button>Previous</button>
    </DataTablePaginationPrevious>
    <DataTablePaginationNext as-child>
      <button>Next</button>
    </DataTablePaginationNext>
  </Pagination>
</template>

<script setup lang="ts">
import {
  DataTablePagination as Pagination,
  DataTablePerPage,
  DataTablePaginationPrevious,
  DataTablePaginationNext,
} from '@merq/datatable/vue/reka'
</script>
```

:::

</SyncedCodeGroups>

<script setup>
import SyncedCodeGroups from './.vitepress/components/SyncedCodeGroups.vue'
</script>
