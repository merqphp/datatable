import { router } from '@inertiajs/vue3'
import { onMounted, onScopeDispose } from 'vue'
import { createFilter, type FilterOptions } from '../shared/filter'

export function useFilter(getOptions: () => FilterOptions) {
  const filter = createFilter(router, getOptions)
  let dispose: (() => void) | undefined

  onMounted(() => {
    dispose = filter.listen()
  })
  onScopeDispose(() => dispose?.())

  return filter
}
