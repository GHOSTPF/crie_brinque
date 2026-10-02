import { useEffect, useMemo, useState, type FormEvent } from 'react'
import { CheckCircle2, Plus, Trash2, XCircle } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { useServerCalculation } from '@/hooks/useServerCalculation'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatDecimal, formatDuration, formatWeight, numberToInput, parseNumberInput } from '@/lib/format'
import { printersService } from '@/services/printers'
import { printJobsService } from '@/services/printJobs'
import type { FieldErrors } from '@/types/api'
import type { Filament } from '@/types/filament'
import type { Material } from '@/types/material'
import type { PlateCapacityPayload, Printer } from '@/types/printer'
import type { PrintJob, PrintJobFilamentPayload, PrintJobPayload, PrintJobPreviewPayload } from '@/types/printJob'
import type { Product } from '@/types/product'
import { PrintJobResultPanel } from './PrintJobResultPanel'

type PrintJobField = keyof PrintJobPayload | `filaments.${number}.grams` | `filaments.${number}.filament_id`

/** Linha da baixa de filamento: grams vazio = recebe o restante do total. */
interface FilamentRow {
  filament_id: string
  grams: string
}

const EMPTY_ROW: FilamentRow = { filament_id: '', grams: '' }

interface FormValues {
  filaments: FilamentRow[]
  printer_id: string
  product_id: string
  material_id: string
  name: string
  printed_at: string
  pieces_planned: string
  pieces_ok: string
  grams_per_piece: string
  waste_grams: string
  color_changes: string
  print_time_minutes: string
  progress_percent: string
  notes: string
}

function today(): string {
  const now = new Date()
  const pad = (value: number) => String(value).padStart(2, '0')
  return now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate())
}

function emptyForm(printers: Printer[]): FormValues {
  return {
    printer_id: printers.length > 0 ? String(printers[0].id) : '',
    product_id: '',
    material_id: '',
    name: '',
    printed_at: today(),
    pieces_planned: '1',
    pieces_ok: '1',
    grams_per_piece: '',
    waste_grams: '',
    color_changes: '',
    print_time_minutes: '',
    progress_percent: '100',
    notes: '',
    filaments: [EMPTY_ROW],
  }
}

function toForm(job: PrintJob): FormValues {
  return {
    printer_id: String(job.printer_id),
    product_id: job.product_id ? String(job.product_id) : '',
    material_id: job.material_id ? String(job.material_id) : '',
    name: job.name,
    printed_at: job.printed_at,
    pieces_planned: String(job.pieces_planned),
    pieces_ok: String(job.pieces_ok),
    grams_per_piece: numberToInput(job.grams_per_piece),
    waste_grams: job.waste_grams > 0 ? numberToInput(job.waste_grams) : '',
    color_changes: job.color_changes > 0 ? String(job.color_changes) : '',
    print_time_minutes: String(job.print_time_minutes),
    progress_percent: String(job.progress_percent),
    notes: job.notes ?? '',
    filaments: job.filaments.some((f) => f.filament_id !== null)
      ? job.filaments
          .filter((f) => f.filament_id !== null)
          .map((f) => ({ filament_id: String(f.filament_id), grams: f.auto ? '' : numberToInput(f.grams) }))
      : [EMPTY_ROW],
  }
}

interface Parsed {
  errors: FieldErrors<PrintJobField>
  payload: PrintJobPayload | null
}

function validate(values: FormValues): Parsed {
  const errors: FieldErrors<PrintJobField> = {}

  if (!values.printer_id) errors.printer_id = 'Escolha a impressora.'
  const name = values.name.trim()
  if (!values.product_id && (name.length < 2 || name.length > 150)) errors.name = 'Informe um nome ou escolha um produto.'
  if (!/^\d{4}-\d{2}-\d{2}$/.test(values.printed_at)) errors.printed_at = 'Informe a data.'

  const integer = (value: string, field: PrintJobField, min: number, max: number, message: string) => {
    const parsed = parseNumberInput(value)
    if (parsed === null || !Number.isInteger(parsed) || parsed < min || parsed > max) errors[field] = message
    return parsed
  }
  const optionalNumber = (value: string, field: PrintJobField, max: number, isInteger = false) => {
    if (value.trim() === '') return null
    const parsed = parseNumberInput(value)
    if (parsed === null || parsed < 0 || parsed > max || (isInteger && !Number.isInteger(parsed))) errors[field] = 'Valor inválido.'
    return parsed
  }

  const planned = integer(values.pieces_planned, 'pieces_planned', 1, 100000, 'Mínimo 1 peça.')
  const ok = integer(values.pieces_ok, 'pieces_ok', 0, 100000, 'Número inteiro.')
  if (planned !== null && ok !== null && ok > planned) errors.pieces_ok = 'Mais boas que planejadas.'

  const grams = parseNumberInput(values.grams_per_piece)
  if (grams === null || grams <= 0 || grams > 100000) errors.grams_per_piece = 'Informe o peso em gramas.'

  const minutes = integer(values.print_time_minutes, 'print_time_minutes', 1, 100000, 'Tempo em minutos.')
  const waste = optionalNumber(values.waste_grams, 'waste_grams', 100000)
  const changes = optionalNumber(values.color_changes, 'color_changes', 1000000, true)

  let progress: number | null = null
  if (values.progress_percent.trim() !== '') {
    progress = integer(values.progress_percent, 'progress_percent', 1, 100, 'Entre 1 e 100.')
  }
  if (values.notes.length > 2000) errors.notes = 'Máximo de 2000 caracteres.'

  // Baixa de filamento: linhas sem filamento escolhido são ignoradas.
  const filaments: PrintJobFilamentPayload[] = []
  const seen = new Set<string>()
  values.filaments.forEach((row, index) => {
    if (!row.filament_id) return
    if (seen.has(row.filament_id)) errors[`filaments.${index}.filament_id`] = 'Filamento repetido.'
    seen.add(row.filament_id)
    let rowGrams: number | null = null
    if (row.grams.trim() !== '') {
      rowGrams = parseNumberInput(row.grams)
      if (rowGrams === null || rowGrams <= 0 || rowGrams > 100000) errors[`filaments.${index}.grams`] = 'Gramas inválidas.'
    }
    filaments.push({ filament_id: Number(row.filament_id), grams: rowGrams })
  })
  if (filaments.filter((f) => f.grams === null).length > 1) {
    errors.filaments = 'Só um filamento pode ficar sem gramas (ele recebe o restante).'
  }

  if (Object.keys(errors).length > 0) return { errors, payload: null }

  return {
    errors,
    payload: {
      printer_id: Number(values.printer_id),
      product_id: values.product_id ? Number(values.product_id) : null,
      material_id: values.material_id ? Number(values.material_id) : null,
      name: name || null,
      printed_at: values.printed_at,
      pieces_planned: planned as number,
      pieces_ok: ok as number,
      grams_per_piece: grams as number,
      waste_grams: waste,
      color_changes: changes,
      print_time_minutes: minutes as number,
      progress_percent: progress,
      notes: values.notes.trim() || null,
      filaments,
    },
  }
}

const requestPreview = (payload: PrintJobPreviewPayload, signal: AbortSignal) => printJobsService.preview(payload, signal)

interface CapacityInput {
  printerId: number
  payload: PlateCapacityPayload
}

const requestCapacity = (input: CapacityInput, signal: AbortSignal) => printersService.capacity(input.printerId, input.payload, signal)

export interface PrintJobFormModalProps {
  open: boolean
  job: PrintJob | null
  printers: Printer[]
  products: Product[]
  materials: Material[]
  filaments: Filament[]
  onClose: () => void
  onSubmit: (payload: PrintJobPayload) => Promise<void>
}

export function PrintJobFormModal({ open, job, printers, products, materials, filaments, onClose, onSubmit }: PrintJobFormModalProps) {
  const [values, setValues] = useState<FormValues>(() => emptyForm(printers))
  const [errors, setErrors] = useState<FieldErrors<PrintJobField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)
  // Enquanto o tempo não for digitado à mão, segue tempo do produto × peças.
  const [timeTouched, setTimeTouched] = useState(false)

  useEffect(() => {
    if (!open) return
    setValues(job ? toForm(job) : emptyForm(printers.filter((p) => p.active)))
    setTimeTouched(job !== null)
    setErrors({})
    setFormError(null)
    // Reinicia só ao abrir; a lista de impressoras não deve apagar o que foi digitado.
  }, [open, job])

  const product = products.find((p) => String(p.id) === values.product_id) ?? null
  const printer = printers.find((p) => String(p.id) === values.printer_id) ?? null

  const set = <K extends keyof FormValues>(key: K, value: FormValues[K]) => {
    setValues((current) => {
      const next = { ...current, [key]: value }
      if (key === 'pieces_planned' && product && !timeTouched) {
        const planned = parseNumberInput(String(value))
        if (planned && planned > 0) next.print_time_minutes = String(Math.round(product.print_time_minutes * planned))
      }
      return next
    })
  }

  const chooseProduct = (id: string) => {
    const chosen = products.find((p) => String(p.id) === id)
    setValues((current) => {
      if (!chosen) return { ...current, product_id: '' }
      const planned = parseNumberInput(current.pieces_planned) ?? 1
      return {
        ...current,
        product_id: id,
        name: current.name.trim() === '' || products.some((p) => p.name === current.name) ? chosen.name : current.name,
        grams_per_piece: numberToInput(chosen.weight_grams),
        material_id: chosen.material_id ? String(chosen.material_id) : current.material_id,
        print_time_minutes: timeTouched ? current.print_time_minutes : String(Math.round(chosen.print_time_minutes * Math.max(1, planned))),
      }
    })
  }

  const setAllOk = () => setValues((current) => ({ ...current, pieces_ok: current.pieces_planned, progress_percent: '100' }))
  const setFailed = () => setValues((current) => ({ ...current, pieces_ok: '0' }))

  const parsed = useMemo(() => validate(values), [values])
  // A prévia não depende de nome, data nem observações.
  const previewInput = useMemo<PrintJobPreviewPayload | null>(() => {
    const { payload } = validate({ ...values, name: 'prévia', printed_at: today(), notes: '', filaments: [] })
    if (!payload) return null
    return {
      printer_id: payload.printer_id,
      product_id: payload.product_id,
      material_id: payload.material_id,
      pieces_planned: payload.pieces_planned,
      pieces_ok: payload.pieces_ok,
      grams_per_piece: payload.grams_per_piece,
      waste_grams: payload.waste_grams,
      color_changes: payload.color_changes,
      print_time_minutes: payload.print_time_minutes,
      progress_percent: payload.progress_percent,
    }
  }, [values])
  const { result: preview, loading: previewLoading, error: previewError } = useServerCalculation(previewInput, requestPreview)

  // Sugestão de quantas peças cabem, quando o produto tem medidas.
  const capacityInput = useMemo<CapacityInput | null>(() => {
    if (!printer || !product || !product.width_mm || !product.depth_mm || !product.height_mm) return null
    return {
      printerId: printer.id,
      payload: {
        width_mm: product.width_mm,
        depth_mm: product.depth_mm,
        height_mm: product.height_mm,
        spacing_mm: null,
        weight_grams: null,
        print_time_minutes: null,
        material_id: null,
      },
    }
  }, [printer, product])
  const { result: capacity } = useServerCalculation(capacityInput, requestCapacity)
  const fits = capacity?.capacity.pieces ?? null

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)
    setErrors(parsed.errors)
    if (!parsed.payload) return

    setSaving(true)
    try {
      await onSubmit(parsed.payload)
    } catch (error) {
      const fieldErrors = getFieldErrors<PrintJobField>(error)
      setErrors(fieldErrors)
      setFormError(Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const setRow = (index: number, patch: Partial<FilamentRow>) => {
    setValues((current) => {
      const rows = current.filaments.map((row, i) => (i === index ? { ...row, ...patch } : row))
      let materialId = current.material_id
      // Escolheu o filamento e o material está vazio: usa o tipo do filamento (preço/kg).
      if (patch.filament_id && !materialId) {
        const chosen = filaments.find((f) => String(f.id) === patch.filament_id)
        if (chosen?.material_id) materialId = String(chosen.material_id)
      }
      return { ...current, filaments: rows, material_id: materialId }
    })
  }
  const addRow = () => setValues((current) => ({ ...current, filaments: [...current.filaments, { filament_id: '', grams: '' }] }))
  const removeRow = (index: number) =>
    setValues((current) => {
      const rows = current.filaments.filter((_, i) => i !== index)
      return { ...current, filaments: rows.length > 0 ? rows : [EMPTY_ROW] }
    })

  // Gramas que a linha "automática" vai receber (total da prévia − as informadas).
  const explicitGrams = values.filaments.reduce((sum, row) => sum + (row.filament_id ? (parseNumberInput(row.grams) ?? 0) : 0), 0)
  const autoGrams = preview ? Math.max(0, preview.grams.total - explicitGrams) : null
  const filamentOptions = [
    { value: '', label: 'Sem baixa no estoque' },
    ...filaments.map((f) => ({ value: String(f.id), label: f.name + ' · ' + f.color_name + ' (' + formatWeight(f.total_grams) + ')' })),
  ]

  const printerOptions = printers
    .filter((p) => p.active || String(p.id) === values.printer_id)
    .map((p) => ({ value: String(p.id), label: p.name }))
  const minutes = parseNumberInput(values.print_time_minutes)

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving}
      size="lg"
      title={job ? 'Editar impressão' : 'Registrar impressão'}
      description="Uma bandeja impressa: quantas peças saíram boas, quanto filamento foi gasto e quanto se perdeu."
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="print-job-form" loading={saving}>
            {job ? 'Salvar' : 'Registrar'}
          </Button>
        </>
      }
    >
      <div className="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <form id="print-job-form" onSubmit={handleSubmit} noValidate className="space-y-4">
          {formError && (
            <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
              {formError}
            </div>
          )}

          <div className="grid grid-cols-2 gap-4">
            <Field label="Impressora" htmlFor="job-printer" error={errors.printer_id} required>
              <Select id="job-printer" options={printerOptions} value={values.printer_id} onChange={(e) => set('printer_id', e.target.value)} invalid={!!errors.printer_id} placeholder="Escolha" />
            </Field>
            <Field label="Data" htmlFor="job-date" error={errors.printed_at} required>
              <Input id="job-date" type="date" value={values.printed_at} onChange={(e) => set('printed_at', e.target.value)} invalid={!!errors.printed_at} />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-4">
            <Field label="Produto" htmlFor="job-product" error={errors.product_id} hint="Preenche peso e tempo">
              <Select
                id="job-product"
                options={[{ value: '', label: 'Nenhum' }, ...products.map((p) => ({ value: String(p.id), label: p.name }))]}
                value={values.product_id}
                onChange={(e) => chooseProduct(e.target.value)}
              />
            </Field>
            <Field label="Nome da bandeja" htmlFor="job-name" error={errors.name} required={!values.product_id}>
              <Input id="job-name" value={values.name} onChange={(e) => set('name', e.target.value)} invalid={!!errors.name} maxLength={150} placeholder={product?.name ?? 'Polvos rosa'} />
            </Field>
          </div>

          <div className="grid grid-cols-3 gap-4">
            <Field
              label="Peças na bandeja"
              htmlFor="job-planned"
              error={errors.pieces_planned}
              required
              hint={
                fits !== null && fits > 0 ? (
                  <button type="button" className="text-brand-600 hover:underline dark:text-brand-400" onClick={() => set('pieces_planned', String(fits))}>
                    Cabem {fits}
                  </button>
                ) : undefined
              }
            >
              <Input id="job-planned" inputMode="numeric" value={values.pieces_planned} onChange={(e) => set('pieces_planned', e.target.value)} invalid={!!errors.pieces_planned} />
            </Field>
            <Field label="Peças boas" htmlFor="job-ok" error={errors.pieces_ok} required>
              <Input id="job-ok" inputMode="numeric" value={values.pieces_ok} onChange={(e) => set('pieces_ok', e.target.value)} invalid={!!errors.pieces_ok} />
            </Field>
            <Field label="Peso por peça" htmlFor="job-grams" error={errors.grams_per_piece} required>
              <Input id="job-grams" inputMode="decimal" value={values.grams_per_piece} onChange={(e) => set('grams_per_piece', e.target.value)} invalid={!!errors.grams_per_piece} trailing="g" />
            </Field>
          </div>

          <div className="flex flex-wrap gap-2">
            <Button type="button" size="sm" variant="secondary" icon={<CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />} onClick={setAllOk}>
              Todas boas
            </Button>
            <Button type="button" size="sm" variant="secondary" icon={<XCircle className="h-3.5 w-3.5 text-red-600" />} onClick={setFailed}>
              Bandeja perdida
            </Button>
          </div>

          <div className="grid grid-cols-2 gap-4">
            <Field
              label="Tempo da bandeja"
              htmlFor="job-time"
              error={errors.print_time_minutes}
              required
              hint={minutes && minutes > 0 ? formatDuration(minutes) + ' (completa)' : 'Em minutos, do fatiador'}
            >
              <Input
                id="job-time"
                inputMode="numeric"
                value={values.print_time_minutes}
                onChange={(e) => {
                  setTimeTouched(true)
                  set('print_time_minutes', e.target.value)
                }}
                invalid={!!errors.print_time_minutes}
                trailing="min"
              />
            </Field>
            <Field label="Chegou a imprimir" htmlFor="job-progress" error={errors.progress_percent} hint="Falhou no meio? Ex.: 35">
              <Input id="job-progress" inputMode="numeric" value={values.progress_percent} onChange={(e) => set('progress_percent', e.target.value)} invalid={!!errors.progress_percent} trailing="%" placeholder="100" />
            </Field>
          </div>

          <div className="grid grid-cols-3 gap-4">
            <Field label="Suporte / brim / torre" htmlFor="job-waste" error={errors.waste_grams} hint="Bandeja inteira">
              <Input id="job-waste" inputMode="decimal" value={values.waste_grams} onChange={(e) => set('waste_grams', e.target.value)} invalid={!!errors.waste_grams} trailing="g" placeholder="0" />
            </Field>
            <Field
              label="Trocas de cor"
              htmlFor="job-changes"
              error={errors.color_changes}
              hint={printer ? formatDecimal(printer.purge_grams_per_change) + ' g cada' : undefined}
            >
              <Input id="job-changes" inputMode="numeric" value={values.color_changes} onChange={(e) => set('color_changes', e.target.value)} invalid={!!errors.color_changes} placeholder="0" />
            </Field>
            <Field label="Material" htmlFor="job-material" error={errors.material_id}>
              <Select
                id="job-material"
                options={[{ value: '', label: 'Preço padrão' }, ...materials.map((m) => ({ value: String(m.id), label: m.name }))]}
                value={values.material_id}
                onChange={(e) => set('material_id', e.target.value)}
              />
            </Field>
          </div>

          <fieldset className="space-y-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
            <legend className="px-1 text-sm font-medium text-zinc-700 dark:text-zinc-300">Baixa no estoque de filamento</legend>
            <p className="text-xs text-zinc-500 dark:text-zinc-400">
              Sai tudo o que a bandeja gastou (peças, falhas, purga e suporte). Gramas em branco = o restante do total. Multicor: adicione uma linha
              por cor.
            </p>
            {values.filaments.map((row, index) => {
              const chosen = filaments.find((f) => String(f.id) === row.filament_id)
              const rowGrams = row.grams.trim() === '' ? autoGrams : parseNumberInput(row.grams)
              // Na edição, o que esta impressão já baixou volta antes da nova baixa.
              const alreadyUsed = job?.filaments.find((f) => String(f.filament_id) === row.filament_id)?.grams ?? 0
              const available = chosen ? chosen.total_grams + alreadyUsed : 0
              const short = chosen && rowGrams !== null && rowGrams > available + 0.001
              const gramsError = errors[`filaments.${index}.grams`] ?? errors[`filaments.${index}.filament_id`]
              return (
                <div key={index}>
                  <div className="flex items-start gap-2">
                    {chosen && (
                      <span
                        className="mt-2.5 h-4 w-4 shrink-0 rounded-full ring-1 ring-black/10 dark:ring-white/20"
                        style={{ background: chosen.color_hex ?? '#a1a1aa' }}
                        aria-hidden="true"
                      />
                    )}
                    <div className="min-w-0 flex-1">
                      <Select
                        aria-label={'Filamento ' + (index + 1)}
                        options={filamentOptions}
                        value={row.filament_id}
                        onChange={(e) => setRow(index, { filament_id: e.target.value })}
                      />
                    </div>
                    <div className="w-36 shrink-0">
                      <Input
                        aria-label={'Gramas do filamento ' + (index + 1)}
                        inputMode="decimal"
                        value={row.grams}
                        onChange={(e) => setRow(index, { grams: e.target.value })}
                        invalid={!!gramsError}
                        disabled={!row.filament_id}
                        trailing="g"
                        placeholder={autoGrams !== null && row.filament_id ? 'resto: ' + formatDecimal(autoGrams) : 'resto'}
                      />
                    </div>
                    {values.filaments.length > 1 && (
                      <Button type="button" variant="ghost" size="sm" className="mt-0.5" aria-label="Remover filamento" icon={<Trash2 className="h-3.5 w-3.5" />} onClick={() => removeRow(index)} />
                    )}
                  </div>
                  {gramsError && <p className="mt-1 text-xs text-red-600 dark:text-red-400">{gramsError}</p>}
                  {!gramsError && short && chosen && (
                    <p className="mt-1 text-xs text-amber-600 dark:text-amber-400">Estoque insuficiente: há {formatWeight(available)} deste filamento.</p>
                  )}
                </div>
              )
            })}
            {errors.filaments && <p className="text-xs text-red-600 dark:text-red-400">{errors.filaments}</p>}
            {values.filaments.length < filaments.length && (
              <Button type="button" variant="ghost" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={addRow}>
                Adicionar outra cor
              </Button>
            )}
          </fieldset>

          <Field label="Observações" htmlFor="job-notes" error={errors.notes}>
            <Textarea id="job-notes" rows={2} value={values.notes} onChange={(e) => set('notes', e.target.value)} maxLength={2000} placeholder="O que deu errado? Ex.: descolou da mesa, entupiu..." />
          </Field>
        </form>

        <aside className="rounded-xl border border-zinc-200 bg-zinc-50/60 p-4 dark:border-zinc-800 dark:bg-zinc-900/60" aria-live="polite">
          <div className="mb-3 flex items-center justify-between">
            <h3 className="text-sm font-semibold text-zinc-900 dark:text-zinc-50">Resultado</h3>
            {previewLoading && <Spinner className="h-4 w-4 text-zinc-400" />}
          </div>
          {preview ? (
            <PrintJobResultPanel result={preview} />
          ) : (
            <p className="text-sm text-zinc-500 dark:text-zinc-400">{previewError ?? 'Preencha impressora, peças, peso e tempo para ver o cálculo.'}</p>
          )}
        </aside>
      </div>
    </Modal>
  )
}
