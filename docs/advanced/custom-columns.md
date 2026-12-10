# Custom columns

To change how an existing column looks, use `renderUsing()` to choose a frontend component and `withProps()` to pass any extra props it needs. See the [status badge example](../columns.md#choose-a-different-renderer).

Create a custom PHP column when several tables need the same logic for turning a row's data into component props. For example, an `Email` column can pass an address from any record to the same frontend component.

## Define the column and its props

Extend `Merq\DataTable\Column` and implement `component()` and `toView()`. Here, the renderer is `DataTable::Columns/Email` and its contract is a single `label` prop containing the user's email address.

<<< ../../playground/app/Tables/Columns/Email.php

In `toView($value, $resource)`, `$value` is the value of this cell and `$resource` is the record for the entire row. For example, with `Email::make('Contact email', 'email')` on an Eloquent table of users, `$resource` is the current `User` model and `$value` is its email address, such as `ada@example.com`. The example passes that address to the component as `label`. If the component also needs the user's name, you can pass `$resource->name` as another prop.

For a [footer summary](../columns.md#add-a-footer-summary), `toView()` receives the summary result as `$value` and `null` as `$resource`.

## Add the renderer

Place `Email.tsx` or `Email.vue` in `Components/DataTable/Columns`. The [component resolver](../installation.md#registering-components) registers it under the name returned by `component()`. Use the prop names from `toView()` in the component.

::: code-group

<<< ../../playground/resources/js/Components/DataTable/Columns/Email.tsx [React]

<<< ../../playground/resources/js/Components/DataTable/Columns/Email.vue [Vue]

<<< ../../playground/resources/js/Components/DataTable/Columns/Email.vue [Vue + Reka UI]

:::

## Use the column

Include the custom column in the array returned by your table's `columns()` method. It supports the same attribute lookup and helpers as any other column. Here, `Email` reads the record's `email` attribute and `link()` makes the address open in the user's email client.

```php
use App\Tables\Columns\Email;

Email::make('Contact email', 'email')
    ->name('email')
    ->link(fn ($record, $email) => 'mailto:'.$email, external: true);
```

