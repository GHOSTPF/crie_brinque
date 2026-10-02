import type { ApiMessage, ApiResource } from '@/types/api'
import type {
  PlateCapacityPayload,
  PlateCapacityResult,
  Printer,
  PrinterConnectionPayload,
  PrinterConnectionType,
  PrinterModel,
  PrinterPayload,
  PrinterProbeResult,
  PrinterStatusResponse,
} from '@/types/printer'
import { api } from './api'

export const printersService = {
  async list(activeOnly = false): Promise<Printer[]> {
    const { data } = await api.get<ApiResource<Printer[]>>('/printers', {
      params: { active: activeOnly ? 1 : undefined },
    })
    return data.data
  },

  async models(): Promise<PrinterModel[]> {
    const { data } = await api.get<ApiResource<PrinterModel[]>>('/printers/models')
    return data.data
  },

  async create(payload: PrinterPayload): Promise<Printer> {
    const { data } = await api.post<ApiResource<Printer>>('/printers', payload)
    return data.data
  },

  async update(id: number, payload: PrinterPayload): Promise<Printer> {
    const { data } = await api.put<ApiResource<Printer>>('/printers/' + id, payload)
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/printers/' + id)
    return data.message
  },

  async connectionTypes(): Promise<PrinterConnectionType[]> {
    const { data } = await api.get<ApiResource<PrinterConnectionType[]>>('/printers/connection-types')
    return data.data
  },

  /** Conecta na impressora com os dados do formulário, sem salvar. */
  async probe(payload: PrinterConnectionPayload & { printer_id?: number | null }): Promise<PrinterProbeResult> {
    const { data } = await api.post<ApiResource<PrinterProbeResult>>('/printers/probe', payload, { timeout: 30000 })
    return data.data
  },

  /** Lê a impressora agora (online=false se estiver fora do ar). */
  async status(id: number, signal?: AbortSignal): Promise<PrinterStatusResponse> {
    const { data } = await api.get<ApiResource<PrinterStatusResponse>>('/printers/' + id + '/status', { signal, timeout: 30000 })
    return data.data
  },

  async capacity(id: number, payload: PlateCapacityPayload, signal?: AbortSignal): Promise<PlateCapacityResult> {
    const { data } = await api.post<ApiResource<PlateCapacityResult>>('/printers/' + id + '/capacity', payload, { signal })
    return data.data
  },
}
