export interface Material {
  id: number
  name: string
  price_per_kg: number | null
  density: number | null
  color: string | null
  active: boolean
  projects_count?: number
  created_at: string | null
  updated_at: string | null
}

export interface MaterialPayload {
  name: string
  price_per_kg: number | null
  density: number | null
  color: string | null
  active: boolean
}
