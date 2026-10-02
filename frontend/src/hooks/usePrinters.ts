import { useCallback, useEffect, useRef, useState } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { printersService } from '@/services/printers'
import type { Printer } from '@/types/printer'

export interface UsePrintersResult {
  printers: Printer[]
  loading: boolean
  error: string | null
  refresh: () => Promise<void>
}

export function usePrinters(options: { activeOnly?: boolean } = {}): UsePrintersResult {
  const { activeOnly = false } = options
  const [printers, setPrinters] = useState<Printer[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const requestId = useRef(0)

  const refresh = useCallback(async () => {
    const id = ++requestId.current
    setLoading(true)
    setError(null)
    try {
      const result = await printersService.list(activeOnly)
      if (id === requestId.current) setPrinters(result)
    } catch (err) {
      if (id === requestId.current) setError(getErrorMessage(err, 'Não foi possível carregar as impressoras.'))
    } finally {
      if (id === requestId.current) setLoading(false)
    }
  }, [activeOnly])

  useEffect(() => {
    void refresh()
  }, [refresh])

  return { printers, loading, error, refresh }
}
