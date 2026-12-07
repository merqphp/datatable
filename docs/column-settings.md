# Table settings

## Set column widths

Define the starting layout on the columns. Widths are in pixels and also work on tables without saved preferences.

```php
$table->withColumns([
    Text::make('ID')->fixedWidth(72),
    Text::make('Name')->defaultWidth(180)->minWidth(120)->maxWidth(320),
    Text::make('Email')->grow()->minWidth(220),
]);
```

ID stays at 72 px and has no resize handle. Name starts at 180 px and can be resized between 120 and 320 px. Email takes the remaining space and keeps at least 220 px. Multiple growing columns share spare space equally. When one reaches its maximum, the others share the remainder.

Pass the width available to **data columns** to the root's `availableWidth` prop. Measure the scroll container and subtract the space your selection and action columns occupy. Render each heading at `column.width` and allow horizontal scrolling when the columns exceed the container.

Dragging a growing column gives it a personal pixel width. **Restore widths** clears manual sizes, including those of hidden columns, and returns growing columns to automatic sizing. **Restore full layout** also restores visibility and order.

## Remember a personal layout

Give the table a stable key and the configurable columns stable names. Guests and signed-in users can save visibility, order and widths in the current browser’s local storage without a migration or a save route.

```php
$table = Table::make($directory)
    ->rememberLayout('staff.directory')
    ->withColumns([
        Text::make('Name')->name('name'),
        Text::make('Email')->name('email'),
        Text::make('Team')->name('team'),
    ]);
```

Each table has one guest layout per browser profile and a separate layout for each signed-in account. Signing out restores the guest layout. Use the same table key across React and Vue to share the layout on the same origin. Clearing the site’s browser data removes its saved layouts.

## Use your own server store

Pass your application's store class when preferences belong in an existing account profile or session:

```php
$table->rememberLayout('staff.directory', store: UserSettingsLayoutStore::class);
```

Implement `Merq\DataTable\Contracts\LayoutStore`. Laravel resolves the store for signed-in accounts. Guests continue to save their layout in the browser.

| Operation | Responsibility |
| --- | --- |
| `load($user, $key)` | Return the ordered layout for this account and table, or an empty array for defaults. |
| `save($user, $key, $layout)` | Replace the saved list. Each entry contains a string `id`, a boolean `visible` and a nullable integer `width` in pixels. |
| `forget($user, $key)` | Remove the saved preference on reset. |

For a server store, handle PUT on the directory page or on the root's `submitTo` URL. Rebuild the same table, call `$table->saveLayout($request)` and redirect back to the directory. The package validates submitted columns and preserves temporarily unavailable columns before calling the store. The editor works the same way with either storage option.

## Compose the editor

`useDataTableCommands()` exposes a `layout` control when settings are available. Use the editor to show or hide columns. Call `save()` to apply visibility, `resetWidths()` to restore only widths, or `reset()` to restore the full layout.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableSettings.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableSettings.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableSettings.vue [Vue + Reka UI]

:::

The Vue examples share the visibility controls inside the popover.

<<< ../playground/resources/js/vue/components/DataTableSettingsFields.vue

## Move and resize columns in the header

Place `DataTableColumnReorderHandle` beside the column title. Drag its grip onto another data heading to move the column there. The order is saved on release. The focused grip also accepts the left and right arrow keys. Escape cancels a drag.

Place `DataTableColumnResizeHandle` beside the sort button inside each data column heading and pass it the same `column`. Position the handle along the edge of the heading and give it a hit area with `cursor-col-resize` and `touch-none`. Dragging the edge updates the width and saves it on release. A focused handle also accepts the left and right arrow keys.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableHeading.tsx [React]

<<< ../playground/resources/js/vue/components/datatable/DataTableHeading.vue [Vue]

<<< ../playground/resources/js/vue/components/reka/DataTableHeading.vue [Vue + Reka UI]

:::

Use the root's columns for the header, row cells for the body and footer columns for summaries. They follow the saved layout. Apply `column.width` in your own table markup. New columns appear in their default order after saved columns. A conditional column returns to its saved position when it becomes available again. Hiding a column in personal settings only changes its presentation. To withhold a column's data, use the table's server-side column definitions and display conditions.
