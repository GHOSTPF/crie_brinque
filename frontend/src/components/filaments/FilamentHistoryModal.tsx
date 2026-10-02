import { useEffect, useState } from 'react'
import { ArrowDownRight, ArrowUpRight } from 'lucide-react'
import { Modal } from '@/components/ui/Modal'
import { Spinner } from '@/components/ui/Spinner'
import { cn } from '@/lib/cn'
import { getErrorMessage } from '@/lib/errors'
import { formatDate, formatWeight } from '@/lib/format'
import { filamentsService } from '@/services/filaments'
import type { Filament, FilamentMovement } from '@/types/filament'

export interface FilamentHistoryModalProps {
  filament: Filament | null
  onClose: () => void
}

/** Últimas movimentações do filamento: baixas das impressões, estornos e ajustes. */
export function FilamentHistoryModal({ filament, onClose }: FilamentHistoryModalProps) {
  const [movements, setMovements] = useState<FilamentMovement[] | null>(null)
  const [error, setError] = useState<string | null>(null)
  const filamentId = filament?.id

  useEffect(() => {
    if (filamentId === undefined) return
    setMovements(null)
    setError(null)

    let cancelled = false
    filamentsService
      .movements(filamentId)
      .then((result) => !cancelled && setMovements(result))
      .catch((err: unknown) => !cancelled && setError(getErrorMessage(err)))
    return () => {
      cancelled = true
    }
  }, [filamentId])

  return (
    <Modal
      open={filament !== null}
      onClose={onClose}
      size="md"
      title={filament ? 'Histórico · ' + filament.name + ' ' + filament.color_name : 'Histórico'}
      description={filament ? 'Saldo atual: ' + formatWeight(filament.total_grams) + '. As impressões dão baixa automaticamente.' : undefined}
    >
      {error ? (
        <p className="text-sm text-red-600 dark:text-red-400">{error}</p>
      ) : movements === null ? (
        <div className="flex justify-center py-8">
          <Spinner className="h-5 w-5 text-zinc-400" />
        </div>
      ) : movements.length === 0 ? (
        <p className="py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">Nenhuma movimentação registrada.</p>
      ) : (
        <ul className="divide-y divide-zinc-100 dark:divide-zinc-800">
          {movements.map((movement) => {
            const entry = movement.grams > 0
            return (
              <li key={movement.id} className="flex items-center gap-3 py-2.5">
                <span
                  className={cn(
                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-md',
                    entry ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' : 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-300',
                  )}
                >
                  {entry ? <ArrowUpRight className="h-3.5 w-3.5" /> : <ArrowDownRight className="h-3.5 w-3.5" />}
                </span>
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm text-zinc-900 dark:text-zinc-100">{movement.reason}</p>
                  <p className="text-xs text-zinc-500 dark:text-zinc-400">
                    {formatDate(movement.created_at)}
                    {movement.user ? ' · ' + movement.user : ''}
                  </p>
                </div>
                <div className="text-right">
                  <p className={cn('tabular text-sm font-medium', entry ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400')}>
                    {entry ? '+' : '−'}
                    {formatWeight(Math.abs(movement.grams))}
                  </p>
                  <p className="tabular text-xs text-zinc-500">saldo {formatWeight(movement.balance_after_grams)}</p>
                </div>
              </li>
            )
          })}
        </ul>
      )}
    </Modal>
  )
}
