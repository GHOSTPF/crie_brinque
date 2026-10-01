import type { ApiResource } from '@/types/api'
import type { LoginCredentials, LoginResponse, User } from '@/types/user'
import { api, tokenStorage } from './api'

export const authService = {
  async login(credentials: LoginCredentials): Promise<User> {
    const { data } = await api.post<LoginResponse>('/login', {
      ...credentials,
      device_name: 'printcost3d-web',
    })
    tokenStorage.set(data.token)
    return data.user
  },

  async logout(): Promise<void> {
    try {
      await api.post('/logout')
    } finally {
      tokenStorage.clear()
    }
  },

  async me(): Promise<User> {
    const { data } = await api.get<ApiResource<User>>('/user')
    return data.data
  },

  hasToken(): boolean {
    return tokenStorage.get() !== null
  },
}
