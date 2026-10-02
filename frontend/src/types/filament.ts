import type { ProjectMaterialSummary } from '@/types/project'

export interface Filament {
  id: number
  name: string
  brand: string | null
  material_id: number | null
  material?: ProjectMaterialSummary | null
  color_name: string
  color_hex: string | null
  diameter_mm: number
  spool_weight_grams: number
  /** Rolos fechados. */
  quantity: number
  /** Gramas restantes no rolo aberto. */
  open_spool_grams: number
  total_grams: number
  min_quantity: number
  low_stock: boolean
  price_per_spool: number | null
  location: string | null
  notes: string | null
  created_at: string | null
  updated_at: string | null
}

export interface FilamentMovement {
  id: number
  filament_id: number
  print_job_id: number | null
  /** Negativo = consumo, positivo = entrada/estorno. */
  grams: number
  balance_after_grams: number
  reason: string
  user?: string | null
  created_at: string | null
}

export interface FilamentPayload {
  name: string
  brand: string | null
  material_id: number | null
  color_name: string
  color_hex: string | null
  diameter_mm: number
  spool_weight_grams: number
  quantity: number
  open_spool_grams: number | null
  min_quantity: number | null
  price_per_spool: number | null
  location: string | null
  notes: string | null
}
