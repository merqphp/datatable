import { router } from '@inertiajs/react'
import { useEffect, useMemo, useRef } from 'react'
import { createFilter, type FilterOptions } from '../shared/filter'

export function useFilter(options: FilterOptions) {
  const current = useRef<FilterOptions>(options)
  const filter = useMemo(() => createFilter(router, () => current.current), [])

  useEffect(() => {
    current.current = options
  })

  useEffect(() => filter.listen(), [filter])

  return filter
}
