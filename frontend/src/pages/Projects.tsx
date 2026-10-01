import { useProjectFilters } from '@/hooks/useProjectFilters'
import { useProjects } from '@/hooks/useProjects'
import { ProjectWorkspace } from '@/components/projects/ProjectWorkspace'

export default function Projects() {
  const { filters, setFilters, queryFilters } = useProjectFilters()
  const { projects, loading, initialLoading, error, refresh } = useProjects(queryFilters)

  return (
    <ProjectWorkspace
      title="Projetos"
      description="Cadastre, edite e acompanhe o status de cada impressão."
      projects={projects}
      loading={loading}
      initialLoading={initialLoading}
      error={error}
      filters={filters}
      onFiltersChange={setFilters}
      onChanged={refresh}
    />
  )
}
