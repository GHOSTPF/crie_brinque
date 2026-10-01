import { useCallback, useEffect, useState } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { materialsService } from '@/services/materials'
import type { Material, MaterialPayload } from '@/types/material'

export interface UseMaterialsResult {
  materials: Material[]
  loading: boolean
  error: string | null
  refresh: () => Promise<void>
  create: (payload: MaterialPayload) => Promise<Material>
  update: (id: number, payload: MaterialPayload) => Promise<Material>
  remove: (id: number) => Promise<void>
}

export function useMaterials(options: { activeOnly?: boolean } = {}): UseMaterialsResult {
  const { activeOnly = false } = options
  const [materials, setMaterials] = useState<Material[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  const refresh = useCallback(async () => {
    setLoading(true)
    setError(null)
    try {
      setMaterials(await materialsService.list({ activeOnly }))
    } catch (err) {
      setError(getErrorMessage(err, 'Não foi possível carregar os materiais.'))
    } finally {
      setLoading(false)
    }
  }, [activeOnly])

  useEffect(() => {
    void refresh()
  }, [refresh])

  const create = useCallback(
    async (payload: MaterialPayload) => {
      const material = await materialsService.create(payload)
      await refresh()
      return material
    },
    [refresh],
  )

  const update = useCallback(
    async (id: number, payload: MaterialPayload) => {
      const material = await materialsService.update(id, payload)
      await refresh()
      return material
    },
    [refresh],
  )

  const remove = useCallback(
    async (id: number) => {
      await materialsService.remove(id)
      await refresh()
    },
    [refresh],
  )

  return { materials, loading, error, refresh, create, update, remove }
}
