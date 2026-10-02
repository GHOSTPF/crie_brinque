import type { ApiMessage, ApiResource } from '@/types/api'
import type { Product, ProductFilters, ProductList, ProductPayload, StockMovement } from '@/types/product'
import { api } from './api'

interface ProductListResponse extends ApiResource<Product[]> {
  meta: { categories: string[] }
}

export const productsService = {
  async list(filters: ProductFilters = {}): Promise<ProductList> {
    const { data } = await api.get<ProductListResponse>('/products', {
      params: {
        search: filters.search || undefined,
        category: filters.category || undefined,
        active: filters.active ? 1 : undefined,
        low_stock: filters.low_stock ? 1 : undefined,
      },
    })
    return { products: data.data, categories: data.meta.categories }
  },

  async create(payload: ProductPayload): Promise<Product> {
    const { data } = await api.post<ApiResource<Product>>('/products', payload)
    return data.data
  },

  async update(id: number, payload: ProductPayload): Promise<Product> {
    const { data } = await api.put<ApiResource<Product>>('/products/' + id, payload)
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/products/' + id)
    return data.message
  },

  async uploadPhoto(id: number, file: File): Promise<Product> {
    const form = new FormData()
    form.append('photo', file)
    // multipart: o navegador define o boundary (o padrão da instância é JSON).
    const { data } = await api.post<ApiResource<Product>>('/products/' + id + '/photo', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
      timeout: 60000,
    })
    return data.data
  },

  async removePhoto(id: number): Promise<Product> {
    const { data } = await api.delete<ApiResource<Product>>('/products/' + id + '/photo')
    return data.data
  },

  async adjustStock(id: number, quantity: number, reason: string | null): Promise<Product> {
    const { data } = await api.post<ApiResource<Product>>('/products/' + id + '/stock', { quantity, reason })
    return data.data
  },

  async stockMovements(id: number): Promise<StockMovement[]> {
    const { data } = await api.get<ApiResource<StockMovement[]>>('/products/' + id + '/stock-movements')
    return data.data
  },
}
