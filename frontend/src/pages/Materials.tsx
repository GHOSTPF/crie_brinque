import { useState } from 'react'
import { Layers3, Pencil, Plus, Trash2 } from 'lucide-react'
import { MaterialFormModal } from '@/components/materials/MaterialFormModal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { useMaterials } from '@/hooks/useMaterials'
import { useSettings } from '@/hooks/useSettings'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage } from '@/lib/errors'
import { formatCurrency, formatDecimal, formatInteger } from '@/lib/format'
import type { Material, MaterialPayload } from '@/types/material'

export default function Materials() {
  const { materials, loading, error, refresh, create, update, remove } = useMaterials()
  const { settings } = useSettings()
  const toast = useToast()

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Material | null>(null)
  const [deleting, setDeleting] = useState<Material | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)

  const openCreate = () => {
    setEditing(null)
    setFormOpen(true)
  }

  const handleSubmit = async (payload: MaterialPayload) => {
    if (editing) {
      await update(editing.id, payload)
      toast.success('Material atualizado', payload.name)
    } else {
      await create(payload)
      toast.success('Material criado', payload.name)
    }
    setFormOpen(false)
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await remove(deleting.id)
      toast.success('Material excluído', deleting.name)
      setDeleting(null)
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
      setDeleting(null)
    } finally {
      setDeleteLoading(false)
    }
  }

  let content
  if (loading && materials.length === 0) {
    content = <LoadingState />
  } else if (error && materials.length === 0) {
    content = <ErrorState message={error} onRetry={() => void refresh()} />
  } else if (materials.length === 0) {
    content = (
      <EmptyState
        icon={<Layers3 className="h-5 w-5" />}
        title="Nenhum material cadastrado."
        description="Cadastre PLA, PETG, ABS... para usar nos projetos."
        action={
          <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Novo Material
          </Button>
        }
      />
    )
  } else {
    content = (
      <ul className="divide-y divide-zinc-100 dark:divide-zinc-800">
        {materials.map((material) => (
          <li key={material.id} className="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
            <div className="flex min-w-0 flex-1 items-center gap-3">
              <span
                className="h-9 w-9 shrink-0 rounded-lg ring-1 ring-black/5 dark:ring-white/10"
                style={{ backgroundColor: material.color ?? '#a1a1aa' }}
                aria-hidden="true"
              />
              <div className="min-w-0">
                <div className="flex items-center gap-2">
                  <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{material.name}</p>
                  {!material.active && <Badge tone="neutral">Inativo</Badge>}
                </div>
                <p className="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                  {material.density !== null ? formatDecimal(material.density) + ' g/cm³ · ' : ''}
                  {formatInteger(material.projects_count ?? 0)} projeto(s)
                </p>
              </div>
            </div>

            <div className="flex items-center justify-between gap-4 sm:justify-end">
              <div className="text-left sm:text-right">
                <p className="tabular text-sm font-medium text-zinc-900 dark:text-zinc-100">
                  {material.price_per_kg !== null ? formatCurrency(material.price_per_kg) + '/kg' : 'Preço padrão'}
                </p>
                {material.price_per_kg === null && settings && (
                  <p className="tabular text-xs text-zinc-500">{formatCurrency(settings.filament_price_kg)}/kg</p>
                )}
              </div>
              <div className="flex gap-1">
                <Button
                  variant="ghost"
                  size="sm"
                  icon={<Pencil className="h-3.5 w-3.5" />}
                  onClick={() => {
                    setEditing(material)
                    setFormOpen(true)
                  }}
                >
                  Editar
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                  icon={<Trash2 className="h-3.5 w-3.5" />}
                  onClick={() => setDeleting(material)}
                >
                  Excluir
                </Button>
              </div>
            </div>
          </li>
        ))}
      </ul>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Materiais"
        description="Filamentos e resinas disponíveis para os projetos."
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Novo Material
          </Button>
        }
      />

      <section className="card overflow-hidden" aria-label="Materiais">
        {content}
      </section>

      <MaterialFormModal open={formOpen} material={editing} onClose={() => setFormOpen(false)} onSubmit={handleSubmit} />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir material?"
        description={
          deleting && (deleting.projects_count ?? 0) > 0
            ? 'Este material é usado por ' + deleting.projects_count + ' projeto(s) e não poderá ser excluído. Considere desativá-lo.'
            : 'Essa ação não poderá ser desfeita.'
        }
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
