# Basics

This example builds a users directory. A Laravel table class defines what appears in the directory, and the Inertia page displays it using your application's `DataTable` component.

## Define the table

Create a PHP class that extends `Table` to define your table's columns, filters, and actions. This users directory has two text columns and a filter for the date a user joined.

```php
<?php

namespace App\Tables;

use Merq\DataTable\Columns\Text;
use Merq\DataTable\Filters\DateRange;
use Merq\DataTable\Table;

class UsersTable extends Table
{
    public function columns(): array
    {
        return [
            Text::make('Name'),
            Text::make('Email'),
        ];
    }

    public function filters(): array
    {
        return [
            DateRange::make('Joined', 'created_at'),
        ];
    }
}
```

## Pass the table to Inertia

In your controller, pass the `UsersTable` instance to the page as the `users` prop.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Tables\UsersTable;
use Inertia\Inertia;
use Inertia\Response;

class UsersController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Users/Index', [
            'users' => UsersTable::make(User::query()),
        ]);
    }
}
```

## Render the table

On the `Users/Index` page, pass `users` to the `table` prop of your local `DataTable` component. You can reuse this component on any page that receives a table. See [Compose a DataTable](./frontend-table.md#table-layout) for its implementation.

::: code-group

```tsx [React]
import type { DataTableValue } from '@merq/datatable/react'
import { DataTable } from '@/Components/DataTable'

export default function Index({ users }: { users: DataTableValue }) {
  return <DataTable table={users} />
}
```

```vue [Vue]
<template>
  <DataTable :table="users" />
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue'
import { DataTable } from '@/Components/DataTable'

defineProps<{ users: DataTableValue }>()
</script>
```

```vue [Vue + Reka UI]
<template>
  <DataTable :table="users" />
</template>

<script setup lang="ts">
import type { DataTableValue } from '@merq/datatable/vue/reka'
import { DataTable } from '@/Components/DataTable'

defineProps<{ users: DataTableValue }>()
</script>
```

:::
