import { useState } from 'react'
import { Link } from 'react-router-dom'
import { CircleDollarSign, Gauge, Layers, Pencil, Plus, Printer as PrinterIcon, Recycle, Trash2 } from 'lucide-react'
import { StatCard } from '@/components/dashboard/StatCard'
import { GramsBar, STATUS_LABELS, STATUS_TONES } from '@/components/printJobs/PrintJobResultPanel'
import { PrintJobFormModal } from '@/components/printJobs/PrintJobFormModal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { Input } from '@/components/ui/Input'
import { SearchInput } from '@/components/ui/SearchInput'
import { Select } from '@/components/ui/Select'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { Tabs } from '@/components/ui/Tabs'
import { useDebounce } from '@/hooks/useDebounce'
import { useMaterials } from '@/hooks/useMaterials'
import { useFilaments } from '@/hooks/useFilaments'
import { usePrinters } from '@/hooks/usePrinters'
import { usePrintJobs } from '@/hooks/usePrintJobs'
import { useProducts } from '@/hooks/useProducts'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage } from '@/lib/errors'
import { formatCurrency, formatDate, formatDecimal, formatDuration, formatInteger, formatWeight } from '@/lib/format'
import { printJobsService } from '@/services/printJobs'
import type { PrintJob, PrintJobPayload, PrintJobStatus } from '@/types/printJob'

type StatusTab = 'all' | PrintJobStatus

function percent(value: number | null): string {
  return value === null ? '—' : formatDecimal(value) + '%'
}

export default function PrintJobs() {
  const [search, setSearch] = useState('')
  const debouncedSearch = useDebounce(search)
  const [printerFilter, setPrinterFilter] = useState('')
  const [status, setStatus] = useState<StatusTab>('all')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')

  const { jobs, summary, loading, error, refresh } = usePrintJobs({
    search: debouncedSearch,
    printer: printerFilter ? Number(printerFilter) : null,
    status: status === 'all' ? null : status,
    from: from || null,
    to: to || null,
  })
  const { printers, loading: printersLoading } = usePrinters()
  const { products } = useProducts({ active: true })
  const { materials } = useMaterials()
  // O estoque muda a cada impressão salva/excluída.
  const { filaments, refresh: refreshFilaments } = useFilaments()
  const toast = useToast()

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<PrintJob | null>(null)
  const [deleting, setDeleting] = useState<PrintJob | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)

  const totals = summary?.totals
  const initial = loading && jobs.length === 0 && !summary
  const filtered = Boolean(debouncedSearch || printerFilter || status !== 'all' || from || to)

  const openCreate = () => {
    setEditing(null)
    setFormOpen(true)
  }

  const handleSubmit = async (payload: PrintJobPayload) => {
    if (editing) {
      await printJobsService.update(editing.id, payload)
      toast.success('Impressão atualizada')
    } else {
      await printJobsService.create(payload)
      toast.success('Impressão registrada')
    }
    setFormOpen(false)
    await Promise.all([refresh(), refreshFilaments()])
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await printJobsService.remove(deleting.id)
      toast.success('Impressão excluída', deleting.name)
      await Promise.all([refresh(), refreshFilaments()])
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
    } finally {
      setDeleting(null)
      setDeleteLoading(false)
    }
  }

  let content
  if (initial) {
    content = <LoadingState />
  } else if (error && jobs.length === 0) {
    content = <ErrorState message={error} onRetry={() => void refresh()} />
  } else if (jobs.length === 0) {
    content = (
      <EmptyState
        icon={<Layers className="h-5 w-5" />}
        title={filtered ? 'Nenhuma impressão encontrada.' : 'Nenhuma impressão registrada.'}
        description={filtered ? 'Ajuste os filtros.' : 'Registre cada bandeja para ver o que foi aproveitado e o que foi perdido.'}
        action={
          !filtered &&
          printers.length > 0 && (
            <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
              Registrar impressão
            </Button>
          )
        }
      />
    )
  } else {
    content = (
      <ul className="divide-y divide-zinc-100 dark:divide-zinc-800">
        {jobs.map((job) => (
          <li key={job.id} className="grid gap-3 px-4 py-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_auto] lg:items-center lg:px-5">
            <div className="min-w-0">
              <div className="flex flex-wrap items-center gap-2">
                <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{job.name}</p>
                <Badge tone={STATUS_TONES[job.result.status]}>{STATUS_LABELS[job.result.status]}</Badge>
              </div>
              <p className="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                {formatDate(job.printed_at)} · {job.printer.name} · {formatDuration(job.result.minutes_used)}
                {job.progress_percent < 100 ? ' · parou em ' + job.progress_percent + '%' : ''}
              </p>
              {job.filaments.length > 0 && (
                <p className="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400" title="Baixado do estoque de filamento">
                  {job.filaments.map((f, index) => (
                    <span key={index} className="inline-flex items-center gap-1">
                      <span className="h-2 w-2 rounded-full ring-1 ring-black/10 dark:ring-white/20" style={{ background: f.color_hex ?? '#a1a1aa' }} />
                      {f.name} −{formatWeight(f.grams)}
                    </span>
                  ))}
                </p>
              )}
              {job.notes && <p className="mt-1 truncate text-xs italic text-zinc-500 dark:text-zinc-400">{job.notes}</p>}
            </div>

            <div className="min-w-0">
              <div className="mb-1.5 flex items-baseline justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400">
                <span>
                  <span className="tabular font-semibold text-zinc-900 dark:text-zinc-100">
                    {job.pieces_ok}/{job.pieces_planned}
                  </span>{' '}
                  peças boas
                </span>
                <span>
                  perdeu <span className="tabular font-semibold text-red-600 dark:text-red-400">{formatWeight(job.result.grams.lost)}</span> de{' '}
                  {formatWeight(job.result.grams.total)}
                </span>
              </div>
              <div className="flex h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                <div className="bg-emerald-500" style={{ width: (job.result.grams.good / (job.result.grams.total || 1)) * 100 + '%' }} />
                <div className="bg-red-500" style={{ width: (job.result.grams.failed / (job.result.grams.total || 1)) * 100 + '%' }} />
                <div className="bg-amber-400" style={{ width: (job.result.grams.purge / (job.result.grams.total || 1)) * 100 + '%' }} />
                <div className="bg-zinc-400" style={{ width: (job.result.grams.waste / (job.result.grams.total || 1)) * 100 + '%' }} />
              </div>
            </div>

            <div className="flex items-center justify-between gap-4 lg:justify-end">
              <div className="text-right">
                <p className="tabular text-sm font-medium text-zinc-900 dark:text-zinc-100">
                  {job.result.costs.per_good_piece === null ? '—' : formatCurrency(job.result.costs.per_good_piece)}
                  <span className="text-xs font-normal text-zinc-500"> /peça</span>
                </p>
                <p className={'tabular text-xs ' + (job.result.costs.loss > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500')}>
                  {job.result.costs.loss > 0 ? 'perdeu ' + formatCurrency(job.result.costs.loss) : 'sem perda'}
                </p>
              </div>
              <div className="flex gap-1">
                <Button
                  variant="ghost"
                  size="sm"
                  aria-label="Editar"
                  icon={<Pencil className="h-3.5 w-3.5" />}
                  onClick={() => {
                    setEditing(job)
                    setFormOpen(true)
                  }}
                />
                <Button
                  variant="ghost"
                  size="sm"
                  aria-label="Excluir"
                  className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                  icon={<Trash2 className="h-3.5 w-3.5" />}
                  onClick={() => setDeleting(job)}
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
        title="Impressões e perdas"
        description="Cada bandeja impressa: gramas aproveitadas, gramas perdidas e quanto isso custou."
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate} disabled={printers.length === 0}>
            Registrar impressão
          </Button>
        }
      />

      {!printersLoading && printers.length === 0 && (
        <div className="card flex flex-col gap-3 p-4 text-sm text-zinc-600 sm:flex-row sm:items-center sm:justify-between dark:text-zinc-300">
          <span className="flex items-center gap-2">
            <PrinterIcon className="h-4 w-4 text-zinc-400" /> Cadastre suas impressoras antes de registrar impressões.
          </span>
          <Link to="/impressoras" className="font-medium text-brand-600 hover:underline dark:text-brand-400">
            Ir para Impressoras
          </Link>
        </div>
      )}

      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard
          label="Custo perdido com falhas"
          value={formatCurrency(totals?.loss_cost ?? 0)}
          hint={totals ? 'de ' + formatCurrency(totals.total_cost) + ' gastos' : undefined}
          icon={CircleDollarSign}
          accent="amber"
          loading={initial}
        />
        <StatCard
          label="Filamento perdido"
          value={formatWeight(totals?.lost_grams ?? 0)}
          hint={totals ? 'de ' + formatWeight(totals.total_grams) + ' · ' + formatCurrency(totals.lost_filament_cost) : undefined}
          icon={Recycle}
          accent="violet"
          loading={initial}
        />
        <StatCard
          label="Aproveitamento"
          value={percent(totals?.efficiency_percent ?? null)}
          hint={totals ? formatInteger(totals.pieces_ok) + ' de ' + formatInteger(totals.pieces_planned) + ' peças boas' : undefined}
          icon={Gauge}
          accent="emerald"
          loading={initial}
        />
        <StatCard
          label="Bandejas sem falha"
          value={percent(totals?.success_rate ?? null)}
          hint={totals ? formatInteger(totals.jobs) + ' bandejas · ' + formatInteger(totals.jobs_failed) + ' perdidas' : undefined}
          icon={Layers}
          accent="indigo"
          loading={initial}
        />
      </div>

      {totals && totals.total_grams > 0 && (
        <section className="card p-5" aria-label="Para onde foi o filamento">
          <h2 className="mb-3 text-sm font-semibold text-zinc-900 dark:text-zinc-50">Para onde foi o filamento</h2>
          <GramsBar
            grams={{
              model: totals.good_grams + totals.failed_grams,
              purge: totals.purge_grams,
              waste: totals.waste_grams,
              total: totals.total_grams,
              good: totals.good_grams,
              failed: totals.failed_grams,
              lost: totals.lost_grams,
            }}
          />
        </section>
      )}

      {summary && summary.printers.length > 0 && (
        <section className="card overflow-hidden" aria-label="Perdas por impressora">
          <h2 className="px-5 pt-4 text-sm font-semibold text-zinc-900 dark:text-zinc-50">Por impressora</h2>
          <div className="overflow-x-auto">
            <table className="mt-2 w-full min-w-[640px] text-sm">
              <thead className="text-left text-xs text-zinc-500 dark:text-zinc-400">
                <tr className="border-b border-zinc-100 dark:border-zinc-800">
                  <th className="px-5 py-2 font-medium">Impressora</th>
                  <th className="px-3 py-2 text-right font-medium">Bandejas</th>
                  <th className="px-3 py-2 text-right font-medium">Sem falha</th>
                  <th className="px-3 py-2 text-right font-medium">Peças boas</th>
                  <th className="px-3 py-2 text-right font-medium">Gasto</th>
                  <th className="px-3 py-2 text-right font-medium">Perdido</th>
                  <th className="px-3 py-2 text-right font-medium">Aproveit.</th>
                  <th className="px-3 py-2 text-right font-medium">R$/peça boa</th>
                  <th className="px-5 py-2 text-right font-medium">Custo perdido</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-zinc-100 dark:divide-zinc-800">
                {summary.printers.map((row) => (
                  <tr key={row.id} className="tabular text-zinc-700 dark:text-zinc-300">
                    <td className="px-5 py-2.5 font-medium text-zinc-900 dark:text-zinc-100">{row.name}</td>
                    <td className="px-3 py-2.5 text-right">{formatInteger(row.jobs)}</td>
                    <td className="px-3 py-2.5 text-right">{percent(row.success_rate)}</td>
                    <td className="px-3 py-2.5 text-right">
                      {formatInteger(row.pieces_ok)}/{formatInteger(row.pieces_planned)}
                    </td>
                    <td className="px-3 py-2.5 text-right">{formatWeight(row.total_grams)}</td>
                    <td className="px-3 py-2.5 text-right text-red-600 dark:text-red-400">{formatWeight(row.lost_grams)}</td>
                    <td className="px-3 py-2.5 text-right">{percent(row.efficiency_percent)}</td>
                    <td className="px-3 py-2.5 text-right">{row.cost_per_good_piece === null ? '—' : formatCurrency(row.cost_per_good_piece)}</td>
                    <td className="px-5 py-2.5 text-right font-medium">{formatCurrency(row.loss_cost)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      )}

      <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <Tabs<StatusTab>
          ariaLabel="Filtrar por resultado"
          value={status}
          onChange={setStatus}
          items={[
            { value: 'all', label: 'Todas' },
            { value: 'success', label: 'Sucesso' },
            { value: 'partial', label: 'Parcial' },
            { value: 'failed', label: 'Falhou' },
          ]}
        />
        <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
          <SearchInput value={search} onChange={setSearch} placeholder="Buscar bandeja..." className="sm:w-52" />
          <Select
            aria-label="Impressora"
            options={[{ value: '', label: 'Todas as impressoras' }, ...printers.map((p) => ({ value: String(p.id), label: p.name }))]}
            value={printerFilter}
            onChange={(e) => setPrinterFilter(e.target.value)}
            className="sm:w-48"
          />
          <div className="flex items-center gap-2">
            <Input type="date" aria-label="De" value={from} onChange={(e) => setFrom(e.target.value)} className="sm:w-40" />
            <span className="text-xs text-zinc-400">até</span>
            <Input type="date" aria-label="Até" value={to} onChange={(e) => setTo(e.target.value)} className="sm:w-40" />
          </div>
        </div>
      </div>

      <section className="card overflow-hidden" aria-label="Impressões">
        {content}
      </section>

      <PrintJobFormModal
        open={formOpen}
        job={editing}
        printers={printers}
        products={products}
        materials={materials}
        filaments={filaments}
        onClose={() => setFormOpen(false)}
        onSubmit={handleSubmit}
      />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir impressão?"
        description="O registro sai dos totais de gramas e perdas, e o filamento baixado volta para o estoque."
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
