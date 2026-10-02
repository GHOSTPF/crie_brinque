import { Flame, Layers } from 'lucide-react'
import { Badge, type BadgeTone } from '@/components/ui/Badge'
import { formatDecimal, formatDuration, formatWeight } from '@/lib/format'
import type { PrinterLiveStatus, PrinterState } from '@/types/printer'

const STATES: Record<PrinterState, { label: string; tone: BadgeTone; pulse?: boolean }> = {
  idle: { label: 'Livre', tone: 'green' },
  preparing: { label: 'Preparando', tone: 'blue', pulse: true },
  printing: { label: 'Imprimindo', tone: 'blue', pulse: true },
  paused: { label: 'Pausada', tone: 'amber' },
  finished: { label: 'Concluída', tone: 'green' },
  failed: { label: 'Com erro', tone: 'red' },
  cancelled: { label: 'Cancelada', tone: 'neutral' },
  offline: { label: 'Offline', tone: 'red' },
  unknown: { label: 'Desconhecido', tone: 'neutral' },
}

export function PrinterStateBadge({ state }: { state: PrinterState }) {
  const info = STATES[state] ?? STATES.unknown
  return (
    <Badge tone={info.tone} pulse={info.pulse}>
      {info.label}
    </Badge>
  )
}

function temperature(current: number | null, target: number | null): string {
  if (current === null) return '—'
  return formatDecimal(Math.round(current)) + '°' + (target ? ' / ' + formatDecimal(Math.round(target)) + '°' : '')
}

/** Detalhes da leitura: trabalho atual, temperaturas e filamentos carregados. */
export function PrinterStatusDetails({ status }: { status: PrinterLiveStatus }) {
  const { job, temperatures } = status
  const busy = job.progress_percent !== null

  return (
    <div className="space-y-3 text-xs">
      {busy && (
        <div>
          <div className="mb-1 flex items-baseline justify-between gap-2 text-zinc-500 dark:text-zinc-400">
            <span className="truncate" title={job.file_name ?? undefined}>
              {job.file_name ?? 'Trabalho atual'}
            </span>
            <span className="tabular shrink-0 font-semibold text-zinc-900 dark:text-zinc-100">{formatDecimal(job.progress_percent ?? 0)}%</span>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
            <div className="h-full rounded-full bg-brand-500 transition-all" style={{ width: Math.min(100, job.progress_percent ?? 0) + '%' }} />
          </div>
          <p className="mt-1 flex flex-wrap gap-x-3 text-zinc-500 dark:text-zinc-400">
            {job.remaining_minutes !== null && <span>faltam {formatDuration(job.remaining_minutes)}</span>}
            {job.current_layer !== null && job.total_layers !== null && (
              <span className="inline-flex items-center gap-1">
                <Layers className="h-3 w-3" /> camada {job.current_layer}/{job.total_layers}
              </span>
            )}
            {job.filament_grams !== null && <span>{formatWeight(job.filament_grams)} no arquivo</span>}
          </p>
        </div>
      )}

      <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-zinc-500 dark:text-zinc-400">
        <span className="inline-flex items-center gap-1">
          <Flame className="h-3 w-3" /> Bico <span className="tabular text-zinc-700 dark:text-zinc-300">{temperature(temperatures.nozzle, temperatures.nozzle_target)}</span>
        </span>
        <span>
          Mesa <span className="tabular text-zinc-700 dark:text-zinc-300">{temperature(temperatures.bed, temperatures.bed_target)}</span>
        </span>
      </div>

      {status.slots.length > 0 && (
        <ul className="flex flex-wrap gap-1.5" aria-label="Filamentos carregados">
          {status.slots.map((slot) => (
            <li
              key={slot.slot}
              className="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-1.5 py-0.5 dark:border-zinc-700"
              title={slot.loaded ? (slot.type ?? 'Filamento') + (slot.color ? ' ' + slot.color : '') : 'Vazio'}
            >
              <span
                className="h-2.5 w-2.5 rounded-full ring-1 ring-black/10 dark:ring-white/20"
                style={{ background: slot.loaded ? (slot.color ?? '#a1a1aa') : 'transparent' }}
              />
              <span className="text-zinc-600 dark:text-zinc-300">{slot.loaded ? (slot.type ?? '?') : 'vazio'}</span>
            </li>
          ))}
        </ul>
      )}

      {status.error && <p className="text-red-600 dark:text-red-400">{status.error}</p>}
    </div>
  )
}
