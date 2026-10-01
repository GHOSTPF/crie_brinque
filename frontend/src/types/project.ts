export type ProjectStatus = 'pending' | 'printing' | 'completed'

export const PROJECT_STATUSES: readonly ProjectStatus[] = ['pending', 'printing', 'completed']

export const PROJECT_STATUS_LABELS: Record<ProjectStatus, string> = {
  pending: 'Pendente',
  printing: 'Em andamento',
  completed: 'Concluído',
}

/** Custos por unidade, calculados exclusivamente pelo backend. */
export interface ProjectCosts {
  filament: number
  printing: number
  energy: number
  maintenance: number
  final: number
  wholesale: number
  retail: number
}

export interface AppliedParameters {
  filament_price_kg: number
  wholesale_profit_margin: number
  retail_profit_margin: number
}

export interface ProjectMaterialSummary {
  id: number
  name: string
  color: string | null
}

export interface Project {
  id: number
  name: string
  description: string | null
  material_id: number
  material?: ProjectMaterialSummary
  weight_grams: number
  print_time_minutes: number
  quantity: number
  status: ProjectStatus
  status_label: string
  wholesale_profit_margin: number | null
  retail_profit_margin: number | null
  costs: ProjectCosts
  applied_parameters: AppliedParameters
  created_at: string | null
  updated_at: string | null
}

export interface ProjectPayload {
  name: string
  description: string | null
  material_id: number
  weight_grams: number
  print_time_minutes: number
  quantity: number
  status: ProjectStatus
  wholesale_profit_margin: number | null
  retail_profit_margin: number | null
}

export interface CostPreviewPayload {
  weight_grams: number
  print_time_minutes: number
  material_id: number | null
  wholesale_profit_margin: number | null
  retail_profit_margin: number | null
}

export interface CostPreview {
  costs: ProjectCosts
  applied_parameters: AppliedParameters
}

/** Abas da tabela + filtros de status aceitos pela API. */
export type ProjectStatusFilter = 'active' | 'completed' | 'all' | ProjectStatus

export interface ProjectFilters {
  search: string
  material: number | null
  status: ProjectStatusFilter
}
