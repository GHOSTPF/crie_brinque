import { useMemo, useState } from 'react'
import type { ProjectFilters } from '@/types/project'
import { useDebounce } from './useDebounce'

export interface UseProjectFiltersResult {
  /** Valores exibidos nos controles (busca sem debounce). */
  filters: ProjectFilters
  setFilters: (filters: ProjectFilters) => void
  /** Valores enviados à API (busca com debounce). */
  queryFilters: ProjectFilters
}

export function useProjectFilters(initial: Partial<ProjectFilters> = {}): UseProjectFiltersResult {
  const [filters, setFilters] = useState<ProjectFilters>({
    search: '',
    material: null,
    status: 'active',
    ...initial,
  })

  const debouncedSearch = useDebounce(filters.search, 350)

  const queryFilters = useMemo<ProjectFilters>(
    () => ({ search: debouncedSearch, material: filters.material, status: filters.status }),
    [debouncedSearch, filters.material, filters.status],
  )

  return { filters, setFilters, queryFilters }
}
