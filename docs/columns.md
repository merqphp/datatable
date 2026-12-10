# Columns

A column defines a heading and the value to display for each row. Define the default columns on your table class, then add, remove, or reorder them on individual table instances as needed.

## Define the columns

Return the columns from `columns()` in the order you want them to appear. By default, each cell reads its value directly from the row using the heading in snake case. For example, `Text::make('First name')` displays the row's `first_name` attribute. To use a different attribute, pass its name as the second argument.

```php
namespace App\Tables;

use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;

class UsersTable extends Table
{
    public function columns(): array
    {
        return [
            Text::make('Name')
                ->name('name'),

            Text::make('Contact email', 'email')
                ->name('email'),
        ];
    }
}
```

A column's name is its stable identifier within the table. Give it an explicit name before adding it when you want to look it up, replace it, or position another column beside it. Otherwise the table assigns a name when it adds the column.

The first name is permanent, including an automatically assigned name. Calling `name()` again with the same name is allowed. Changing or clearing an assigned name throws a `LogicException`. Use `title()` to change the heading.

Use dot notation to read a nested attribute. For example, `Text::make('Company', 'company.name')` displays the name of the company associated with each record.

### Customize the cell value {#compute-a-cell-value}

If you want to combine attributes or format a value before displaying it, pass a closure as the second argument to `make()`. It receives the original row, such as a `User` model in an Eloquent users table.

```php
use App\Models\User;
use Merq\DataTable\Columns\Text;

Text::make('Full name', fn (User $user) => trim($user->first_name.' '.$user->last_name));

Text::make('Joined', fn (User $user) => $user->created_at?->format('Y-m-d'));
```

The first column combines two attributes into one cell. The second formats a timestamp. In both cases, the text component receives the closure's return value as its `value` prop.

## Sort by a column

Call `sortable()` to let users sort the table by a column's attribute. For a computed value, specify the attribute to sort by. Here, the Joined column displays a formatted date and sorts by the original timestamp.

```php
use App\Models\User;
use Merq\DataTable\Columns\Text;

Text::make('Name')->sortable();

Text::make('Joined', fn (User $user) => $user->created_at?->format('d M Y'))
    ->name('joined')
    ->sortable('created_at');
```

Use `defaultSort()` with the column's name to set the initial order. The direction defaults to `SortDirection::Ascending`. To show the newest records first, pass `SortDirection::Descending`.

```php
use Merq\DataTable\SortDirection;

$table->defaultSort('joined', SortDirection::Descending);
```

If `columns()` conditionally omits a column, set its default sort only when the column exists. A default sort that names a missing column raises an exception. If a registered column is hidden by `displayWhen()`, its default sort is skipped for that request.

```php
if ($table->column('team') !== null) {
    $table->defaultSort('team');
}
```

For a custom ordering rule, pass a closure to `sortable()`. It receives the source and a `SortDirection`. For example, an Eloquent table can sort by surname, then given name, passing the enum's `value` to `orderBy()` for both attributes.

```php
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\SortDirection;

Text::make('Full name', fn (User $user) => trim($user->first_name.' '.$user->last_name))
    ->sortable(fn (Builder $query, SortDirection $direction) => $query
        ->orderBy('last_name', $direction->value)
        ->orderBy('first_name', $direction->value)
    );
```

To disable sorting on one column of an existing table, call `$table->column('joined')?->withoutSorting()`. Call `$table->withoutSorting()` to disable it for the whole table.

## Link a cell

Call `link()` to make the cell's content open a URL. Pass a URL directly or build one for each row. The callback receives the original record and the resolved cell value. Return `null` to leave a particular cell as plain text.

```php
use App\Models\User;
use Merq\DataTable\Columns\Text;

Text::make('Name')
    ->link(fn (User $user) => route('users.show', $user));

Text::make('Website', 'website_url')
    ->link(fn (User $user, ?string $url) => $user->is_public ? $url : null, external: true);
```

Internal links use Inertia navigation. Pass `external: true` for a regular browser link.

## Add columns to an instance

Use `withColumns()` to extend the class definition for a particular page. In this example, the users directory keeps its name and email columns and gains a team column at the end.

```php
use App\Models\User;
use App\Tables\UsersTable;
use Merq\DataTable\Columns\Text;

$table = UsersTable::make(User::query())
    ->withColumns([
        Text::make('Team')->name('team'),
    ]);
```

`columns()` can return a PHP array, a Laravel collection such as `collect([$name, $email])`, or a `ColumnCollection`. You can pass any of these to `withColumns()`. For a single addition, use `$table->addColumn($column)`.

Adding a definition with an existing explicit name replaces that column in place. Use `title()` to change its heading. In this example, the heading becomes **Work email** and the column continues to read and sort by `email`.

```php
$table->addColumn(Text::make('Email')->name('email')->sortable());
$table->column('email')?->title('Work email');
```

## Arrange named columns

Use `withColumns()` to arrange columns on a table instance. If the table has a column named `name`, you can place Team immediately after it and put ID at the beginning.

```php
use Merq\DataTable\ColumnCollection;
use Merq\DataTable\Columns\Text;

$table->withColumns(function (ColumnCollection $columns) {
    $columns->prepend(
        Text::make('ID', 'id')->name('id'),
    );

    $columns->after(
        'name',
        Text::make('Team')->name('team'),
    );
});
```

You can also build a collection in `columns()` with `ColumnCollection::of([...])` and use the same methods there.

| Method | Effect |
| --- | --- |
| `add($column)` | Add a column at the end, or replace a named column in its current position. |
| `prepend($column)` | Place the column first. |
| `append($column)` | Place the column last. |
| `before($name, $column)` | Place the column before the named column. If the target is missing, append it. |
| `after($name, $column)` | Place the column after the named column. If the target is missing, append it. |
| `remove($name)` | Remove the named column from the collection. |

Edits made inside the callback apply to the instance. Return a new array or collection from the callback when you want to replace the entire set.

## Show a column conditionally

When a column requires permission, check it in `columns()` before building the column. Return `null` in its place to skip it. In this example, the application's `RoleSelect` column loads the current team's options only when the viewer can see roles.

```php
use App\Models\Role;
use App\Tables\Columns\RoleSelect;
use Illuminate\Support\Facades\Gate;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\Table;

class UsersTable extends Table
{
    public function columns(): array
    {
        return [
            Text::make('Name')->name('name'),

            Gate::allows('view-directory-roles')
                ? RoleSelect::make('Role', 'role_id')->options(
                    Role::query()->where('team_id', request()->user()->team_id)->pluck('name', 'id')
                )
                : null,
        ];
    }
}
```

The same pattern works with `addColumn()`, `withColumns()`, and the methods that add or position a column in a `ColumnCollection`. Each skips a `null` column and preserves the order of the others.

To keep a column defined and control when it appears, use `displayWhen()` or `displayUnless()`. Both accept a boolean or a closure that receives the filter state and the current request. You can omit the request when the condition only uses filters. Here, the verification date appears when the viewer has permission and selects **Verified**.

```php
use Illuminate\Http\Request;
use Merq\DataTable\Columns\Text;
use Merq\DataTable\FilterState;

Text::make('Verified on', 'email_verified_at')
    ->displayWhen(fn (FilterState $filters, Request $request) =>
        $request->user()?->can('view-verification-dates')
        && $filters->value('verification') === 'verified'
    );
```

Use `displayUnless()` to hide a column when the condition is true.

For a page that needs only certain named columns, use `onlyColumns(['name', 'email'])` on the instance. Use `exceptColumns('email')` to leave a named column out.

## Add a footer summary

Use `summarize()` on any column to display a value in the footer. By default, the callback receives a collection of the records on the current page. For example, the Projects column can show the total number of projects on that page.

```php
use Illuminate\Support\Collection;
use Merq\DataTable\Columns\Text;

Text::make('Projects')
    ->summarize(fn (Collection $rows) => $rows->sum('projects'));
```

Pass `all: true` to total all records matching the current search and filters. For an Eloquent table, the callback receives the filtered query. For a collection, array, or Scout source, it receives a collection of the matching records.

```php
use Illuminate\Database\Eloquent\Builder;
use Merq\DataTable\Columns\Text;

Text::make('Projects')
    ->summarize(fn (Builder $query) => $query->sum('projects'), all: true);
```

## Render a cell

Each PHP column type selects a default cell component by its registered name. For example, `Text` selects `DataTable::Columns/Text` and passes the cell's value as the `value` prop.

With the setup from [Installation](./installation.md#registering-components), `resolveComponents()` builds that name from the file path. In `Components/DataTable/Columns/Text.vue`, the `DataTable` directory supplies the namespace and `Columns/Text` is the path within it, without the extension. A React component at the same path with a `.tsx` extension gets the same name. Nested directories are part of the name, so a component in `Columns/Badges/Status` registers as `DataTable::Columns/Badges/Status`.

The following text renderer accepts an optional `placeholder` prop for missing values.

::: code-group

<<< ../playground/resources/js/Components/DataTable/Columns/Text.tsx [React]

<<< ../playground/resources/js/Components/DataTable/Columns/Text.vue [Vue]

<<< ../playground/resources/js/Components/DataTable/Columns/Text.vue [Vue + Reka UI]

:::

### Pass props to the renderer

Use `withProps()` to customize the component for one column. The text renderer still receives each row's `value`. For this column, it displays **Unassigned** when the value is null.

```php
Text::make('Team')
    ->withProps(['placeholder' => 'Unassigned']);
```

### Choose a different renderer

Use `renderUsing()` with the registered name of your component. For example, a status badge can accept the same `value` prop as the text renderer and its own `size` prop.

```php
Text::make('Status')
    ->renderUsing('DataTable::Columns/Badges/Status')
    ->withProps(['size' => 'small']);
```

To change an existing column on one table instance, look it up by name:

```php
$table->column('status')?->renderUsing('DataTable::Columns/Badges/Status');
```

The renderer and props apply to the column's cells and its footer summary, if defined. Extra props take precedence over the column's default props.

To define a reusable PHP column type with its own renderer and per-row props, see [Custom columns](./advanced/custom-columns.md).
