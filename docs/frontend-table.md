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

### Link a cell

Call `link()` on any column to make its rendered content navigable. A callback receives the row and the resolved cell value. Return `null` to leave a particular cell as plain content.

```php
Text::make('Reference')->link(fn ($order) => route('orders.show', $order)),
Text::make('Tracking')->link(fn ($order) => $order->tracking_url, external: true),
```

Internal links use Inertia. Use `external: true` for a regular browser link. Footer summaries keep their own content. When linking a column, let its renderer supply the label or other non-interactive content.

## Table layout

This example uses local components for the toolbar, header, rows, column summaries, empty states and pagination controls so you can see each part on its own. You can also place their contents directly inside `DataTableRoot` or group them differently to fit your application. See [Search and filters](./search-and-filters.md#search-and-filter-toolbar) for toolbar controls and [Row resources and selection](./row-selection.md) for the selection column.

::: code-group

```tsx [React]
import { DataTableRoot, type DataTableValue } from '@merq/datatable/react'

import DataTableToolbar from './DataTableToolbar'
import DataTableHeader from './DataTableHeader'
import DataTableRow from './DataTableRow'
import DataTableFooter from './DataTableFooter'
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
            <DataTableFooter />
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
      <DataTableFooter />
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
import DataTableFooter from './DataTableFooter.vue'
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
      <DataTableFooter />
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
import DataTableFooter from './DataTableFooter.vue'
import DataTableEmptyState from './DataTableEmptyState.vue'
import DataTablePagination from './DataTablePagination.vue'

defineProps<{ table: DataTableValue }>()
</script>
```

:::

## Header

The header names the columns so readers can tell what the values below them mean. If your application offers a column-specific filter, the header is a natural place for it, next to the label it applies to.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableHeader.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableHeader.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableHeader.vue [Vue + Reka UI]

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

A default order can also be independent of the visible columns. For example, an Eloquent table can use `$table->defaultSort(fn ($orders) => $orders->orderByDesc('priority')->orderBy('id'))`. Readers can override it by sorting a heading. Clearing that sort restores the callback’s order.

To reuse a table in a view with fixed ordering, call `$table->withoutSorting()`. To disable a single heading, use `$table->getColumn('joined')->withoutSorting()`. Passing `false` restores its configured sorting. A disabled sort is also ignored when it appears in a bookmarked URL.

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

Use `highlight()` to mark rows that need attention. The row primitive exposes the returned name through `data-highlight`. Choose its appearance in your application, for example with `data-[highlight=overdue]:bg-amber-50`.

```php
$table->highlight(fn ($order) => $order->isOverdue() ? 'overdue' : null);
```

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableRow.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableRow.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableRow.vue [Vue + Reka UI]

:::

## Column summaries

Call `summarize()` on the columns you want to include in the table footer. By default, the callback receives the rows on the current page. Use `all: true` for a total across all pages that follows the active search and filters.

```php
Text::make('Name')->summarize(fn () => 'Total projects'),
Text::make('Projects')->summarize(fn ($source) => $source->sum('projects'), all: true),
```

For a subtotal of the visible projects, use `->summarize(fn ($page) => $page->sum('projects'))`. Both versions use the column’s registered cell renderer. Place the footer inside the table after the body. It appears when there are rows and at least one column has a summary.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableFooter.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableFooter.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableFooter.vue [Vue + Reka UI]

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

Use `DataTablePaginationStatus` for the visible row range or page count. First and Last take the reader directly to either end of a numbered result set. At either end, the corresponding navigation buttons are disabled.

When there are multiple numbered pages, **Go to** opens a popover with a page-number field. Press Enter or choose **Go** to jump while keeping the current filters and sort order. Escape dismisses the popover. In the examples, the input and submit button use the form’s ID so they also work when the popover renders outside `DataTableGoToPage`.

With an Eloquent query, enable cursor pagination to browse large result sets without a total count:

```php
$table = Table::make($query)->cursorPaginate()->perPageOptions([10, 25, 50]);
```

Sort by non-null columns. If you use `select()`, include the sort columns and the model's primary key. The table uses that key to break ties. The same footer works in both modes. In cursor mode, only Previous, Next and the page-size selector appear. Changing the search, filters, sort or page size starts at the beginning of the new results.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTablePagination.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTablePagination.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTablePagination.vue [Vue + Reka UI]

:::

## Two tables on one page

Give each PHP table its own query prefix with `withQueryPrefix()`, for example `active_` and `inactive_`. Return them as separate Inertia props. On each frontend table, pass its own prop name to `reloadOnly` so that searching, sorting or changing pages refreshes just that table.

::: code-group

```tsx [React]
import type { DataTableValue } from '@merq/datatable/react'
import DataTable from './components/datatable/DataTable'

export default function Directory({ active, inactive }: { active: DataTableValue; inactive: DataTableValue }) {
  return (
    <>
      <DataTable table={active} reloadOnly={['active']} />
      <DataTable table={inactive} reloadOnly={['inactive']} />
    </>
  )
}
```

```vue [Vue]
<template>
  <DataTable :table="active" :reload-only="['active']" />
  <DataTable :table="inactive" :reload-only="['inactive']" />
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue'
import DataTable from './components/datatable/DataTable.vue'

defineProps<{ active: DataTableValue; inactive: DataTableValue }>()
</script>
```

```vue [Vue + Reka UI]
<template>
  <DataTable :table="active" :reload-only="['active']" />
  <DataTable :table="inactive" :reload-only="['inactive']" />
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue/reka'
import DataTable from './components/reka/DataTable.vue'

defineProps<{ active: DataTableValue; inactive: DataTableValue }>()
</script>
```

:::

</SyncedCodeGroups>

<script setup>
import SyncedCodeGroups from './.vitepress/components/SyncedCodeGroups.vue'
</script>
