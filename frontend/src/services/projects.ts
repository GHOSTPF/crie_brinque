import type { ApiMessage, ApiResource } from '@/types/api'
import type { DashboardResponse } from '@/types/dashboard'
import type {
  CostPreview,
  CostPreviewPayload,
  Project,
  ProjectFilters,
  ProjectPayload,
} from '@/types/project'
import { api } from './api'

/** Converte os filtros da UI nos parâmetros de query aceitos pela API. */
export function toQueryParams(filters: Partial<ProjectFilters>): Record<string, string | number> {
  const params: Record<string, string | number> = {}
  const search = filters.search?.trim()

  if (search) params.search = search
  if (filters.material) params.material = filters.material
  if (filters.status && filters.status !== 'all') params.status = filters.status

  return params
}

export const projectsService = {
  async list(filters: Partial<ProjectFilters> = {}, signal?: AbortSignal): Promise<Project[]> {
    const { data } = await api.get<ApiResource<Project[]>>('/projects', {
      params: toQueryParams(filters),
      signal,
    })
    return data.data
  },

  async get(id: number): Promise<Project> {
    const { data } = await api.get<ApiResource<Project>>('/projects/' + id)
    return data.data
  },

  async create(payload: ProjectPayload): Promise<Project> {
    const { data } = await api.post<ApiResource<Project>>('/projects', payload)
    return data.data
  },

  async update(id: number, payload: ProjectPayload): Promise<Project> {
    const { data } = await api.put<ApiResource<Project>>('/projects/' + id, payload)
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/projects/' + id)
    return data.message
  },

  async preview(payload: CostPreviewPayload, signal?: AbortSignal): Promise<CostPreview> {
    const { data } = await api.post<ApiResource<CostPreview>>('/projects/preview', payload, { signal })
    return data.data
  },

  async dashboard(filters: Partial<ProjectFilters>, signal?: AbortSignal): Promise<DashboardResponse> {
    const { data } = await api.get<DashboardResponse>('/dashboard', {
      params: toQueryParams(filters),
      signal,
    })
    return data
  },
}
