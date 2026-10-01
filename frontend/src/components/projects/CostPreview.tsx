import { AlertCircle, Calculator } from 'lucide-react'
import { Spinner } from '@/components/ui/Spinner'
import { cn } from '@/lib/cn'
import { formatCurrency, formatPercent } from '@/lib/format'
import type { CostPreview as CostPreviewData } from '@/types/project'

export interface CostPreviewProps {
  preview: CostPreviewData | null
  loading: boolean
  error: string | null
  /** false enquanto peso/tempo não permitem calcular */
  ready: boolean
}

function Row({ label, value, strong = false }: { label: string; value: number; strong?: boolean }) {
  return (
    <div className="flex items-baseline justify-between gap-3 py-1.5">
      <dt className={cn('text-sm', strong ? 'font-medium text-zinc-900 dark:text-zinc-100' : 'text-zinc-500 dark:text-zinc-400')}>{label}</dt>
      <dd className={cn('tabular text-sm', strong ? 'font-semibold text-zinc-900 dark:text-zinc-50' : 'text-zinc-700 dark:text-zinc-300')}>
        {formatCurrency(value)}
      </dd>
    </div>
  )
}

/** Prévia do cálculo (valores por unidade, calculados pelo backend). */
export function CostPreview({ preview, loading, error, ready }: CostPreviewProps) {
  return (
    <section
      aria-label="Prévia do cálculo"
      aria-live="polite"
      className="rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/40"
    >
      <div className="mb-2 flex items-center justify-between gap-2">
        <h3 className="flex items-center gap-2 text-sm font-semibold text-zinc-900 dark:text-zinc-100">
          <Calculator className="h-4 w-4 text-brand-500" />
          Prévia do cálculo
        </h3>
        <span className="flex items-center gap-1.5 text-xs text-zinc-400">
          {loading && ready ? (
            <>
              <Spinner className="h-3 w-3" /> Calculando...
            </>
          ) : (
            'por unidade'
          )}
        </span>
      </div>

      {!ready ? (
        <p className="py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
          Informe peso e tempo de impressão para ver os custos.
        </p>
      ) : error && !preview ? (
        <p className="flex items-center gap-2 py-6 text-sm text-red-600 dark:text-red-400">
          <AlertCircle className="h-4 w-4" /> {error}
        </p>
      ) : !preview ? (
        <div className="space-y-2 py-2" aria-hidden="true">
          {Array.from({ length: 5 }).map((_, index) => (
            <div key={index} className="h-5 animate-pulse rounded bg-zinc-200/70 dark:bg-zinc-800" />
          ))}
        </div>
      ) : (
        <div className={cn('transition-opacity', loading && 'opacity-60')}>
          <dl className="grid gap-x-8 sm:grid-cols-2">
            <div className="divide-y divide-zinc-200/70 dark:divide-zinc-800">
              <Row label="Custo do Filamento" value={preview.costs.filament} />
              <Row label="Custo de Impressão" value={preview.costs.printing} />
              <Row label="Custo de Energia" value={preview.costs.energy} />
              <Row label="Manutenção" value={preview.costs.maintenance} />
            </div>
            <div className="divide-y divide-zinc-200/70 border-t border-zinc-200/70 sm:border-t-0 dark:divide-zinc-800 dark:border-zinc-800">
              <Row label="Custo Final" value={preview.costs.final} strong />
              <Row label={'Preço Atacado (' + formatPercent(preview.applied_parameters.wholesale_profit_margin) + ')'} value={preview.costs.wholesale} />
              <div className="flex items-baseline justify-between gap-3 py-1.5">
                <dt className="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                  Preço Varejo ({formatPercent(preview.applied_parameters.retail_profit_margin)})
                </dt>
                <dd className="tabular text-base font-semibold text-emerald-700 dark:text-emerald-400">
                  {formatCurrency(preview.costs.retail)}
                </dd>
              </div>
            </div>
          </dl>
          <p className="mt-2 text-xs text-zinc-400">
            Filamento a {formatCurrency(preview.applied_parameters.filament_price_kg)}/kg
          </p>
        </div>
      )}
    </section>
  )
}
