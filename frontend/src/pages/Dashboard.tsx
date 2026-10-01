import { useDashboard } from '@/hooks/useDashboard'
import { useProjectFilters } from '@/hooks/useProjectFilters'
import { StatsGrid } from '@/components/dashboard/StatsGrid'
import { ProjectWorkspace } from '@/components/projects/ProjectWorkspace'

export default function Dashboard() {
  const { filters, setFilters, queryFilters } = useProjectFilters()
  const { statistics, projects, loading, initialLoading, error, refresh } = useDashboard(queryFilters)

  return (
    <ProjectWorkspace
      title="PrintCost 3D"
      description="Visão geral dos projetos, custos de produção e preços de venda."
      projects={projects}
      loading={loading}
      initialLoading={initialLoading}
      error={error}
      filters={filters}
      onFiltersChange={setFilters}
      onChanged={refresh}
    >
      <StatsGrid statistics={statistics} loading={loading} />
    </ProjectWorkspace>
  )
}
