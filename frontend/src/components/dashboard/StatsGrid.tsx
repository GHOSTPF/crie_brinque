import { Boxes, Clock3, PackageCheck, Wallet } from 'lucide-react'
import { formatCurrency, formatDuration, formatInteger } from '@/lib/format'
import type { DashboardStatistics } from '@/types/dashboard'
import { StatCard } from './StatCard'

export function StatsGrid({ statistics, loading }: { statistics: DashboardStatistics | null; loading: boolean }) {
  const showSkeleton = loading && statistics === null

  return (
    <section aria-label="Estatísticas" className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <StatCard
        label="Total de Projetos"
        value={formatInteger(statistics?.total_projects ?? 0)}
        hint="Projetos cadastrados"
        icon={Boxes}
        accent="indigo"
        loading={showSkeleton}
      />
      <StatCard
        label="Itens Produzidos"
        value={formatInteger(statistics?.items_produced ?? 0)}
        hint="Soma das quantidades"
        icon={PackageCheck}
        accent="emerald"
        loading={showSkeleton}
      />
      <StatCard
        label="Horas de Impressão"
        value={formatDuration(statistics?.printing_minutes ?? 0)}
        hint="Tempo por unidade × quantidade"
        icon={Clock3}
        accent="amber"
        loading={showSkeleton}
      />
      <StatCard
        label="Receita Estimada Varejo"
        value={formatCurrency(statistics?.retail_revenue ?? 0)}
        hint="Preço de varejo × quantidade"
        icon={Wallet}
        accent="violet"
        loading={showSkeleton}
      />
    </section>
  )
}
