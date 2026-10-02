import { useCallback, useEffect, useRef, useState } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { productsService } from '@/services/products'
import type { Product, ProductFilters } from '@/types/product'

export interface UseProductsResult {
  products: Product[]
  categories: string[]
  loading: boolean
  error: string | null
  refresh: () => Promise<void>
}

export function useProducts(filters: ProductFilters = {}): UseProductsResult {
  const { search = '', category = null, active = false, low_stock = false } = filters
  const [products, setProducts] = useState<Product[]>([])
  const [categories, setCategories] = useState<string[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  // Descarta respostas antigas quando os filtros mudam rapidamente.
  const requestId = useRef(0)

  const refresh = useCallback(async () => {
    const id = ++requestId.current
    setLoading(true)
    setError(null)
    try {
      const result = await productsService.list({ search, category, active, low_stock })
      if (id !== requestId.current) return
      setProducts(result.products)
      setCategories(result.categories)
    } catch (err) {
      if (id === requestId.current) setError(getErrorMessage(err, 'Não foi possível carregar os produtos.'))
    } finally {
      if (id === requestId.current) setLoading(false)
    }
  }, [search, category, active, low_stock])

  useEffect(() => {
    void refresh()
  }, [refresh])

  return { products, categories, loading, error, refresh }
}
