import { createContext, useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { getErrorMessage } from '@/lib/errors'
import { settingsService } from '@/services/settings'
import type { Setting } from '@/types/setting'

export interface SettingsContextValue {
  settings: Setting | null
  loading: boolean
  error: string | null
  /**
   * Incrementado a cada alteração salva. Hooks que exibem valores calculados
   * (dashboard, prévia) dependem dele para buscar os novos cálculos do backend.
   */
  version: number
  reload: () => Promise<void>
  save: (values: Setting) => Promise<Setting>
}

export const SettingsContext = createContext<SettingsContextValue | null>(null)

/** Disponível apenas para usuários autenticados (montado dentro do AppLayout). */
export function SettingsProvider({ children }: { children: ReactNode }) {
  const [settings, setSettings] = useState<Setting | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [version, setVersion] = useState(0)

  const reload = useCallback(async () => {
    setLoading(true)
    setError(null)
    try {
      setSettings(await settingsService.get())
    } catch (err) {
      setError(getErrorMessage(err, 'Não foi possível carregar as configurações.'))
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void reload()
  }, [reload])

  const save = useCallback(async (values: Setting) => {
    const saved = await settingsService.update(values)
    setSettings(saved)
    setVersion((current) => current + 1)
    return saved
  }, [])

  const value = useMemo<SettingsContextValue>(
    () => ({ settings, loading, error, version, reload, save }),
    [settings, loading, error, version, reload, save],
  )

  return <SettingsContext.Provider value={value}>{children}</SettingsContext.Provider>
}
