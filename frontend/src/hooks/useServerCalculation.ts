import { useEffect, useState } from 'react'
import { getErrorMessage, isAbortError } from '@/lib/errors'
import { useSettings } from './useSettings'

export interface UseServerCalculationResult<R> {
  result: R | null
  loading: boolean
  error: string | null
}

/**
 * Cálculo em tempo real feito pelo backend (mesma ideia do useCostPreview),
 * com debounce e cancelamento das requisições obsoletas.
 *
 * `input` nulo indica dados ainda insuficientes para calcular. `request`
 * deve ser estável (função de módulo ou useCallback).
 */
export function useServerCalculation<P, R>(
  input: P | null,
  request: (payload: P, signal: AbortSignal) => Promise<R>,
  delay = 250,
): UseServerCalculationResult<R> {
  const { version } = useSettings()
  const [result, setResult] = useState<R | null>(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Serializa para que objetos recriados a cada render não disparem requisições.
  const key = input === null ? null : JSON.stringify(input)

  useEffect(() => {
    if (key === null) {
      setResult(null)
      setLoading(false)
      setError(null)
      return
    }

    const payload = JSON.parse(key) as P
    const controller = new AbortController()
    setLoading(true)

    const timer = window.setTimeout(() => {
      request(payload, controller.signal)
        .then((value) => {
          setResult(value)
          setError(null)
        })
        .catch((err: unknown) => {
          if (!isAbortError(err)) setError(getErrorMessage(err, 'Não foi possível calcular.'))
        })
        .finally(() => {
          if (!controller.signal.aborted) setLoading(false)
        })
    }, delay)

    return () => {
      window.clearTimeout(timer)
      controller.abort()
    }
  }, [key, request, delay, version])

  return { result, loading, error }
}
