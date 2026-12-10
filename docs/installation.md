# Installation

This guide walks you through installing DataTable in your Laravel application and setting it up for React or Vue.

## Server-side setup

Install the package via Composer. The package includes both the PHP and the frontend components.

```bash
composer require merq/datatable
```

## Client-side setup

Each Composer release ships the frontend components alongside the PHP code they work with, so updating the package keeps both in sync. To let Vite resolve those components, point the `@merq/datatable` alias at the Composer package in your `vite.config.ts`.

```ts
import { fileURLToPath } from 'node:url'
import { defineConfig } from 'vite'

export default defineConfig({
  resolve: {
    alias: {
      '@merq/datatable': fileURLToPath(new URL('./vendor/merq/datatable', import.meta.url)),
    },
  },
})
```

If you use TypeScript, add the matching path to `compilerOptions.paths` in your `tsconfig.json`.

```json
{
  "compilerOptions": {
    "paths": {
      "@merq/datatable/*": ["./vendor/merq/datatable/*"]
    }
  }
}
```

<SyncedCodeGroups>

## Organizing components

We recommend keeping your table components together, with separate directories for column renderers and filter controls.

::: code-group

```text [React]
resources/js/Components/DataTable/
├── Columns/
│   ├── Email.tsx
│   └── Text.tsx
└── Filters/
    ├── DateRange.tsx
    └── Select.tsx
```

```text [Vue]
resources/js/Components/DataTable/
├── Columns/
│   ├── Email.vue
│   └── Text.vue
└── Filters/
    ├── DateRange.vue
    └── Select.vue
```

:::

The directory and filename determine the name used in PHP. For example, the `Text` component in `Columns/` registers as `DataTable::Columns/Text`.

### Registering components

Configure DataTable once in your Inertia entry point. Pass a component map to `createDataTable()`, or build that map with `resolveComponents()` to load each component when a table first uses it.

::: code-group

```tsx [React]
import { createInertiaApp } from '@inertiajs/react'
import { createDataTable, resolveComponents } from '@merq/datatable/react'
import { createRoot } from 'react-dom/client'

const DataTableProvider = createDataTable({
  components: resolveComponents(import.meta.glob('./Components/DataTable/{Columns,Filters}/**/*.tsx')),
})

createInertiaApp({
  // ...
  setup({ el, App, props }) {
    createRoot(el).render(
      <DataTableProvider>
        <App {...props} />
      </DataTableProvider>,
    )
  },
})
```

```ts [Vue]
import { createInertiaApp } from '@inertiajs/vue3'
import { createDataTable, resolveComponents } from '@merq/datatable/vue'
import { createApp, h } from 'vue'

const dataTable = createDataTable({
  components: resolveComponents(import.meta.glob('./Components/DataTable/{Columns,Filters}/**/*.vue')),
})

createInertiaApp({
  // ...
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(dataTable)
      .mount(el)
  },
})
```

```ts [Vue + Reka UI]
import { createInertiaApp } from '@inertiajs/vue3'
import { createDataTable, resolveComponents } from '@merq/datatable/vue/reka'
import { createApp, h } from 'vue'

const dataTable = createDataTable({
  components: resolveComponents(import.meta.glob('./Components/DataTable/{Columns,Filters}/**/*.vue')),
})

createInertiaApp({
  // ...
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(dataTable)
      .mount(el)
  },
})
```

:::

</SyncedCodeGroups>

<script setup>
import SyncedCodeGroups from './.vitepress/components/SyncedCodeGroups.vue'
</script>
