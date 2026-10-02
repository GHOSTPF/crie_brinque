import { useEffect, useState, type FormEvent } from 'react'
import { CheckCircle2, Search } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { useSettings } from '@/hooks/useSettings'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatDecimal, numberToInput, parseNumberInput } from '@/lib/format'
import { printersService } from '@/services/printers'
import type { FieldErrors } from '@/types/api'
import type {
  Printer,
  PrinterConnectionType,
  PrinterConnectionTypeValue,
  PrinterModel,
  PrinterPayload,
  PrinterProbeResult,
} from '@/types/printer'
import { PrinterStateBadge, PrinterStatusDetails } from './PrinterStatusView'

type PrinterField = keyof PrinterPayload | 'connection'

interface FormValues {
  name: string
  model: string
  brand: string
  bed_width_mm: string
  bed_depth_mm: string
  max_height_mm: string
  edge_margin_mm: string
  power_watts: string
  hourly_rate: string
  color_slots: string
  purge_grams_per_change: string
  active: boolean
  notes: string
  connection_type: PrinterConnectionTypeValue
  host: string
  port: string
  serial_number: string
  access_code: string
}

const CUSTOM = 'custom'

const EMPTY: FormValues = {
  name: '',
  model: CUSTOM,
  brand: '',
  bed_width_mm: '',
  bed_depth_mm: '',
  max_height_mm: '',
  edge_margin_mm: '5',
  power_watts: '',
  hourly_rate: '',
  color_slots: '1',
  purge_grams_per_change: '',
  active: true,
  notes: '',
  connection_type: 'manual',
  host: '',
  port: '',
  serial_number: '',
  access_code: '',
}

/** Tipo de conexão sugerido para cada marca dos modelos pré-cadastrados. */
const CONNECTION_BY_BRAND: Record<string, PrinterConnectionTypeValue> = {
  'Bambu Lab': 'bambu_lan',
  Flashforge: 'flashforge_http',
}

function toForm(printer: Printer): FormValues {
  return {
    name: printer.name,
    model: printer.model,
    brand: printer.brand ?? '',
    bed_width_mm: numberToInput(printer.bed_width_mm),
    bed_depth_mm: numberToInput(printer.bed_depth_mm),
    max_height_mm: numberToInput(printer.max_height_mm),
    edge_margin_mm: numberToInput(printer.edge_margin_mm),
    power_watts: numberToInput(printer.power_watts),
    hourly_rate: numberToInput(printer.hourly_rate),
    color_slots: String(printer.color_slots),
    purge_grams_per_change: printer.purge_grams_per_change > 0 ? numberToInput(printer.purge_grams_per_change) : '',
    active: printer.active,
    notes: printer.notes ?? '',
    connection_type: printer.connection.type,
    host: printer.connection.host ?? '',
    port: printer.connection.port ? String(printer.connection.port) : '',
    serial_number: printer.connection.serial_number ?? '',
    // O código salvo nunca volta da API; vazio = manter.
    access_code: '',
  }
}

/** Preenche o formulário com os dados do modelo escolhido. */
function fromModel(current: FormValues, model: PrinterModel): FormValues {
  const label = model.brand + ' ' + model.name
  // Snapmaker U1 usa Moonraker; os modelos antigos da Snapmaker não têm integração.
  const suggested = model.key === 'snapmaker_u1' ? 'moonraker' : CONNECTION_BY_BRAND[model.brand]
  return {
    ...current,
    model: model.key,
    name: current.name.trim() === '' ? label : current.name,
    brand: model.brand,
    bed_width_mm: numberToInput(model.bed_width_mm),
    bed_depth_mm: numberToInput(model.bed_depth_mm),
    max_height_mm: numberToInput(model.max_height_mm),
    edge_margin_mm: numberToInput(model.edge_margin_mm),
    power_watts: numberToInput(model.power_watts),
    color_slots: String(model.color_slots),
    purge_grams_per_change: model.purge_grams_per_change > 0 ? numberToInput(model.purge_grams_per_change) : '',
    connection_type: current.connection_type === 'manual' && suggested ? suggested : current.connection_type,
  }
}

/** Aplica o que a impressora informou (sem apagar o nome digitado). */
function fromProbe(current: FormValues, suggestion: PrinterProbeResult['suggestion']): FormValues {
  const next = { ...current }
  if (suggestion.name && current.name.trim() === '') next.name = suggestion.name
  if (suggestion.model && suggestion.model !== CUSTOM) next.model = suggestion.model
  if (suggestion.brand) next.brand = suggestion.brand
  if (suggestion.bed_width_mm) next.bed_width_mm = numberToInput(suggestion.bed_width_mm)
  if (suggestion.bed_depth_mm) next.bed_depth_mm = numberToInput(suggestion.bed_depth_mm)
  if (suggestion.max_height_mm) next.max_height_mm = numberToInput(suggestion.max_height_mm)
  if (suggestion.power_watts && current.power_watts === '') next.power_watts = numberToInput(suggestion.power_watts)
  if (suggestion.color_slots) next.color_slots = String(suggestion.color_slots)
  if (suggestion.purge_grams_per_change && current.purge_grams_per_change === '') {
    next.purge_grams_per_change = numberToInput(suggestion.purge_grams_per_change)
  }
  if (suggestion.serial_number && current.serial_number === '') next.serial_number = suggestion.serial_number
  return next
}

function connectionErrors(values: FormValues, type: PrinterConnectionType | undefined, hasStoredCode: boolean): FieldErrors<PrinterField> {
  const errors: FieldErrors<PrinterField> = {}
  if (!type || type.value === 'manual') return errors

  if (type.requires_host && values.host.trim() === '') errors.host = 'Informe o IP da impressora.'
  if (values.port.trim() !== '') {
    const port = parseNumberInput(values.port)
    if (port === null || !Number.isInteger(port) || port < 1 || port > 65535) errors.port = 'Porta inválida.'
  }
  if (type.requires_serial && values.serial_number.trim() === '') errors.serial_number = 'Informe o número de série.'
  if (type.requires_access_code && values.access_code.trim() === '' && !hasStoredCode) errors.access_code = 'Informe o código.'
  return errors
}

function validate(
  values: FormValues,
  type: PrinterConnectionType | undefined,
  hasStoredCode: boolean,
): { errors: FieldErrors<PrinterField>; payload: PrinterPayload | null } {
  const errors: FieldErrors<PrinterField> = connectionErrors(values, type, hasStoredCode)

  const name = values.name.trim()
  if (name.length < 2 || name.length > 100) errors.name = 'Informe um nome entre 2 e 100 caracteres.'

  const size = (value: string, field: 'bed_width_mm' | 'bed_depth_mm' | 'max_height_mm') => {
    const parsed = parseNumberInput(value)
    if (parsed === null || parsed <= 0 || parsed > 5000) errors[field] = 'Medida em mm.'
    return parsed
  }
  const width = size(values.bed_width_mm, 'bed_width_mm')
  const depth = size(values.bed_depth_mm, 'bed_depth_mm')
  const height = size(values.max_height_mm, 'max_height_mm')

  const optional = (value: string, field: PrinterField, min: number, max: number, integer = false) => {
    if (value.trim() === '') return null
    const parsed = parseNumberInput(value)
    if (parsed === null || parsed < min || parsed > max || (integer && !Number.isInteger(parsed))) errors[field] = 'Valor inválido.'
    return parsed
  }
  const margin = optional(values.edge_margin_mm, 'edge_margin_mm', 0, 500)
  const watts = optional(values.power_watts, 'power_watts', 0.01, 100000)
  const hourly = optional(values.hourly_rate, 'hourly_rate', 0, 100000)
  const slots = optional(values.color_slots, 'color_slots', 1, 32, true)
  const purge = optional(values.purge_grams_per_change, 'purge_grams_per_change', 0, 1000)

  if (width !== null && depth !== null && margin !== null && (margin * 2 >= width || margin * 2 >= depth)) {
    errors.edge_margin_mm = 'Margem maior que a bandeja.'
  }
  if (values.notes.length > 2000) errors.notes = 'Máximo de 2000 caracteres.'

  if (Object.keys(errors).length > 0) return { errors, payload: null }

  const manual = values.connection_type === 'manual'
  return {
    errors,
    payload: {
      name,
      model: values.model,
      brand: values.brand.trim() || null,
      bed_width_mm: width as number,
      bed_depth_mm: depth as number,
      max_height_mm: height as number,
      edge_margin_mm: margin,
      power_watts: watts,
      hourly_rate: hourly,
      color_slots: slots,
      purge_grams_per_change: purge,
      active: values.active,
      notes: values.notes.trim() || null,
      connection_type: values.connection_type,
      host: manual ? null : values.host.trim() || null,
      port: manual || values.port.trim() === '' ? null : Number(values.port),
      serial_number: manual ? null : values.serial_number.trim() || null,
      access_code: manual ? null : values.access_code.trim() || null,
    },
  }
}

export interface PrinterFormModalProps {
  open: boolean
  printer: Printer | null
  models: PrinterModel[]
  connectionTypes: PrinterConnectionType[]
  onClose: () => void
  onSubmit: (payload: PrinterPayload) => Promise<void>
}

export function PrinterFormModal({ open, printer, models, connectionTypes, onClose, onSubmit }: PrinterFormModalProps) {
  const { settings } = useSettings()
  const [values, setValues] = useState<FormValues>(EMPTY)
  const [errors, setErrors] = useState<FieldErrors<PrinterField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)
  const [probing, setProbing] = useState(false)
  const [probe, setProbe] = useState<PrinterProbeResult | null>(null)

  useEffect(() => {
    if (!open) return
    setValues(printer ? toForm(printer) : EMPTY)
    setErrors({})
    setFormError(null)
    setProbe(null)
  }, [open, printer])

  const set = <K extends keyof FormValues>(key: K, value: FormValues[K]) => {
    setValues((current) => ({ ...current, [key]: value }))
  }

  const connectionType = connectionTypes.find((t) => t.value === values.connection_type)
  // O código salvo continua valendo enquanto a conexão for do mesmo tipo.
  const hasStoredCode = !!printer?.connection.has_access_code && printer.connection.type === values.connection_type
  const connected = values.connection_type !== 'manual'

  const chooseModel = (key: string) => {
    const model = models.find((m) => m.key === key)
    setValues((current) => (model ? fromModel(current, model) : { ...current, model: CUSTOM }))
  }

  const chooseConnection = (value: PrinterConnectionTypeValue) => {
    setProbe(null)
    setValues((current) => ({ ...current, connection_type: value }))
  }

  const runProbe = async () => {
    const connectionErrorsFound = connectionErrors(values, connectionType, hasStoredCode)
    setErrors(connectionErrorsFound)
    setFormError(null)
    setProbe(null)
    if (Object.keys(connectionErrorsFound).length > 0) return

    setProbing(true)
    try {
      const result = await printersService.probe({
        printer_id: printer?.id ?? null,
        connection_type: values.connection_type,
        host: values.host.trim() || null,
        port: values.port.trim() === '' ? null : Number(values.port),
        serial_number: values.serial_number.trim() || null,
        access_code: values.access_code.trim() || null,
      })
      setProbe(result)
      setValues((current) => fromProbe(current, result.suggestion))
    } catch (error) {
      const fieldErrors = getFieldErrors<PrinterField>(error)
      setErrors(fieldErrors)
      setFormError(fieldErrors.connection ?? (Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error)))
    } finally {
      setProbing(false)
    }
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)
    const { errors: validationErrors, payload } = validate(values, connectionType, hasStoredCode)
    setErrors(validationErrors)
    if (!payload) return

    setSaving(true)
    try {
      await onSubmit(payload)
    } catch (error) {
      const fieldErrors = getFieldErrors<PrinterField>(error)
      setErrors(fieldErrors)
      setFormError(Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const selected = models.find((m) => m.key === values.model)
  const modelOptions = [
    ...models.map((m) => ({ value: m.key, label: m.brand + ' ' + m.name + (m.color_system ? ' · ' + m.color_system : '') })),
    { value: CUSTOM, label: 'Outra / personalizada' },
  ]
  const codeLabel = values.connection_type === 'flashforge_http' ? 'Check code' : values.connection_type === 'moonraker' ? 'API key' : 'Access code'

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving || probing}
      size="md"
      title={printer ? 'Editar impressora' : 'Nova impressora'}
      description="Conecte pela rede para buscar os dados da impressora, ou escolha o modelo e preencha à mão."
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving || probing}>
            Cancelar
          </Button>
          <Button type="submit" form="printer-form" loading={saving} disabled={probing}>
            {printer ? 'Salvar' : 'Cadastrar impressora'}
          </Button>
        </>
      }
    >
      <form id="printer-form" onSubmit={handleSubmit} noValidate className="space-y-4" autoComplete="off">
        {formError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {formError}
          </div>
        )}

        <fieldset className="space-y-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
          <legend className="px-1 text-sm font-medium text-zinc-700 dark:text-zinc-300">Conexão</legend>

          <Field label="Tipo de conexão" htmlFor="printer-connection" error={errors.connection_type}>
            <Select
              id="printer-connection"
              options={connectionTypes.map((t) => ({ value: t.value, label: t.label }))}
              value={values.connection_type}
              onChange={(e) => chooseConnection(e.target.value as PrinterConnectionTypeValue)}
            />
          </Field>

          {connected && connectionType && (
            <>
              {connectionType.help && <p className="text-xs text-zinc-500 dark:text-zinc-400">{connectionType.help}</p>}

              {connectionType.requires_host && (
                <div className="grid grid-cols-3 gap-3">
                  <Field label="IP da impressora" htmlFor="printer-host" error={errors.host} required className="col-span-2">
                    <Input id="printer-host" value={values.host} onChange={(e) => set('host', e.target.value)} invalid={!!errors.host} placeholder="192.168.0.50" maxLength={255} />
                  </Field>
                  <Field label="Porta" htmlFor="printer-port" error={errors.port} hint={connectionType.default_port ? 'Padrão ' + connectionType.default_port : undefined}>
                    <Input id="printer-port" inputMode="numeric" value={values.port} onChange={(e) => set('port', e.target.value)} invalid={!!errors.port} placeholder={connectionType.default_port ? String(connectionType.default_port) : ''} />
                  </Field>
                </div>
              )}

              {(connectionType.requires_host || connectionType.requires_serial) && (
                <div className="grid grid-cols-2 gap-3">
                  <Field label="Número de série" htmlFor="printer-serial" error={errors.serial_number} required={connectionType.requires_serial}>
                    <Input id="printer-serial" value={values.serial_number} onChange={(e) => set('serial_number', e.target.value)} invalid={!!errors.serial_number} maxLength={60} />
                  </Field>
                  <Field
                    label={codeLabel}
                    htmlFor="printer-code"
                    error={errors.access_code}
                    required={connectionType.requires_access_code && !hasStoredCode}
                    hint={hasStoredCode ? 'Salvo. Vazio = manter.' : connectionType.requires_access_code ? undefined : 'Opcional'}
                  >
                    <Input
                      id="printer-code"
                      type="password"
                      autoComplete="new-password"
                      value={values.access_code}
                      onChange={(e) => set('access_code', e.target.value)}
                      invalid={!!errors.access_code}
                      placeholder={hasStoredCode ? '••••••••' : ''}
                      maxLength={255}
                    />
                  </Field>
                </div>
              )}

              <Button type="button" variant="secondary" size="sm" icon={<Search className="h-3.5 w-3.5" />} loading={probing} onClick={() => void runProbe()}>
                Buscar dados da impressora
              </Button>

              {probe && (
                <div className="rounded-lg bg-emerald-50 p-3 dark:bg-emerald-500/10">
                  <div className="mb-2 flex items-center justify-between gap-2">
                    <p className="flex items-center gap-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-300">
                      <CheckCircle2 className="h-4 w-4" />
                      Conectado{probe.status.device.model_name || probe.status.device.name ? ': ' + (probe.status.device.model_name ?? probe.status.device.name) : ''}
                    </p>
                    <PrinterStateBadge state={probe.status.state} />
                  </div>
                  <PrinterStatusDetails status={probe.status} />
                  <p className="mt-2 text-xs text-zinc-500 dark:text-zinc-400">Os dados encontrados foram preenchidos abaixo. Confira antes de salvar.</p>
                </div>
              )}
            </>
          )}
        </fieldset>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Modelo" htmlFor="printer-model" error={errors.model}>
            <Select id="printer-model" options={modelOptions} value={values.model} onChange={(e) => chooseModel(e.target.value)} />
          </Field>
          <Field label="Nome" htmlFor="printer-name" error={errors.name} required>
            <Input id="printer-name" value={values.name} onChange={(e) => set('name', e.target.value)} invalid={!!errors.name} maxLength={100} placeholder="Bambu Lab A1" />
          </Field>
        </div>

        <fieldset className="space-y-2">
          <legend className="text-sm font-medium text-zinc-700 dark:text-zinc-300">Bandeja (área de impressão)</legend>
          <div className="grid grid-cols-4 gap-3">
            <Field label="Largura (X)" htmlFor="printer-width" error={errors.bed_width_mm} required>
              <Input id="printer-width" inputMode="decimal" value={values.bed_width_mm} onChange={(e) => set('bed_width_mm', e.target.value)} invalid={!!errors.bed_width_mm} trailing="mm" />
            </Field>
            <Field label="Profund. (Y)" htmlFor="printer-depth" error={errors.bed_depth_mm} required>
              <Input id="printer-depth" inputMode="decimal" value={values.bed_depth_mm} onChange={(e) => set('bed_depth_mm', e.target.value)} invalid={!!errors.bed_depth_mm} trailing="mm" />
            </Field>
            <Field label="Altura (Z)" htmlFor="printer-height" error={errors.max_height_mm} required>
              <Input id="printer-height" inputMode="decimal" value={values.max_height_mm} onChange={(e) => set('max_height_mm', e.target.value)} invalid={!!errors.max_height_mm} trailing="mm" />
            </Field>
            <Field label="Margem" htmlFor="printer-margin" error={errors.edge_margin_mm} hint="Borda">
              <Input id="printer-margin" inputMode="decimal" value={values.edge_margin_mm} onChange={(e) => set('edge_margin_mm', e.target.value)} invalid={!!errors.edge_margin_mm} trailing="mm" placeholder="5" />
            </Field>
          </div>
        </fieldset>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Consumo médio" htmlFor="printer-watts" error={errors.power_watts} hint={settings ? 'Vazio: ' + formatDecimal(settings.printer_power_watts) + ' W' : 'Opcional'}>
            <Input id="printer-watts" inputMode="decimal" value={values.power_watts} onChange={(e) => set('power_watts', e.target.value)} invalid={!!errors.power_watts} trailing="W" />
          </Field>
          <Field label="Valor da hora" htmlFor="printer-hourly" error={errors.hourly_rate} hint={settings ? 'Vazio: R$ ' + formatDecimal(settings.hourly_rate) : 'Opcional'}>
            <Input id="printer-hourly" inputMode="decimal" value={values.hourly_rate} onChange={(e) => set('hourly_rate', e.target.value)} invalid={!!errors.hourly_rate} leading="R$" />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Cores (AMS / IFS / cabeças)" htmlFor="printer-slots" error={errors.color_slots}>
            <Input id="printer-slots" inputMode="numeric" value={values.color_slots} onChange={(e) => set('color_slots', e.target.value)} invalid={!!errors.color_slots} placeholder="1" />
          </Field>
          <Field label="Purga por troca de cor" htmlFor="printer-purge" error={errors.purge_grams_per_change} hint="Filamento descartado">
            <Input id="printer-purge" inputMode="decimal" value={values.purge_grams_per_change} onChange={(e) => set('purge_grams_per_change', e.target.value)} invalid={!!errors.purge_grams_per_change} trailing="g" placeholder="0" />
          </Field>
        </div>

        {selected && (
          <p className="rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-500 dark:bg-zinc-800/60 dark:text-zinc-400">
            Consumo e purga do modelo são estimativas para PLA. Para valores exatos, meça com um medidor de tomada e confira a purga
            (flush) no fatiador.
          </p>
        )}

        <Field label="Observações" htmlFor="printer-notes" error={errors.notes}>
          <Textarea id="printer-notes" rows={2} value={values.notes} onChange={(e) => set('notes', e.target.value)} maxLength={2000} placeholder="Bico 0,4, placa PEI texturizada..." />
        </Field>

        <label className="flex cursor-pointer items-center justify-between gap-4 rounded-lg border border-zinc-200 px-3 py-2.5 dark:border-zinc-800">
          <span>
            <span className="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Ativa</span>
            <span className="block text-xs text-zinc-500 dark:text-zinc-400">Inativas não aparecem para novas impressões nem são consultadas.</span>
          </span>
          <input
            type="checkbox"
            checked={values.active}
            onChange={(event) => set('active', event.target.checked)}
            className="h-4 w-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500"
          />
        </label>
      </form>
    </Modal>
  )
}
