import { useEffect, useState } from 'react'
import { getErrorMessage, isAbortError } from '@/lib/errors'
import { projectsService } from '@/services/projects'
import type { CostPreview, CostPreviewPayload } from '@/types/project'
import { useSettings } from './useSettings'

export interface UseCostPreviewResult {
  preview: CostPreview | null
  loading: boolean
  error: string | null
}

/**
 * Prévia de custos em tempo real. O cálculo é feito pelo backend
 * (POST /api/projects/preview) — a única fonte oficial —, com debounce curto
 * e cancelamento das requisições obsoletas enquanto o usuário digita.
 *
 * `input` nulo indica dados ainda insuficientes para calcular.
 */
export function useCostPreview(input: CostPreviewPayload | null, delay = 250): UseCostPreviewResult {
  const { version } = useSettings()
  const [preview, setPreview] = useState<CostPreview | null>(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  // Serializa para que objetos recriados a cada render não disparem requisições.
  const key = input ? JSON.stringify(input) : null

  useEffect(() => {
    if (key === null) {
      setPreview(null)
      setLoading(false)
      setError(null)
      return
    }

    const payload = JSON.parse(key) as CostPreviewPayload
    const controller = new AbortController()
    setLoading(true)

    const timer = window.setTimeout(() => {
      projectsService
        .preview(payload, controller.signal)
        .then((result) => {
          setPreview(result)
          setError(null)
        })
        .catch((err: unknown) => {
          if (!isAbortError(err)) setError(getErrorMessage(err, 'Não foi possível calcular a prévia.'))
        })
        .finally(() => {
          if (!controller.signal.aborted) setLoading(false)
        })
    }, delay)

    return () => {
      window.clearTimeout(timer)
      controller.abort()
    }
  }, [key, delay, version])

  return { preview, loading, error }
}
