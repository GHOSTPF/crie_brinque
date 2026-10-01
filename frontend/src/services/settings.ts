import type { ApiResource } from '@/types/api'
import type { Setting } from '@/types/setting'
import { api } from './api'

export const settingsService = {
  async get(): Promise<Setting> {
    const { data } = await api.get<ApiResource<Setting>>('/settings')
    return data.data
  },

  async update(payload: Setting): Promise<Setting> {
    const { data } = await api.put<ApiResource<Setting>>('/settings', payload)
    return data.data
  },
}
