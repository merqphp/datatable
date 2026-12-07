# Table actions

Register an action on the table that owns it. A row action receives the original record even if checkbox selection is disabled. Call `bulk()` to place an action on the current selection. **Select all** includes eligible records on other pages and preserves unchecked exceptions.

```php
use Illuminate\Http\Request;
use Merq\DataTable\Action;

$table->action(Action::link('detail', 'Open detail', fn ($user) => route('users.show', $user)))
    ->action(Action::event('inspect', 'Inspect user', 'directory:inspect'))
    ->action(Action::server('deactivate', 'Deactivate selected', $deactivateUsers)
        ->bulk()
        ->can(fn (Request $request) => $request->user()?->can('manage-directory') ?? false)
        ->forRows(fn ($user) => $user->active)
        ->confirm('Deactivate the selected users?'));
```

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
