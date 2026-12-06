import { inject, type InjectionKey, type Plugin } from 'vue'
import type { DataTableComponents, DataTablePluginOptions } from './types'

const dataTableComponentsKey: InjectionKey<DataTableComponents> = Symbol('DataTableComponents')

export const DataTablePlugin: Plugin<[DataTablePluginOptions]> = {
  install(app, { components }) {
    app.provide(dataTableComponentsKey, components)
  },
}

export function useDataTableComponents(): DataTableComponents {
  return inject(dataTableComponentsKey, {})
}
