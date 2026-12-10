import {
  defineAsyncComponent,
  inject,
  type App,
  type Component,
  type InjectionKey,
  type Plugin,
} from 'vue'
import { mapComponentFiles } from '../shared/components'
import type { DataTableComponents, DataTableOptions } from './types'

const dataTableComponentsKey: InjectionKey<DataTableComponents> = Symbol('DataTableComponents')

export function resolveComponents(
  files: Record<string, () => Promise<unknown>>,
): DataTableComponents {
  return mapComponentFiles<Component>(files, (load) => defineAsyncComponent(load))
}

function install(app: App, { components }: DataTableOptions) {
  app.provide(dataTableComponentsKey, components)
}

export const DataTablePlugin: Plugin<[DataTableOptions]> = { install }

export function createDataTable(options: DataTableOptions): Plugin<[]> {
  return { install: (app) => install(app, options) }
}

export function useDataTableComponents(): DataTableComponents {
  return inject(dataTableComponentsKey, {})
}
