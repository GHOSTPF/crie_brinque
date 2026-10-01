import { useCallback, useEffect, useMemo, useState } from 'react'
import { getErrorMessage, isAbortError } from '@/lib/errors'
import { projectsService } from '@/services/projects'
import type { Project, ProjectFilters, ProjectPayload } from '@/types/project'
import { useSettings } from './useSettings'

export interface UseProjectsResult {
  projects: Project[]
  loading: boolean
  initialLoading: boolean
  error: string | null
  refresh: () => void
}

/** Lista de projetos (GET /api/projects) com filtros. */
export function useProjects(filters: ProjectFilters): UseProjectsResult {
  const { version } = useSettings()
  const [projects, setProjects] = useState<Project[] | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [reloadKey, setReloadKey] = useState(0)

  const { search, material, status } = filters

  useEffect(() => {
    const controller = new AbortController()
    setLoading(true)
    setError(null)

    projectsService
      .list({ search, material, status }, controller.signal)
      .then((list) => setProjects(list))
      .catch((err: unknown) => {
        if (!isAbortError(err)) setError(getErrorMessage(err, 'Não foi possível carregar os projetos.'))
      })
      .finally(() => {
        if (!controller.signal.aborted) setLoading(false)
      })

    return () => controller.abort()
  }, [search, material, status, version, reloadKey])

  const refresh = useCallback(() => setReloadKey((key) => key + 1), [])

  return {
    projects: projects ?? [],
    loading,
    initialLoading: loading && projects === null,
    error,
    refresh,
  }
}

export interface ProjectMutations {
  create: (payload: ProjectPayload) => Promise<Project>
  update: (id: number, payload: ProjectPayload) => Promise<Project>
  remove: (id: number) => Promise<void>
}

/**
 * Operações de escrita. `onChange` é chamado após cada sucesso para que a
 * tela recarregue tabela e estatísticas.
 */
export function useProjectMutations(onChange: () => void): ProjectMutations {
  return useMemo<ProjectMutations>(
    () => ({
      async create(payload) {
        const project = await projectsService.create(payload)
        onChange()
        return project
      },
      async update(id, payload) {
        const project = await projectsService.update(id, payload)
        onChange()
        return project
      },
      async remove(id) {
        await projectsService.remove(id)
        onChange()
      },
    }),
    [onChange],
  )
}
