export interface Printer {
  id: number
  name: string
  /** Chave do modelo pré-cadastrado ou "custom". */
  model: string
  model_label: string | null
  brand: string | null
  bed_width_mm: number
  bed_depth_mm: number
  max_height_mm: number
  edge_margin_mm: number
  /** Nulo = consumo das configurações. */
  power_watts: number | null
  /** Nulo = valor da hora das configurações. */
  hourly_rate: number | null
  color_slots: number
  purge_grams_per_change: number
  active: boolean
  notes: string | null
  print_jobs_count?: number
  connection: PrinterConnectionInfo
  created_at: string | null
  updated_at: string | null
}

export type PrinterConnectionTypeValue = 'manual' | 'bambu_lan' | 'flashforge_http' | 'moonraker' | 'simulator'

export interface PrinterConnectionInfo {
  type: PrinterConnectionTypeValue
  label: string
  host: string | null
  port: number | null
  effective_port: number | null
  serial_number: string | null
  /** O código nunca volta da API; só se existe. */
  has_access_code: boolean
  last_status: PrinterLiveStatus | null
  last_seen_at: string | null
  last_error: string | null
}

export interface PrinterConnectionType {
  value: PrinterConnectionTypeValue
  label: string
  default_port: number | null
  requires_host: boolean
  requires_serial: boolean
  requires_access_code: boolean
  help: string | null
}

export type PrinterState = 'idle' | 'preparing' | 'printing' | 'paused' | 'finished' | 'failed' | 'cancelled' | 'offline' | 'unknown'

/** Leitura da impressora no formato comum (PrinterSnapshot no backend). */
export interface PrinterLiveStatus {
  online: boolean
  state: PrinterState
  raw_state: string | null
  job: {
    progress_percent: number | null
    file_name: string | null
    current_layer: number | null
    total_layers: number | null
    elapsed_minutes: number | null
    remaining_minutes: number | null
    filament_grams: number | null
  }
  temperatures: {
    nozzle: number | null
    nozzle_target: number | null
    bed: number | null
    bed_target: number | null
  }
  device: {
    name: string | null
    firmware: string | null
    serial_number: string | null
    model_key: string | null
    model_name: string | null
    bed_width_mm: number | null
    bed_depth_mm: number | null
    max_height_mm: number | null
  }
  slots: { slot: number; type: string | null; color: string | null; loaded: boolean }[]
  error: string | null
  fetched_at: string
}

export interface PrinterStatusResponse {
  status: PrinterLiveStatus
  /** Última leitura boa (continua disponível se a impressora sair do ar). */
  last_status: PrinterLiveStatus | null
  last_seen_at: string | null
}

export interface PrinterConnectionPayload {
  connection_type: PrinterConnectionTypeValue
  host: string | null
  port: number | null
  serial_number: string | null
  /** Vazio na edição mantém o código salvo. */
  access_code: string | null
}

export interface PrinterProbeResult {
  status: PrinterLiveStatus
  suggestion: Partial<PrinterPayload>
}

export interface PrinterPayload extends PrinterConnectionPayload {
  name: string
  model: string
  brand: string | null
  bed_width_mm: number
  bed_depth_mm: number
  max_height_mm: number
  edge_margin_mm: number | null
  power_watts: number | null
  hourly_rate: number | null
  color_slots: number | null
  purge_grams_per_change: number | null
  active: boolean
  notes: string | null
}

/** Modelo pré-cadastrado (GET /printers/models). */
export interface PrinterModel {
  key: string
  brand: string
  name: string
  bed_width_mm: number
  bed_depth_mm: number
  max_height_mm: number
  edge_margin_mm: number
  power_watts: number
  color_slots: number
  purge_grams_per_change: number
  color_system: string | null
}

export interface PlateCapacityPayload {
  width_mm: number
  depth_mm: number
  height_mm: number
  spacing_mm: number | null
  weight_grams: number | null
  print_time_minutes: number | null
  material_id: number | null
}

export interface PlateCapacityResult {
  capacity: {
    columns: number
    rows: number
    pieces: number
    rotated: boolean
    fits_height: boolean
    usable_width_mm: number
    usable_depth_mm: number
    area_usage_percent: number
  }
  spacing_mm: number
  /** Estimativa da bandeja cheia (quando peso e tempo foram informados). */
  plate: {
    pieces: number
    grams: number
    minutes: number
    cost: number
    cost_per_piece: number
  } | null
}
