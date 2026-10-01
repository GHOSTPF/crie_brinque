import type { ReactNode } from 'react'
import { cn } from '@/lib/cn'

export type BadgeTone = 'neutral' | 'blue' | 'amber' | 'green' | 'red'

const tones: Record<BadgeTone, { badge: string; dot: string }> = {
  neutral: {
    badge: 'bg-zinc-100 text-zinc-700 ring-zinc-200 dark:bg-zinc-800 dark:text-zinc-300 dark:ring-zinc-700',
    dot: 'bg-zinc-400',
  },
  blue: {
    badge: 'bg-blue-50 text-blue-700 ring-blue-200/70 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/20',
    dot: 'bg-blue-500',
  },
  amber: {
    badge: 'bg-amber-50 text-amber-700 ring-amber-200/70 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
    dot: 'bg-amber-500',
  },
  green: {
    badge: 'bg-emerald-50 text-emerald-700 ring-emerald-200/70 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
    dot: 'bg-emerald-500',
  },
  red: {
    badge: 'bg-red-50 text-red-700 ring-red-200/70 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/20',
    dot: 'bg-red-500',
  },
}

export function Badge({ tone = 'neutral', pulse = false, children }: { tone?: BadgeTone; pulse?: boolean; children: ReactNode }) {
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset',
        tones[tone].badge,
      )}
    >
      <span className="relative flex h-1.5 w-1.5">
        {pulse && <span className={cn('absolute inline-flex h-full w-full animate-ping rounded-full opacity-60', tones[tone].dot)} />}
        <span className={cn('relative inline-flex h-1.5 w-1.5 rounded-full', tones[tone].dot)} />
      </span>
      {children}
    </span>
  )
}
