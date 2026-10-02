import { useCallback, useEffect, useRef, useState } from 'react'
import { getErrorMessage, isAbortError } from '@/lib/errors'
import { printersService } from '@/services/printers'
import type { Printer, PrinterLiveStatus } from '@/types/printer'

export interface UsePrinterStatusResult {
  /** Leitura atual (pode ser offline). */
  status: PrinterLiveStatus | null
  /** Última leitura boa, para mostrar quando a impressora sai do ar. */
  lastGood: PrinterLiveStatus | null
  loading: boolean
  error: string | null
  refresh: () => void
}

/**
 * Status ao vivo de uma impressora com conexão. Atualiza a cada `intervalMs`
 * enquanto a aba estiver visível. Começa mostrando a última leitura salva.
 */
export function usePrinterStatus(printer: Printer, intervalMs = 30000): UsePrinterStatusResult {
  const connected = printer.connection.type !== 'manual'
  const [status, setStatus] = useState<PrinterLiveStatus | null>(printer.connection.last_status)
  const [lastGood, setLastGood] = useState<PrinterLiveStatus | null>(printer.connection.last_status)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const controller = useRef<AbortController | null>(null)

  const refresh = useCallback(() => {
    if (!connected) return
    controller.current?.abort()
    const current = new AbortController()
    controller.current = current
    setLoading(true)

    printersService
      .status(printer.id, current.signal)
      .then((result) => {
        setStatus(result.status)
        setLastGood(result.last_status)
        setError(null)
      })
      .catch((err: unknown) => {
        if (!isAbortError(err)) setError(getErrorMessage(err, 'Não foi possível ler a impressora.'))
      })
      .finally(() => {
        if (!current.signal.aborted) setLoading(false)
      })
  }, [connected, printer.id])

  useEffect(() => {
    if (!connected) return
    refresh()
    const timer = window.setInterval(() => {
      if (document.visibilityState === 'visible') refresh()
    }, intervalMs)
    return () => {
      window.clearInterval(timer)
      controller.current?.abort()
    }
  }, [connected, refresh, intervalMs])

  return { status, lastGood, loading, error, refresh }
}
