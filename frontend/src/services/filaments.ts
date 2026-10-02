import type { ApiMessage, ApiResource } from '@/types/api'
import type { Filament, FilamentMovement, FilamentPayload } from '@/types/filament'
import { api } from './api'

export const filamentsService = {
  async list(search = ''): Promise<Filament[]> {
    const { data } = await api.get<ApiResource<Filament[]>>('/filaments', {
      params: { search: search || undefined },
    })
    return data.data
  },

  async create(payload: FilamentPayload): Promise<Filament> {
    const { data } = await api.post<ApiResource<Filament>>('/filaments', payload)
    return data.data
  },

  async update(id: number, payload: FilamentPayload): Promise<Filament> {
    const { data } = await api.put<ApiResource<Filament>>('/filaments/' + id, payload)
    return data.data
  },

  async adjust(id: number, quantity: number): Promise<Filament> {
    const { data } = await api.post<ApiResource<Filament>>('/filaments/' + id + '/adjust', { quantity })
    return data.data
  },

  async movements(id: number): Promise<FilamentMovement[]> {
    const { data } = await api.get<ApiResource<FilamentMovement[]>>('/filaments/' + id + '/movements')
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/filaments/' + id)
    return data.message
  },
}
