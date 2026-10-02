import type { ApiMessage, ApiResource } from '@/types/api'
import type { Order, OrderPayload, OrderStatus, OrderStatusFilter } from '@/types/order'
import { api } from './api'

export const ordersService = {
  async list(filters: { search?: string; status?: OrderStatusFilter } = {}): Promise<Order[]> {
    const { data } = await api.get<ApiResource<Order[]>>('/orders', {
      params: {
        search: filters.search || undefined,
        status: filters.status && filters.status !== 'all' ? filters.status : undefined,
      },
    })
    return data.data
  },

  async create(payload: OrderPayload): Promise<Order> {
    const { data } = await api.post<ApiResource<Order>>('/orders', payload)
    return data.data
  },

  async update(id: number, payload: OrderPayload): Promise<Order> {
    const { data } = await api.put<ApiResource<Order>>('/orders/' + id, payload)
    return data.data
  },

  async updateStatus(id: number, status: OrderStatus): Promise<Order> {
    const { data } = await api.patch<ApiResource<Order>>('/orders/' + id + '/status', { status })
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/orders/' + id)
    return data.message
  },
}
