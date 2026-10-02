import { Badge, type BadgeTone } from '@/components/ui/Badge'
import { cn } from '@/lib/cn'
import { formatCurrency, formatDecimal, formatWeight } from '@/lib/format'
import type { PrintJobResult, PrintJobStatus } from '@/types/printJob'

export const STATUS_LABELS: Record<PrintJobStatus, string> = {
  success: 'Sucesso',
  partial: 'Parcial',
  failed: 'Falhou',
}

export const STATUS_TONES: Record<PrintJobStatus, BadgeTone> = {
  success: 'green',
  partial: 'amber',
  failed: 'red',
}

const SEGMENTS = [
  { key: 'good', label: 'Peças boas', className: 'bg-emerald-500' },
  { key: 'failed', label: 'Peças com falha', className: 'bg-red-500' },
  { key: 'purge', label: 'Purga (troca de cor)', className: 'bg-amber-400' },
  { key: 'waste', label: 'Suporte / brim / torre', className: 'bg-zinc-400' },
] as const

/** Barra com a divisão das gramas gastas na bandeja. */
export function GramsBar({ grams }: { grams: PrintJobResult['grams'] }) {
  const total = grams.total || 1
  return (
    <div>
      <div className="flex h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
        {SEGMENTS.map((segment) =>
          grams[segment.key] > 0 ? (
            <div key={segment.key} className={segment.className} style={{ width: (grams[segment.key] / total) * 100 + '%' }} title={segment.label + ': ' + formatWeight(grams[segment.key])} />
          ) : null,
        )}
      </div>
      <ul className="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
        {SEGMENTS.map((segment) => (
          <li key={segment.key} className="flex items-center justify-between gap-2 text-zinc-500 dark:text-zinc-400">
            <span className="flex items-center gap-1.5">
              <span className={cn('h-2 w-2 rounded-full', segment.className)} />
              {segment.label}
            </span>
            <span className="tabular font-medium text-zinc-700 dark:text-zinc-300">{formatWeight(grams[segment.key])}</span>
          </li>
        ))}
      </ul>
    </div>
  )
}

function Row({ label, value, strong = false, danger = false }: { label: string; value: string; strong?: boolean; danger?: boolean }) {
  return (
    <div className="flex items-center justify-between gap-3 py-1 text-sm">
      <dt className="text-zinc-500 dark:text-zinc-400">{label}</dt>
      <dd
        className={cn(
          'tabular',
          strong ? 'font-semibold text-zinc-900 dark:text-zinc-50' : 'text-zinc-700 dark:text-zinc-300',
          danger && 'font-semibold text-red-600 dark:text-red-400',
        )}
      >
        {value}
      </dd>
    </div>
  )
}

/** Resumo de gramas e custos de uma bandeja (calculado pelo backend). */
export function PrintJobResultPanel({ result }: { result: PrintJobResult }) {
  const { grams, costs } = result
  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <Badge tone={STATUS_TONES[result.status]}>{STATUS_LABELS[result.status]}</Badge>
        <span className="text-sm text-zinc-500 dark:text-zinc-400">
          Aproveitamento <span className="tabular font-semibold text-zinc-900 dark:text-zinc-50">{formatDecimal(result.efficiency_percent)}%</span>
        </span>
      </div>

      <div className="grid grid-cols-3 gap-2 text-center">
        <div className="rounded-lg bg-zinc-50 p-2 dark:bg-zinc-800/60">
          <p className="text-[11px] text-zinc-500">Gasto</p>
          <p className="tabular text-sm font-semibold text-zinc-900 dark:text-zinc-50">{formatWeight(grams.total)}</p>
        </div>
        <div className="rounded-lg bg-emerald-50 p-2 dark:bg-emerald-500/10">
          <p className="text-[11px] text-emerald-700 dark:text-emerald-300">Aproveitado</p>
          <p className="tabular text-sm font-semibold text-emerald-700 dark:text-emerald-300">{formatWeight(grams.good)}</p>
        </div>
        <div className="rounded-lg bg-red-50 p-2 dark:bg-red-500/10">
          <p className="text-[11px] text-red-700 dark:text-red-300">Perdido</p>
          <p className="tabular text-sm font-semibold text-red-700 dark:text-red-300">{formatWeight(grams.lost)}</p>
        </div>
      </div>

      <GramsBar grams={grams} />

      <dl className="divide-y divide-zinc-100 border-t border-zinc-100 pt-1 dark:divide-zinc-800 dark:border-zinc-800">
        <Row label={'Filamento (' + formatCurrency(result.filament_price_kg) + '/kg)'} value={formatCurrency(costs.filament)} />
        <Row label="Impressão (hora máquina)" value={formatCurrency(costs.printing)} />
        <Row label="Energia" value={formatCurrency(costs.energy)} />
        <Row label="Manutenção" value={formatCurrency(costs.maintenance)} />
        <Row label="Custo total da bandeja" value={formatCurrency(costs.total)} strong />
        <Row label="Custo esperado por peça" value={formatCurrency(costs.expected_per_piece)} />
        <Row label="Custo real por peça boa" value={costs.per_good_piece === null ? '—' : formatCurrency(costs.per_good_piece)} strong />
        <Row label="Custo perdido com falhas" value={formatCurrency(costs.loss)} danger={costs.loss > 0} />
        <Row label="Filamento perdido (inclui purga)" value={formatCurrency(costs.lost_filament)} />
      </dl>
    </div>
  )
}
