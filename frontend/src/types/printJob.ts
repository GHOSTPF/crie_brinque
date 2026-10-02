export type PrintJobStatus = 'success' | 'partial' | 'failed'

/** Cálculo de perdas e custos da bandeja (feito pelo backend). */
export interface PrintJobResult {
  status: PrintJobStatus
  grams: {
    /** Peças (proporcional ao progresso). */
    model: number
    /** Trocas de cor × purga da impressora. */
    purge: number
    /** Suportes, brim, torre... */
    waste: number
    total: number
    /** Gramas nas peças boas. */
    good: number
    /** Gramas nas peças que falharam. */
    failed: number
    /** total − good */
    lost: number
  }
  efficiency_percent: number
  minutes_used: number
  costs: {
    filament: number
    printing: number
    energy: number
    maintenance: number
    total: number
    expected_per_piece: number
    per_good_piece: number | null
    /** Dinheiro perdido com as falhas. */
    loss: number
    /** Gramas perdidas × preço/kg. */
    lost_filament: number
  }
  filament_price_kg: number
}

export interface PrintJob {
  id: number
  name: string
  printed_at: string
  printer_id: number
  printer: { id: number; name: string; purge_grams_per_change: number }
  product_id: number | null
  product: { id: number; name: string } | null
  material_id: number | null
  material: { id: number; name: string; color: string | null } | null
  /** Filamentos baixados do estoque (auto = recebeu o restante do total). */
  filaments: { filament_id: number | null; name: string; color_hex: string | null; grams: number; auto: boolean }[]
  pieces_planned: number
  pieces_ok: number
  pieces_failed: number
  grams_per_piece: number
  waste_grams: number
  color_changes: number
  print_time_minutes: number
  progress_percent: number
  notes: string | null
  result: PrintJobResult
  created_at: string | null
  updated_at: string | null
}

export interface PrintJobPayload {
  printer_id: number
  product_id: number | null
  material_id: number | null
  name: string | null
  printed_at: string
  pieces_planned: number
  pieces_ok: number
  grams_per_piece: number
  waste_grams: number | null
  color_changes: number | null
  print_time_minutes: number
  progress_percent: number | null
  notes: string | null
  /** Filamentos para dar baixa no estoque. grams nulo = restante do total. */
  filaments: PrintJobFilamentPayload[]
}

export interface PrintJobFilamentPayload {
  filament_id: number
  grams: number | null
}

export type PrintJobPreviewPayload = Omit<PrintJobPayload, 'name' | 'printed_at' | 'notes' | 'filaments'>

export interface PrintJobFilters {
  search?: string
  printer?: number | null
  status?: PrintJobStatus | null
  from?: string | null
  to?: string | null
}

export interface PrintJobTotals {
  jobs: number
  jobs_success: number
  jobs_partial: number
  jobs_failed: number
  pieces_planned: number
  pieces_ok: number
  pieces_failed: number
  minutes: number
  total_grams: number
  good_grams: number
  failed_grams: number
  purge_grams: number
  waste_grams: number
  lost_grams: number
  total_cost: number
  loss_cost: number
  lost_filament_cost: number
  success_rate: number | null
  piece_success_rate: number | null
  efficiency_percent: number | null
  cost_per_good_piece: number | null
}

export interface PrintJobSummary {
  totals: PrintJobTotals
  printers: (PrintJobTotals & { id: number; name: string })[]
}

export interface PrintJobList {
  jobs: PrintJob[]
  summary: PrintJobSummary
}
