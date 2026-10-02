import { useCallback, useEffect, useRef, useState } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { ordersService } from '@/services/orders'
import type { Order, OrderStatusFilter } from '@/types/order'

export interface UseOrdersResult {
  orders: Order[]
  loading: boolean
  error: string | null
  refresh: () => Promise<void>
}

export function useOrders(filters: { search: string; status: OrderStatusFilter }): UseOrdersResult {
  const { search, status } = filters
  const [orders, setOrders] = useState<Order[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const requestId = useRef(0)

  const refresh = useCallback(async () => {
    const id = ++requestId.current
    setLoading(true)
    setError(null)
    try {
      const result = await ordersService.list({ search, status })
      if (id === requestId.current) setOrders(result)
    } catch (err) {
      if (id === requestId.current) setError(getErrorMessage(err, 'Não foi possível carregar os pedidos.'))
    } finally {
      if (id === requestId.current) setLoading(false)
    }
  }, [search, status])

  useEffect(() => {
    void refresh()
  }, [refresh])

  return { orders, loading, error, refresh }
}
