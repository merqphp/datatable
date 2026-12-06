# Search and filters

Give readers a text field to search across attributes and a picker to narrow the results. Define what each control filters in PHP and choose how it looks in your application.

## Define the table’s search and filters

This order table can search by reference or customer name and filter by status. All three attributes can be used even when they are hidden from the table.

```php
use App\Models\Order;
use Merq\DataTable\Filters\Select;
use Merq\DataTable\Table;

$table = Table::make(Order::query())
    ->searchable(['reference', 'customer_name'])
    ->filter(
        Select::make('Status', 'status')
            ->options(['open' => 'Open', 'paid' => 'Paid', 'cancelled' => 'Cancelled'])
            ->multiple()
    );
```

Search matches text anywhere in any of the listed attributes. Selecting **Open** and **Paid** includes orders with either status. Each additional filter narrows the results further. Omit `multiple()` for a single choice. On a reusable table class, return the same definitions from `filters(): array`.

Call `withoutSearch()` on a configured table to remove its search input and ignore the search term in the URL. Its other filters remain active.

Use `name('…')` to choose a filter’s URL parameter or `withQueryPrefix('orders_')` to keep two tables on the same page independent. For a domain-specific condition, pass `using()` a callback that takes the source and selected value and returns the constrained source.

### Load select options when needed

Pass a collection of value-to-label pairs directly, or provide a callback to load the choices when the filter is visible. The same choices validate the request and populate the picker.

```php
Select::make('Warehouse', 'warehouse_id')
    ->options(fn () => Warehouse::query()->orderBy('name')->pluck('name', 'id'));
```

## Boolean, number and date filters

An order table can also offer a paid flag, a total amount and an order date. Add these definitions to the same table.

```php
use Merq\DataTable\Filters\Boolean;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Filters\NumberRange;

$table->withFilters([
    Boolean::make('Paid', 'paid'),
    NumberRange::make('Total', 'total'),
    DateRange::make('Ordered', 'ordered_at')->name('ordered'),
]);
```

Choose **Yes** or **No** to filter a boolean field. Clear the selection to include both.

Open a number or date filter and choose a comparison.

| Match | Numbers | Dates |
| --- | --- | --- |
| Exact value | Equal to | On |
| Strict upper or lower limit | Less than, Greater than | Before, After |
| Include the limit | Less than or equal to, Greater than or equal to | On or before, On or after |
| Inside or outside an interval | Between, Not between | Between, Not between |

**Between** includes both endpoints. **Not between** matches values strictly outside them. You can also enter just one endpoint. Dates compare whole calendar days. For example, **After July 20** starts on July 21, while **On or after July 20** includes all of July 20.

A date interval whose start is after its end is ignored. Open-ended and same-day intervals are valid.

### Filter an aggregate

For a grouped Eloquent query, use `having()` to compare the aggregate before pagination. Every numeric operator is available, including open-ended ranges and **Not between**.

```php
use Illuminate\Support\Facades\DB;
use Merq\DataTable\Filters\NumberRange;

$query = Order::query()->selectRaw('customer_id, count(*) as orders_count')
    ->groupBy('customer_id')->orderBy('customer_id');

$table = Table::make($query)->keyBy('customer_id')
    ->filter(NumberRange::make('Order count', 'orders_count')->having(DB::raw('count(*)')));
```

Use `->having()` without an argument on databases that accept a select alias in the HAVING clause. For a collection of precomputed rows, the filter compares the named attribute.

## Default constraint for an empty filter

Use `fallback()` when clearing a filter should return readers to a narrower starting view. This order table initially shows open orders. Selecting a status replaces the default constraint, and clearing the picker restores it.

```php
Select::make('Status', 'status')
    ->options(['open' => 'Open', 'paid' => 'Paid', 'cancelled' => 'Cancelled'])
    ->fallback(fn ($orders) => $orders->where('status', 'open'));
```

The picker stays empty while the fallback is in effect. Hidden and excluded filters skip their fallback. Summaries and **Select all** follow the same constraint as the displayed rows.

## Dependent filters and columns

An order table can offer a payment-date filter and column once the reader selects **Paid**. Give both definitions the same condition.

```php
use Merq\DataTable\Columns\Text;
use Merq\DataTable\FilterState;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Filters\Select;

$paid = fn (FilterState $filters) => $filters->value('status') === 'paid';

$table->withFilters([
    Select::make('Status', 'status')->options(['open' => 'Open', 'paid' => 'Paid']),
    DateRange::make('Paid on', 'paid_at')->displayWhen($paid),
])->column(Text::make('Paid on', 'paid_at')->name('paid_at')->displayWhen($paid));
```

Use `value('status')` for a specific selection and `isApplied('status')` for any active selection, including a Boolean **No**. A multiple-select value is an array. Read filters by their configured names even on a prefixed table. Use `value('search')` to read the current search term. A dependency can appear anywhere in the definition list, and a chain of dependencies must be free of cycles.

`displayUnless($condition)` reverses the condition. Both methods also accept a boolean, such as a permission check. A new condition replaces the previous one. Pass `null` to remove it.

A hidden filter has no effect on results or on other filters. A bookmarked selection takes effect again if its control reappears. **Clear filters** also clears submitted selections for conditionally hidden filters. Hidden columns are omitted from the table, its summaries and the available sort orders.

## Customize an existing table

Start with your table class and limit the controls and columns for a particular page.

```php
$table = OrderTable::make($orders)
    ->onlyFilters(['status', 'paid_at'])
    ->onlyColumns(['reference', 'status', 'paid_at']);

$table->getFilter('paid_at')?->displayWhen($paid);
$table->getColumn('reference')?->title('Order number');
```

`onlyFilters()` and `onlyColumns()` take a name or list of names. Repeated calls add names and preserve the original display order. Use `exceptFilters()` and `exceptColumns()` to exclude names, including ones previously allowed. Give columns an explicit `name()` when targeting them across table variants.

`withoutFilter()` disables all filter widgets and their constraints. Text search remains available. `withoutColumns()` hides every column. Pass `false` to either method to restore the configured selection. Use `filter()` or `column()` to replace a definition registered under the same name.

<SyncedCodeGroups>

## Register filter controls

Register local filter components alongside the cell renderers. `Boolean` uses the select control. Number and date ranges can share one range control. The search field is part of your toolbar and needs no registration. For the provider or plugin setup, see [Register cell renderers](./frontend-table.md#register-cell-renderers).

::: code-group

```tsx [React]
import SelectFilter from './components/datatable/filters/SelectFilter'
import RangeFilter from './components/datatable/filters/RangeFilter'

const components = {
  // Existing cell renderers
  'DataTable::Filters/Select': SelectFilter,
  'DataTable::Filters/NumberRange': RangeFilter,
  'DataTable::Filters/DateRange': RangeFilter,
}
```

```ts [Vue]
import SelectFilter from './components/datatable/filters/SelectFilter.vue'
import RangeFilter from './components/datatable/filters/RangeFilter.vue'

const components = {
  // Existing cell renderers
  'DataTable::Filters/Select': SelectFilter,
  'DataTable::Filters/NumberRange': RangeFilter,
  'DataTable::Filters/DateRange': RangeFilter,
}
```

```ts [Vue + Reka UI]
import SelectFilter from './components/datatable/filters/SelectFilter.vue'
import RangeFilter from './components/datatable/filters/RangeFilter.vue'

const components = {
  // Existing cell renderers
  'DataTable::Filters/Select': SelectFilter,
  'DataTable::Filters/NumberRange': RangeFilter,
  'DataTable::Filters/DateRange': RangeFilter,
}
```

:::

## Register an application-defined filter

The playground’s **Workload** filter combines an activity choice and a minimum project count in one control. Define a local filter, add `Workload::make('Workload', 'workload')` to the table’s `filters()`, and register the component under the name returned by `component()`.

<<< ../playground/app/Tables/Filters/Workload.php

Use `resolve()` to validate submitted values and return `null` for an empty selection. Use `defaultValue()` for the widget’s starting model. For Workload that means “any activity” and a blank minimum. Calling `clear()` restores that model and removes the entire filter from the URL.

Register `'App::Filters/Workload': WorkloadFilter` alongside the built-in controls above. The renderer receives `modelValue`, `update(value)`, `clear()` and `applied`. Pass the complete updated value to `update()`. Nested objects and lists travel with the filter, including on reload and browser Back.

::: code-group

<<< ../playground/resources/js/react/components/datatable/filters/WorkloadFilter.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/filters/WorkloadFilter.vue [Vue]

<<< ../playground/resources/js/vue/components/datatable/filters/WorkloadFilter.vue [Vue + Reka UI]

:::

## Search and filter toolbar

Place `DataTableSearchInput` anywhere inside `DataTableRoot`. It appears when the table supports search and keeps the text in sync as you type or navigate back. `DataTableClearFilterButton` appears when a filter has a selection. Clicking it clears all selections and keeps the search text.

Changing the search or a filter returns to the first page. The URL remembers both so readers can share a filtered view.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableToolbar.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableToolbar.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableToolbar.vue [Vue + Reka UI]

:::

### Use your own input and button

A local input that forwards native input attributes and events can replace the default search field. A local button can supply its own content and styling. Both keep the table behavior.

::: code-group

```tsx [React]
import { DataTableClearFilterButton, DataTableSearchInput } from '@merq/datatable/react'
import SearchInput from './SearchInput'
import Button from './Button'

export function SearchControls() {
  return (
    <>
      <DataTableSearchInput aria-label="Search" render={<SearchInput />} />
      <DataTableClearFilterButton render={<Button />}>Clear filters</DataTableClearFilterButton>
    </>
  )
}
```

```vue [Vue]
<template>
  <DataTableSearchInput aria-label="Search">
    <template #render="{ props }">
      <SearchInput v-bind="props" />
    </template>
  </DataTableSearchInput>
  <DataTableClearFilterButton>
    <template #render="{ props }">
      <Button v-bind="props">Clear filters</Button>
    </template>
  </DataTableClearFilterButton>
</template>

<script setup lang="ts">
import { DataTableClearFilterButton, DataTableSearchInput } from '@merq/datatable/vue'
import SearchInput from './SearchInput.vue'
import Button from './Button.vue'
</script>
```

```vue [Vue + Reka UI]
<template>
  <DataTableSearchInput as-child aria-label="Search">
    <SearchInput />
  </DataTableSearchInput>
  <DataTableClearFilterButton as-child>
    <Button>Clear filters</Button>
  </DataTableClearFilterButton>
</template>

<script setup lang="ts">
import { DataTableClearFilterButton, DataTableSearchInput } from '@merq/datatable/vue/reka'
import SearchInput from './SearchInput.vue'
import Button from './Button.vue'
</script>
```

:::

For an input with its own value or event convention, such as a picker that submits only when confirmed, `DataTableSearch` exposes `modelValue` and `update` through its render function in React or its default slot in Vue. Call `update(text)` when the picker commits the search.

## One popover per filter

The example toolbar wraps each registered control in a local `FilterPopover`. Its button shows the filter title and a summary of the current selection. Open it to edit that filter, or choose **Clear selection** to reset just that filter. Escape closes the panel and returns focus to its button.

Pass the current control to the `filter` prop of `DataTableClearFilterButton`. The button appears when that filter has an applied value. Clearing it preserves the search and the other filters. Omit `filter` on the toolbar button to reset all filters together.

Choose the placement in your toolbar. The same `DataTableFilter` can also sit inside a shared panel or directly on the page.

::: code-group

<<< ../playground/resources/js/react/components/datatable/filters/FilterPopover.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/filters/FilterPopover.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/filters/FilterPopover.vue [Vue + Reka UI]

:::

## Select control

The registered `SelectFilter` receives the label, available options, current selection and an `update` action. This picker uses radio buttons for a single choice and searchable checkboxes for multiple choices. Searching the options keeps the current selection.

::: code-group

<<< ../playground/resources/js/react/components/datatable/filters/SelectFilter.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/filters/SelectFilter.vue [Vue]

<<< ../playground/resources/js/vue/components/datatable/filters/SelectFilter.vue [Vue + Reka UI]

:::

## Range control

Use `operator` and `setOperator` for the comparison picker. When `isInterval` is true, bind the two inputs to `from` and `to`. For a single comparison, bind one input to `operand`. Each binding supplies the type, value and edit handler.

::: code-group

<<< ../playground/resources/js/react/components/datatable/filters/RangeFilter.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/filters/RangeFilter.vue [Vue]

<<< ../playground/resources/js/vue/components/datatable/filters/RangeFilter.vue [Vue + Reka UI]

:::

</SyncedCodeGroups>

<script setup>
import SyncedCodeGroups from './.vitepress/components/SyncedCodeGroups.vue'
</script>
