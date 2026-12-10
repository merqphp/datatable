import { lazy, Suspense, type ComponentType } from 'react'
import { mapComponentFiles } from '../shared/components'
import type { DataTableComponents } from './types'

export function resolveComponents(
  files: Record<string, () => Promise<unknown>>,
): DataTableComponents {
  return mapComponentFiles<ComponentType<any>>(files, (load) => {
    const Component = lazy(async () => ({ default: await load() }))
    return (props) => (
      <Suspense fallback={null}>
        <Component {...props} />
      </Suspense>
    )
  })
}
