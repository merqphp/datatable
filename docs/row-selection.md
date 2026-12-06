# Row resources and selection

Use `mapResource()` to choose which row data your frontend can read. A table sends its cell values by default. Adding a mapper gives each row a `resource` as well. For example, a product picker can display formatted cells while returning just the product ID and name to the application.

```php
$table = ProductTable::make(Product::query())
    ->mapResource(fn (Product $product) => [
        'id' => $product->getKey(),
        'name' => $product->name,
    ])
    ->selectable(fn (Product $product) => $product->available);
```

`selectable()` allows every row to be selected. Supply a predicate to disable selection for individual rows. A mapper can also return a Laravel JSON resource, such as `new ProductResource($product)`. You can enable selection without mapping resources, or map resources for use in `row.resource` without enabling selection.

Selection tracks each row by its model key or collection key. Use `keyBy('sku')` or `keyBy(fn ($row) => …)` to choose a stable, unique string or integer. For a list of arrays, an explicit key such as `keyBy('id')` keeps the selection attached to the same record across reloads. Use strings for integer identifiers outside JavaScript’s safe integer range.

## Select visible rows or all matching records

Open the checkbox in the header and choose a selection:

- **Select all** selects every eligible record matching the current search and filters, including records on other pages.
- **Select visible** replaces the selection with the eligible rows on the current page. After **Select all**, choosing **Select visible** keeps those rows checked and clears the selection on other pages.
- **Clear selection** clears the selection across all pages.

Bind the menu trigger to `selection.headerCheckbox.label` and `selection.headerCheckbox.disabled`. Its `state` is `checked`, `mixed` or `unchecked`. Use `canSelectPage` for **Select visible**, `canSelectAll` for **Select all**, and `hasSelection` to show **Clear selection**. If the current page has no eligible rows, **Select all** remains available when there are other pages. An empty result offers no rows to select.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableSelectionMenu.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableSelectionMenu.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableSelectionMenu.vue [Vue + Reka UI]

:::

Use `DataTableSelectionCheckbox` with a `row` to change that row’s selection individually. Deselecting a row after **Select all** records an exception. Selection survives sorting, paging and page-size changes. Changing an active search or filter starts a fresh selection.

## Read and control the selection

Inside the table, use the root slot’s `selection` or call `useDataTableSelection<ProductResource>()` in a child component. The Vue composable returns a computed ref. `selection.rows` and `selection.resources` give you the selected rows and mapped resources currently loaded in the browser.

`selection.value` is the complete, serializable selection to pass to your application. It contains a table scope and either explicit `keys` or `mode: 'all'` with an `except` list. Use `selectPage()`, `selectAll()` and `clear()` for the three popover commands. Use `toggle(key)` or `togglePage()` when a checkbox should preserve selections outside that row or page. `pageSelected` describes the visible page. `allSelected` means every matching record is selected with no exceptions.

To open a picker with rows already checked, pass `defaultSelection={[12, 27]}` to the React root or `:default-selection="[12, 27]"` in either Vue variant. The root reads those keys once on mount and manages subsequent edits. Keys can refer to later pages. Disabled rows are skipped when loaded, and changing the filter scope clears the selection. You can also pass a saved `DataTableSelectionValue` for the current scope.

To own the selection in a parent, use `selection` and `onSelectionChange` in React or `v-model:selection` in Vue. Store a `DataTableSelectionValue`. To preselect specific rows, initialize it with `{ mode: 'explicit', keys: [...], scope: table.selectionScope! }` on a selectable table.

## Resolve selected records in Laravel

Send `selection.value` as the `selection` request field and retain the table’s current filter and search query parameters on the request URL. Rebuild the same table with the application's authorized source and pass the descriptor to `selectedItems()`. For example, a project directory can configure its table in one factory used both to display it and to read the selection.

```php
$table = $this->projectDirectory($project);
$input = $request->validate(['selection' => ['required', 'array']]);

$users = $table->selectedItems($input['selection'], $request);
$emailsByUser = $users->map(fn (User $user) => $user->email);
```

`selectedItems()` returns a Laravel lazy collection of original records keyed by their table row keys. It reapplies the table’s search, filters and `selectable()` rule across the result set. It resolves against current data, so a newly matching record is included in an all-records selection, and a record that became ineligible is skipped. Eloquent and Scout read results incrementally. Scout’s index must support the requested result window.

If the same table class serves different datasets, give each a stable identity such as `->selectionScope('project:'.$project->getKey())`. Use the same identity when resolving the selection. A descriptor from another scope or filter combination raises a validation error.
