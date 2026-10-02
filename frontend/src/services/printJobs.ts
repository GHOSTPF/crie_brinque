import type { ApiMessage, ApiResource } from '@/types/api'
import type {
  PrintJob,
  PrintJobFilters,
  PrintJobList,
  PrintJobPayload,
  PrintJobPreviewPayload,
  PrintJobResult,
  PrintJobSummary,
} from '@/types/printJob'
import { api } from './api'

interface PrintJobListResponse extends ApiResource<PrintJob[]> {
  meta: { summary: PrintJobSummary }
}

export const printJobsService = {
  async list(filters: PrintJobFilters = {}): Promise<PrintJobList> {
    const { data } = await api.get<PrintJobListResponse>('/print-jobs', {
      params: {
        search: filters.search || undefined,
        printer: filters.printer || undefined,
        status: filters.status || undefined,
        from: filters.from || undefined,
        to: filters.to || undefined,
      },
    })
    return { jobs: data.data, summary: data.meta.summary }
  },

  async preview(payload: PrintJobPreviewPayload, signal?: AbortSignal): Promise<PrintJobResult> {
    const { data } = await api.post<ApiResource<PrintJobResult>>('/print-jobs/preview', payload, { signal })
    return data.data
  },

  async create(payload: PrintJobPayload): Promise<PrintJob> {
    const { data } = await api.post<ApiResource<PrintJob>>('/print-jobs', payload)
    return data.data
  },

  async update(id: number, payload: PrintJobPayload): Promise<PrintJob> {
    const { data } = await api.put<ApiResource<PrintJob>>('/print-jobs/' + id, payload)
    return data.data
  },

  async remove(id: number): Promise<string> {
    const { data } = await api.delete<ApiMessage>('/print-jobs/' + id)
    return data.message
  },
}
