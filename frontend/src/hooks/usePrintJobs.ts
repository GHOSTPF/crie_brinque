import { useCallback, useEffect, useRef, useState } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { printJobsService } from '@/services/printJobs'
import type { PrintJob, PrintJobFilters, PrintJobSummary } from '@/types/printJob'

export interface UsePrintJobsResult {
  jobs: PrintJob[]
  summary: PrintJobSummary | null
  loading: boolean
  error: string | null
  refresh: () => Promise<void>
}

export function usePrintJobs(filters: PrintJobFilters = {}): UsePrintJobsResult {
  const { search = '', printer = null, status = null, from = null, to = null } = filters
  const [jobs, setJobs] = useState<PrintJob[]>([])
  const [summary, setSummary] = useState<PrintJobSummary | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  // Descarta respostas antigas quando os filtros mudam rapidamente.
  const requestId = useRef(0)

  const refresh = useCallback(async () => {
    const id = ++requestId.current
    setLoading(true)
    setError(null)
    try {
      const result = await printJobsService.list({ search, printer, status, from, to })
      if (id !== requestId.current) return
      setJobs(result.jobs)
      setSummary(result.summary)
    } catch (err) {
      if (id === requestId.current) setError(getErrorMessage(err, 'Não foi possível carregar as impressões.'))
    } finally {
      if (id === requestId.current) setLoading(false)
    }
  }, [search, printer, status, from, to])

  useEffect(() => {
    void refresh()
  }, [refresh])

  return { jobs, summary, loading, error, refresh }
}
