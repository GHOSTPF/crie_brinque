import { useCallback, useState, type ReactNode } from 'react'
import { Plus, SearchX } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { useMaterials } from '@/hooks/useMaterials'
import { useProjectMutations } from '@/hooks/useProjects'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage } from '@/lib/errors'
import type { Project, ProjectFilters as Filters, ProjectPayload } from '@/types/project'
import { ProjectFilters } from './ProjectFilters'
import { ProjectFormModal } from './ProjectFormModal'
import { ProjectTable } from './ProjectTable'

export interface ProjectWorkspaceProps {
  title: string
  description: string
  projects: Project[]
  loading: boolean
  initialLoading: boolean
  error: string | null
  filters: Filters
  onFiltersChange: (filters: Filters) => void
  /** Recarrega tabela (e estatísticas) após criar/editar/excluir. */
  onChanged: () => void
  /** Conteúdo entre o cabeçalho e a tabela (ex.: cards de estatísticas). */
  children?: ReactNode
}

/**
 * Cabeçalho + filtros + tabela + modal de criação/edição + confirmação de
 * exclusão. Usado pelo Dashboard e pela página de Projetos.
 */
export function ProjectWorkspace({
  title,
  description,
  projects,
  loading,
  initialLoading,
  error,
  filters,
  onFiltersChange,
  onChanged,
  children,
}: ProjectWorkspaceProps) {
  const toast = useToast()
  const { materials } = useMaterials()
  const mutations = useProjectMutations(onChanged)

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Project | null>(null)
  const [deleting, setDeleting] = useState<Project | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)

  const openCreate = useCallback(() => {
    setEditing(null)
    setFormOpen(true)
  }, [])

  const openEdit = useCallback((project: Project) => {
    setEditing(project)
    setFormOpen(true)
  }, [])

  const closeForm = useCallback(() => setFormOpen(false), [])

  const handleSubmit = async (payload: ProjectPayload) => {
    if (editing) {
      const updated = await mutations.update(editing.id, payload)
      toast.success('Projeto atualizado', updated.name)
    } else {
      const created = await mutations.create(payload)
      toast.success('Projeto criado', created.name)
    }
    setFormOpen(false)
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await mutations.remove(deleting.id)
      toast.success('Projeto excluído', deleting.name)
      setDeleting(null)
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
    } finally {
      setDeleteLoading(false)
    }
  }

  const hasActiveFilters = filters.search.trim() !== '' || filters.material !== null

  const clearFilters = () => onFiltersChange({ ...filters, search: '', material: null })

  let content: ReactNode
  if (initialLoading) {
    content = <LoadingState />
  } else if (error && projects.length === 0) {
    content = <ErrorState message={error} onRetry={onChanged} />
  } else if (projects.length === 0) {
    content = hasActiveFilters ? (
      <EmptyState
        icon={<SearchX className="h-5 w-5" />}
        title="Nenhum projeto encontrado."
        description="Nenhum resultado para os filtros aplicados."
        action={
          <Button variant="secondary" size="sm" onClick={clearFilters}>
            Limpar filtros
          </Button>
        }
      />
    ) : (
      <EmptyState
        title="Nenhum projeto encontrado."
        description={
          filters.status === 'completed'
            ? 'Projetos concluídos aparecerão aqui.'
            : 'Crie seu primeiro projeto para começar.'
        }
        action={
          filters.status !== 'completed' && (
            <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
              Novo Projeto
            </Button>
          )
        }
      />
    )
  } else {
    content = <ProjectTable projects={projects} onEdit={openEdit} onDelete={setDeleting} refreshing={loading} />
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={title}
        description={description}
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Novo Projeto
          </Button>
        }
      />

      {children}

      <section className="card overflow-hidden" aria-label="Projetos">
        <div className="border-b border-zinc-100 p-4 sm:px-5 dark:border-zinc-800">
          <ProjectFilters filters={filters} materials={materials} onChange={onFiltersChange} />
        </div>
        {error && projects.length > 0 && (
          <p className="border-b border-red-100 bg-red-50 px-5 py-2 text-xs text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {error}
          </p>
        )}
        {content}
      </section>

      <ProjectFormModal open={formOpen} project={editing} materials={materials} onClose={closeForm} onSubmit={handleSubmit} />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir projeto?"
        description="Essa ação não poderá ser desfeita."
        confirmLabel="Excluir"
        cancelLabel="Cancelar"
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
