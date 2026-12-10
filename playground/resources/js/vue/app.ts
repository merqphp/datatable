import '../../css/app.css'
import { createDataTable, resolveComponents } from '@merq/datatable/vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createApp, h, type DefineComponent } from 'vue'

const dataTable = createDataTable({
  components: resolveComponents(
    import.meta.glob('../Components/DataTable/{Columns,Filters}/**/*.vue'),
  ),
})

createInertiaApp({
  resolve: (name) =>
    resolvePageComponent<DefineComponent>(
      `./pages/${name}.vue`,
      import.meta.glob<DefineComponent>('./pages/**/*.vue', { import: 'default' }),
    ),
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .use(dataTable)
      .mount(el)
  },
})
