import type { ApiMessage, ApiResource } from '@/types/api'
import type { Material, MaterialPayload } from '@/types/material'
import { api } from './api'

export const materialsService = {
  async list(options: { activeOnly?: boolean } = {}): Promise<Material[]> {
    const { data } = await api.get<ApiResource<Material[]>>('/materials', {
      params: options.activeOnly ? { active: 1 } : undefined,
    })
    return data.data
  },

  async create(payload: MaterialPayload): Promise<Material> {
    const { data } = await api.post<ApiResource<Material>>('/materials', payload)
    return data.data
  },

  async update(id: number, payload: MaterialPayload): Promise<Material> {
    const { data } = await api.put<ApiResource<Material>>('/materials/' + id, payload)
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/materials/' + id)
    return data.message
  },
}
