import { useMemo, useState } from 'react'
import { AlertTriangle, Disc3, History, MapPin, Minus, Pencil, Plus, Trash2, Wallet, Weight } from 'lucide-react'
import { StatCard } from '@/components/dashboard/StatCard'
import { FilamentFormModal } from '@/components/filaments/FilamentFormModal'
import { FilamentHistoryModal } from '@/components/filaments/FilamentHistoryModal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { SearchInput } from '@/components/ui/SearchInput'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { useDebounce } from '@/hooks/useDebounce'
import { useFilaments } from '@/hooks/useFilaments'
import { useMaterials } from '@/hooks/useMaterials'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage } from '@/lib/errors'
import { formatCurrency, formatDecimal, formatInteger, formatWeight } from '@/lib/format'
import { filamentsService } from '@/services/filaments'
import type { Filament, FilamentPayload } from '@/types/filament'

/** Rolo estilizado na cor do filamento. */
function Spool({ color }: { color: string | null }) {
  const fill = color ?? '#a1a1aa'
  return (
    <span
      className="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full ring-1 ring-black/10 dark:ring-white/15"
      style={{ background: `repeating-radial-gradient(circle, ${fill} 0 3px, color-mix(in srgb, ${fill} 80%, black) 3px 4px)` }}
      aria-hidden="true"
    >
      <span className="h-4 w-4 rounded-full bg-white ring-2 ring-black/10 dark:bg-zinc-900 dark:ring-white/10" />
    </span>
  )
}

export default function FilamentStock() {
  const [search, setSearch] = useState('')
  const debouncedSearch = useDebounce(search)
  const { filaments, loading, error, refresh } = useFilaments(debouncedSearch)
  const { materials } = useMaterials()
  const toast = useToast()

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Filament | null>(null)
  const [deleting, setDeleting] = useState<Filament | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)
  const [adjustingId, setAdjustingId] = useState<number | null>(null)
  const [historyOf, setHistoryOf] = useState<Filament | null>(null)

  const stats = useMemo(() => {
    let grams = 0
    let spools = 0
    let value = 0
    let low = 0
    for (const filament of filaments) {
      grams += filament.total_grams
      spools += filament.quantity
      value += filament.quantity * (filament.price_per_spool ?? 0)
      if (filament.low_stock) low++
    }
    return { grams, spools, value, low }
  }, [filaments])

  const openCreate = () => {
    setEditing(null)
    setFormOpen(true)
  }

  const handleSubmit = async (payload: FilamentPayload) => {
    if (editing) {
      await filamentsService.update(editing.id, payload)
      toast.success('Filamento atualizado', payload.name + ' ' + payload.color_name)
    } else {
      await filamentsService.create(payload)
      toast.success('Filamento adicionado', payload.name + ' ' + payload.color_name)
    }
    setFormOpen(false)
    await refresh()
  }

  const adjust = async (filament: Filament, quantity: number) => {
    setAdjustingId(filament.id)
    try {
      await filamentsService.adjust(filament.id, quantity)
      await refresh()
    } catch (err) {
      toast.error('Não foi possível ajustar', getErrorMessage(err))
    } finally {
      setAdjustingId(null)
    }
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await filamentsService.remove(deleting.id)
      toast.success('Filamento excluído', deleting.name)
      await refresh()
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
    } finally {
      setDeleting(null)
      setDeleteLoading(false)
    }
  }

  const initial = loading && filaments.length === 0

  let content
  if (initial) {
    content = <LoadingState />
  } else if (error && filaments.length === 0) {
    content = <ErrorState message={error} onRetry={() => void refresh()} />
  } else if (filaments.length === 0) {
    content = (
      <EmptyState
        icon={<Disc3 className="h-5 w-5" />}
        title={debouncedSearch ? 'Nenhum filamento encontrado.' : 'Nenhum filamento no estoque.'}
        description={debouncedSearch ? 'Tente outra busca.' : 'Cadastre os rolos com nome, cor, tamanho e peso.'}
        action={
          !debouncedSearch && (
            <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
              Novo Filamento
            </Button>
          )
        }
      />
    )
  } else {
    content = (
      <ul className="divide-y divide-zinc-100 dark:divide-zinc-800">
        {filaments.map((filament) => (
          <li key={filament.id} className="flex flex-col gap-3 px-4 py-4 lg:flex-row lg:items-center lg:px-5">
            <div className="flex min-w-0 flex-1 items-center gap-3">
              <Spool color={filament.color_hex} />
              <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                  <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">
                    {filament.name} <span className="text-zinc-500 dark:text-zinc-400">· {filament.color_name}</span>
                  </p>
                  {filament.low_stock && <Badge tone={filament.quantity === 0 ? 'red' : 'amber'}>{filament.quantity === 0 ? 'Sem rolos' : 'Baixo'}</Badge>}
                </div>
                <p className="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-zinc-500 dark:text-zinc-400">
                  <span>{[filament.brand, filament.material?.name].filter(Boolean).join(' · ') || 'Marca não informada'}</span>
                  <span>· {formatDecimal(filament.diameter_mm)} mm</span>
                  <span>· {formatWeight(filament.spool_weight_grams)}/rolo</span>
                  {filament.location && (
                    <span className="inline-flex items-center gap-0.5">
                      · <MapPin className="h-3 w-3" /> {filament.location}
                    </span>
                  )}
                </p>
              </div>
            </div>

            <div className="flex flex-wrap items-center justify-between gap-4 lg:justify-end">
              <div className="flex items-center gap-1.5">
                <Button
                  variant="secondary"
                  size="sm"
                  aria-label="Remover um rolo"
                  icon={<Minus className="h-3.5 w-3.5" />}
                  disabled={filament.quantity === 0 || adjustingId === filament.id}
                  onClick={() => void adjust(filament, -1)}
                />
                <div className="w-20 text-center">
                  <p className="tabular text-lg font-semibold leading-tight text-zinc-900 dark:text-zinc-50">{formatInteger(filament.quantity)}</p>
                  <p className="text-[11px] text-zinc-500">rolo(s)</p>
                </div>
                <Button
                  variant="secondary"
                  size="sm"
                  aria-label="Adicionar um rolo"
                  icon={<Plus className="h-3.5 w-3.5" />}
                  disabled={adjustingId === filament.id}
                  onClick={() => void adjust(filament, 1)}
                />
              </div>

              <div className="w-28 text-right">
                <p className="tabular text-sm font-medium text-zinc-900 dark:text-zinc-100">{formatWeight(filament.total_grams)}</p>
                <p className="tabular text-xs text-zinc-500">
                  {filament.open_spool_grams > 0 ? '+' + formatWeight(filament.open_spool_grams) + ' aberto' : 'total'}
                </p>
              </div>

              <div className="flex gap-1">
                <Button variant="ghost" size="sm" aria-label="Histórico" icon={<History className="h-3.5 w-3.5" />} onClick={() => setHistoryOf(filament)} />
                <Button
                  variant="ghost"
                  size="sm"
                  icon={<Pencil className="h-3.5 w-3.5" />}
                  onClick={() => {
                    setEditing(filament)
                    setFormOpen(true)
                  }}
                >
                  Editar
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  aria-label="Excluir"
                  className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                  icon={<Trash2 className="h-3.5 w-3.5" />}
                  onClick={() => setDeleting(filament)}
                />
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
        title="Estoque de filamento"
        description="Rolos disponíveis por nome, cor, tamanho e peso. As impressões registradas dão baixa automática."
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Novo Filamento
          </Button>
        }
      />

      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard label="Peso total" value={formatWeight(stats.grams)} icon={Weight} accent="indigo" loading={initial} />
        <StatCard label="Rolos fechados" value={formatInteger(stats.spools)} icon={Disc3} accent="violet" loading={initial} />
        <StatCard label="Valor em estoque" value={formatCurrency(stats.value)} icon={Wallet} accent="emerald" loading={initial} />
        <StatCard label="Para repor" value={formatInteger(stats.low)} icon={AlertTriangle} accent="amber" loading={initial} />
      </div>

      <SearchInput value={search} onChange={setSearch} placeholder="Buscar por nome, marca ou cor..." className="sm:w-80" />

      <section className="card overflow-hidden" aria-label="Filamentos">
        {content}
      </section>

      <FilamentFormModal open={formOpen} filament={editing} materials={materials} onClose={() => setFormOpen(false)} onSubmit={handleSubmit} />

      <FilamentHistoryModal filament={historyOf} onClose={() => setHistoryOf(null)} />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir filamento?"
        description="O cadastro e as quantidades deste filamento serão removidos."
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
