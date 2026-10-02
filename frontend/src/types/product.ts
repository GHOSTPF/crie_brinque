import type { ProjectCosts, ProjectMaterialSummary } from '@/types/project'

export interface Product {
  id: number
  name: string
  sku: string | null
  category: string | null
  description: string | null
  photo_url: string | null
  material_id: number | null
  material?: ProjectMaterialSummary | null
  color: string | null
  width_mm: number | null
  height_mm: number | null
  depth_mm: number | null
  weight_grams: number
  print_time_minutes: number
  parts_count: number
  infill_percent: number | null
  layer_height_mm: number | null
  age_range: string | null
  /** Preços informados (null = usar o sugerido). */
  wholesale_price: number | null
  retail_price: number | null
  /** Preços efetivos: informados ou sugeridos pelo cálculo de custos. */
  effective_wholesale_price: number
  effective_retail_price: number
  /** Custos por unidade e preços sugeridos, calculados pelo backend. */
  costs: ProjectCosts
  stock_quantity: number
  min_stock: number
  low_stock: boolean
  active: boolean
  order_items_count?: number
  created_at: string | null
  updated_at: string | null
}

export interface ProductPayload {
  name: string
  sku: string | null
  category: string | null
  description: string | null
  material_id: number | null
  color: string | null
  width_mm: number | null
  height_mm: number | null
  depth_mm: number | null
  weight_grams: number
  print_time_minutes: number
  parts_count: number
  infill_percent: number | null
  layer_height_mm: number | null
  age_range: string | null
  wholesale_price: number | null
  retail_price: number | null
  min_stock: number | null
  active: boolean
}

export interface ProductFilters {
  search?: string
  category?: string | null
  active?: boolean
  low_stock?: boolean
}

export interface ProductList {
  products: Product[]
  categories: string[]
}

export interface StockMovement {
  id: number
  product_id: number
  order_id: number | null
  quantity: number
  balance_after: number
  reason: string
  user?: string | null
  created_at: string | null
}
