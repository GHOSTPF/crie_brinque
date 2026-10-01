import type { ComponentType, SVGProps } from 'react'
import { cn } from '@/lib/cn'

export interface StatCardProps {
  label: string
  value: string
  hint?: string
  icon: ComponentType<SVGProps<SVGSVGElement>>
  accent: 'indigo' | 'emerald' | 'amber' | 'violet'
  loading?: boolean
}

const accents: Record<StatCardProps['accent'], string> = {
  indigo: 'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300',
  emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
  amber: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
  violet: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
}

export function StatCard({ label, value, hint, icon: Icon, accent, loading = false }: StatCardProps) {
  return (
    <div className="card p-5">
      <div className="flex items-center justify-between gap-3">
        <p className="text-sm font-medium text-zinc-500 dark:text-zinc-400">{label}</p>
        <span className={cn('flex h-8 w-8 items-center justify-center rounded-lg', accents[accent])}>
          <Icon className="h-4 w-4" />
        </span>
      </div>
      {loading ? (
        <div className="mt-3 h-8 w-28 animate-pulse rounded-md bg-zinc-100 dark:bg-zinc-800" />
      ) : (
        <p className="tabular mt-3 truncate text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">{value}</p>
      )}
      {hint && <p className="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{hint}</p>}
    </div>
  )
}
