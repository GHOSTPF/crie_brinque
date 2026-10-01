import { useCallback, useEffect, useState } from 'react'
import { getErrorMessage, isAbortError } from '@/lib/errors'
import { projectsService } from '@/services/projects'
import type { DashboardResponse, DashboardStatistics } from '@/types/dashboard'
import type { Project, ProjectFilters } from '@/types/project'
import { useSettings } from './useSettings'

export interface UseDashboardResult {
  statistics: DashboardStatistics | null
  projects: Project[]
  /** true em qualquer requisição em andamento */
  loading: boolean
  /** true somente antes da primeira resposta */
  initialLoading: boolean
  error: string | null
  refresh: () => void
}

/**
 * Estatísticas + projetos filtrados. Recarrega automaticamente quando os
 * filtros mudam ou quando os parâmetros globais são alterados.
 */
export function useDashboard(filters: ProjectFilters): UseDashboardResult {
  const { version } = useSettings()
  const [data, setData] = useState<DashboardResponse | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [reloadKey, setReloadKey] = useState(0)

  const { search, material, status } = filters

  useEffect(() => {
    const controller = new AbortController()
    setLoading(true)
    setError(null)

    projectsService
      .dashboard({ search, material, status }, controller.signal)
      .then((response) => setData(response))
      .catch((err: unknown) => {
        if (!isAbortError(err)) setError(getErrorMessage(err, 'Não foi possível carregar o dashboard.'))
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false)
      })

    return () => controller.abort()
  }, [search, material, status, version, reloadKey])

  const refresh = useCallback(() => setReloadKey((key) => key + 1), [])

  return {
    statistics: data?.statistics ?? null,
    projects: data?.projects ?? [],
    loading,
    initialLoading: loading && data === null,
    error,
    refresh,
  }
}
