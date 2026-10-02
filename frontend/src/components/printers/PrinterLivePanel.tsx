import { RefreshCw, Wifi, WifiOff } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { usePrinterStatus } from '@/hooks/usePrinterStatus'
import { cn } from '@/lib/cn'
import type { Printer } from '@/types/printer'
import { PrinterStateBadge, PrinterStatusDetails } from './PrinterStatusView'

const timeFormatter = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit' })

/** Status ao vivo dentro do card da impressora (só para impressoras com conexão). */
export function PrinterLivePanel({ printer }: { printer: Printer }) {
  const { status, lastGood, loading, error, refresh } = usePrinterStatus(printer)
  const offline = status !== null && !status.online
  // Fora do ar: mostra a última leitura boa como referência.
  const shown = offline ? lastGood : status

  return (
    <div className="mt-4 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
      <div className="flex items-center justify-between gap-2">
        <span className="flex min-w-0 items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
          {offline ? <WifiOff className="h-3.5 w-3.5 shrink-0 text-red-500" /> : <Wifi className="h-3.5 w-3.5 shrink-0 text-emerald-500" />}
          <span className="truncate">
            {printer.connection.label}
            {printer.connection.host ? ' · ' + printer.connection.host : ''}
          </span>
        </span>
        <div className="flex shrink-0 items-center gap-1">
          {status && <PrinterStateBadge state={status.state} />}
          <Button
            variant="ghost"
            size="sm"
            aria-label="Atualizar status"
            icon={<RefreshCw className={cn('h-3.5 w-3.5', loading && 'animate-spin')} />}
            onClick={refresh}
            disabled={loading}
          />
        </div>
      </div>

      {offline && <p className="mt-2 text-xs text-red-600 dark:text-red-400">{status?.error}</p>}
      {error && !status && <p className="mt-2 text-xs text-red-600 dark:text-red-400">{error}</p>}
      {!status && !error && loading && <p className="mt-2 text-xs text-zinc-500">Conectando...</p>}

      {shown && (
        <div className={cn('mt-3', offline && 'opacity-60')}>
          {offline && <p className="mb-2 text-[11px] text-zinc-500">Última leitura em {timeFormatter.format(new Date(shown.fetched_at))}:</p>}
          <PrinterStatusDetails status={shown} />
        </div>
      )}
    </div>
  )
}
