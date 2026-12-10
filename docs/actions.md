# Table actions

Define the actions available on every instance of a table in its `actions()` method. A row action receives the original record even if checkbox selection is disabled.

```php
use Merq\DataTable\Action;
use Merq\DataTable\Table;

class UsersTable extends Table
{
    public function actions(): array
    {
        return [
            Action::link('detail', 'Open detail', fn ($user) => route('users.show', $user)),
            Action::event('inspect', 'Inspect user', 'directory:inspect'),
        ];
    }
}
```

Use `addAction()` to add an action to one instance, or `withActions()` to add several. Reusing a name replaces the action in its original position. To customize an existing action, look it up by name with `action()`.

```php
use Illuminate\Http\Request;
use Merq\DataTable\Action;

$table->addAction(
    Action::server('deactivate', 'Deactivate selected', $deactivateUsers)
        ->bulk()
        ->can(fn (Request $request) => $request->user()?->can('manage-directory') ?? false)
        ->forRows(fn ($user) => $user->active)
);

$table->action('deactivate')?->confirm('Deactivate the selected users?');
```

Call `bulk()` to apply an action to the current selection. **Select all** includes eligible records on other pages and preserves unchecked exceptions.

A server handler receives the row and request, or a Laravel lazy collection of selected records and the request for a bulk action. If updating records can change which records match, collect the keys before updating. Use a transaction when the changes must succeed together.

On the POST route, rebuild the same table with the current user's authorized source. Call `$table->runAction($request)` and return an Inertia redirect to the directory. Laravel checks the registered action, filters, row eligibility and authorization again. `can()` controls access to the action. Its second argument is the row for a row action and `null` for a bulk action. `forRows()` narrows the records an action can operate on.

## Compose the controls

Inside the root, `useDataTableCommands()` provides `actions(row)` for that row and `actions()` for the bulk toolbar. In Vue the composable returns a computed ref. Each control supplies its label, activation handler, pending state and confirmation controls. Use the same control in a menu item or a button. A link exposes its `href` for native navigation. Event actions bubble from the control with `detail.row` or `detail.selection`.

::: code-group

<<< ../playground/resources/js/react/components/datatable/DataTableActions.tsx [React]

<<< ../playground/resources/js/vue/components/DataTableActions.vue [Vue]

<<< ../playground/resources/js/vue/components/DataTableActions.vue [Vue + Reka UI]

:::

By default the root submits to the current page with its filter query. If multiple tables share a page, pass each root a `submitTo` URL for the route that reconstructs that table. Query parameters from the page are retained. The root's `reloadOnly` prop controls which Inertia properties refresh after the redirect.
