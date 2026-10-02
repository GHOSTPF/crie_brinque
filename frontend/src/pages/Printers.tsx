import { useEffect, useState } from 'react'
import { Pencil, Plus, Printer as PrinterIcon, Trash2 } from 'lucide-react'
import { PlateCalculator } from '@/components/printers/PlateCalculator'
import { PlateDiagram } from '@/components/printers/PlateDiagram'
import { PrinterLivePanel } from '@/components/printers/PrinterLivePanel'
import { PrinterFormModal } from '@/components/printers/PrinterFormModal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { usePrinters } from '@/hooks/usePrinters'
import { useProducts } from '@/hooks/useProducts'
import { useSettings } from '@/hooks/useSettings'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage } from '@/lib/errors'
import { formatCurrency, formatDecimal, formatInteger } from '@/lib/format'
import { printersService } from '@/services/printers'
import type { Printer, PrinterConnectionType, PrinterModel, PrinterPayload } from '@/types/printer'

function Spec({ label, value, muted = false }: { label: string; value: string; muted?: boolean }) {
  return (
    <div>
      <dt className="text-[11px] uppercase tracking-wide text-zinc-400">{label}</dt>
      <dd className={muted ? 'tabular text-sm text-zinc-500 dark:text-zinc-400' : 'tabular text-sm font-medium text-zinc-900 dark:text-zinc-100'}>{value}</dd>
    </div>
  )
}

export default function Printers() {
  const { printers, loading, error, refresh } = usePrinters()
  const { products } = useProducts({ active: true })
  const { settings } = useSettings()
  const toast = useToast()

  const [models, setModels] = useState<PrinterModel[]>([])
  const [connectionTypes, setConnectionTypes] = useState<PrinterConnectionType[]>([])
  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Printer | null>(null)
  const [deleting, setDeleting] = useState<Printer | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)

  useEffect(() => {
    printersService
      .models()
      .then(setModels)
      .catch(() => setModels([]))
    printersService
      .connectionTypes()
      .then(setConnectionTypes)
      .catch(() => setConnectionTypes([{ value: 'manual', label: 'Sem conexão (manual)', default_port: null, requires_host: false, requires_serial: false, requires_access_code: false, help: null }]))
  }, [])

  const openCreate = () => {
    setEditing(null)
    setFormOpen(true)
  }

  const handleSubmit = async (payload: PrinterPayload) => {
    if (editing) {
      await printersService.update(editing.id, payload)
      toast.success('Impressora atualizada', payload.name)
    } else {
      await printersService.create(payload)
      toast.success('Impressora cadastrada', payload.name)
    }
    setFormOpen(false)
    await refresh()
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await printersService.remove(deleting.id)
      toast.success('Impressora excluída', deleting.name)
      await refresh()
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
    } finally {
      setDeleting(null)
      setDeleteLoading(false)
    }
  }

  let content
  if (loading && printers.length === 0) {
    content = (
      <section className="card">
        <LoadingState />
      </section>
    )
  } else if (error && printers.length === 0) {
    content = (
      <section className="card">
        <ErrorState message={error} onRetry={() => void refresh()} />
      </section>
    )
  } else if (printers.length === 0) {
    content = (
      <section className="card">
        <EmptyState
          icon={<PrinterIcon className="h-5 w-5" />}
          title="Nenhuma impressora cadastrada."
          description="Cadastre suas impressoras para calcular a bandeja e acompanhar as perdas."
          action={
            <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
              Nova impressora
            </Button>
          }
        />
      </section>
    )
  } else {
    content = (
      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        {printers.map((printer) => (
          <article key={printer.id} className="card flex flex-col p-5">
            <div className="flex items-start justify-between gap-3">
              <div className="min-w-0">
                <div className="flex flex-wrap items-center gap-2">
                  <h2 className="truncate font-semibold text-zinc-900 dark:text-zinc-50">{printer.name}</h2>
                  {!printer.active && <Badge>Inativa</Badge>}
                </div>
                <p className="text-xs text-zinc-500 dark:text-zinc-400">{printer.model_label ?? printer.brand ?? 'Modelo personalizado'}</p>
              </div>
              <div className="flex shrink-0 gap-1">
                <Button
                  variant="ghost"
                  size="sm"
                  aria-label="Editar"
                  icon={<Pencil className="h-3.5 w-3.5" />}
                  onClick={() => {
                    setEditing(printer)
                    setFormOpen(true)
                  }}
                />
                <Button
                  variant="ghost"
                  size="sm"
                  aria-label="Excluir"
                  className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                  icon={<Trash2 className="h-3.5 w-3.5" />}
                  onClick={() => setDeleting(printer)}
                />
              </div>
            </div>

            <div className="mx-auto mt-4 w-32">
              <PlateDiagram bedWidth={printer.bed_width_mm} bedDepth={printer.bed_depth_mm} margin={printer.edge_margin_mm} />
            </div>

            <dl className="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
              <Spec
                label="Bandeja"
                value={formatDecimal(printer.bed_width_mm) + ' × ' + formatDecimal(printer.bed_depth_mm) + ' × ' + formatDecimal(printer.max_height_mm) + ' mm'}
              />
              <Spec label="Cores" value={printer.color_slots > 1 ? printer.color_slots + ' cores' : '1 cor'} />
              <Spec
                label="Consumo"
                value={formatDecimal(printer.power_watts ?? settings?.printer_power_watts ?? 0) + ' W' + (printer.power_watts === null ? ' (padrão)' : '')}
                muted={printer.power_watts === null}
              />
              <Spec
                label="Hora"
                value={formatCurrency(printer.hourly_rate ?? settings?.hourly_rate ?? 0) + (printer.hourly_rate === null ? ' (padrão)' : '')}
                muted={printer.hourly_rate === null}
              />
              <Spec label="Purga / troca" value={formatDecimal(printer.purge_grams_per_change) + ' g'} />
              <Spec label="Impressões" value={formatInteger(printer.print_jobs_count ?? 0)} />
            </dl>

            {printer.connection.type !== 'manual' && printer.active && <PrinterLivePanel printer={printer} />}
          </article>
        ))}
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Impressoras"
        description="Bandeja, consumo e purga de cada máquina — usados no cálculo de capacidade e de perdas."
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Nova impressora
          </Button>
        }
      />

      {content}

      {printers.length > 0 && <PlateCalculator printers={printers.filter((p) => p.active)} products={products} />}

      <PrinterFormModal open={formOpen} printer={editing} models={models}
        connectionTypes={connectionTypes}
        onClose={() => setFormOpen(false)} onSubmit={handleSubmit} />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir impressora?"
        description="Impressoras com impressões registradas não podem ser excluídas — desative-as."
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
