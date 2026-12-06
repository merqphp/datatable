# Data sources

Pass an Eloquent query, a Scout search, or a collection to `Table::make()`. Arrays work like collections. Your columns, cell renderers and frontend table component are the same for each source.

```php
OrderTable::make(Order::query())->searchable(['reference', 'customer_name']);
OrderTable::make(Order::search())->searchable();
OrderTable::make($orders)->searchable(['reference', 'customer_name']);
```

## Laravel Scout

Install `laravel/scout:^11.0` in the application and add Scout’s `Searchable` trait to the model. The database driver lets you try search without running an external service. [Laravel Scout setup](https://laravel.com/docs/13.x/scout#installation)

```php
$table = OrderTable::make(Order::search()->where('account_id', $account->id))
    ->searchable()
    ->perPageOptions([10, 25, 50]);
```

`searchable()` connects the table’s search input to Scout. Configure the searchable fields on the model and index. If the builder already has a search term, the table uses it until the reader enters another term. Query constraints such as the account ID remain in effect. Results keep the engine’s order until a table sort is applied.

**Filters and sorting.** For a hosted index, configure the fields used for filtering and sorting in the engine. A custom `using()` filter or sort callback receives a Scout builder. The database driver supports the table’s calendar-day and outside-range filters directly. For other engines, use a custom constraint for a two-sided **Not between** or for dates stored in an engine-specific format.

**Pagination and totals.** Scout uses numbered pages, including direct jumps. For a footer subtotal, use `summarize()` as usual. With `all: true`, the callback receives a collection of all matching models. On a hosted index this can require several searches and the complete result set must be accessible within the engine’s pagination limit. [Column summaries](./frontend-table.md#column-summaries)
