import { useCallback, useEffect, useRef, useState } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { filamentsService } from '@/services/filaments'
import type { Filament } from '@/types/filament'

export interface UseFilamentsResult {
  filaments: Filament[]
  loading: boolean
  error: string | null
  refresh: () => Promise<void>
}

export function useFilaments(search = ''): UseFilamentsResult {
  const [filaments, setFilaments] = useState<Filament[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const requestId = useRef(0)

  const refresh = useCallback(async () => {
    const id = ++requestId.current
    setLoading(true)
    setError(null)
    try {
      const result = await filamentsService.list(search)
      if (id === requestId.current) setFilaments(result)
    } catch (err) {
      if (id === requestId.current) setError(getErrorMessage(err, 'Não foi possível carregar os filamentos.'))
    } finally {
      if (id === requestId.current) setLoading(false)
    }
  }, [search])

  useEffect(() => {
    void refresh()
  }, [refresh])

  return { filaments, loading, error, refresh }
}
