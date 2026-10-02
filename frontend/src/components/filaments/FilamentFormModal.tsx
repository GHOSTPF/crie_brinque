import { useEffect, useState, type FormEvent } from 'react'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { numberToInput, parseNumberInput } from '@/lib/format'
import type { FieldErrors } from '@/types/api'
import type { Filament, FilamentPayload } from '@/types/filament'
import type { Material } from '@/types/material'

type FilamentField = keyof FilamentPayload

interface FormValues {
  name: string
  brand: string
  material_id: string
  color_name: string
  color_hex: string
  diameter_mm: string
  spool_weight_grams: string
  quantity: string
  open_spool_grams: string
  min_quantity: string
  price_per_spool: string
  location: string
  notes: string
}

const EMPTY: FormValues = {
  name: '',
  brand: '',
  material_id: '',
  color_name: '',
  color_hex: '#3B82F6',
  diameter_mm: '1.75',
  spool_weight_grams: '1000',
  quantity: '1',
  open_spool_grams: '',
  min_quantity: '',
  price_per_spool: '',
  location: '',
  notes: '',
}

const DIAMETERS = [
  { value: '1.75', label: '1,75 mm' },
  { value: '2.85', label: '2,85 mm' },
]

function toForm(filament: Filament): FormValues {
  return {
    name: filament.name,
    brand: filament.brand ?? '',
    material_id: filament.material_id ? String(filament.material_id) : '',
    color_name: filament.color_name,
    color_hex: filament.color_hex ?? '#3B82F6',
    diameter_mm: String(filament.diameter_mm),
    spool_weight_grams: numberToInput(filament.spool_weight_grams),
    quantity: String(filament.quantity),
    open_spool_grams: filament.open_spool_grams > 0 ? numberToInput(filament.open_spool_grams) : '',
    min_quantity: filament.min_quantity > 0 ? String(filament.min_quantity) : '',
    price_per_spool: numberToInput(filament.price_per_spool),
    location: filament.location ?? '',
    notes: filament.notes ?? '',
  }
}

function validate(values: FormValues): { errors: FieldErrors<FilamentField>; payload: FilamentPayload | null } {
  const errors: FieldErrors<FilamentField> = {}

  const name = values.name.trim()
  if (name.length < 2 || name.length > 100) errors.name = 'Informe um nome entre 2 e 100 caracteres.'
  const colorName = values.color_name.trim()
  if (colorName.length < 1 || colorName.length > 40) errors.color_name = 'Informe o nome da cor.'
  if (!/^#[0-9A-Fa-f]{6}$/.test(values.color_hex)) errors.color_hex = 'Cor inválida.'

  const diameter = parseNumberInput(values.diameter_mm)
  if (diameter === null || diameter < 0.5 || diameter > 5) errors.diameter_mm = 'Diâmetro inválido.'

  const spool = parseNumberInput(values.spool_weight_grams)
  if (spool === null || spool <= 0 || spool > 100000) errors.spool_weight_grams = 'Informe o peso do rolo em gramas.'

  const quantity = parseNumberInput(values.quantity)
  if (quantity === null || !Number.isInteger(quantity) || quantity < 0) errors.quantity = 'Informe um número inteiro de rolos.'

  const open = parseNumberInput(values.open_spool_grams)
  if (values.open_spool_grams.trim() !== '' && (open === null || open < 0 || open > 100000)) errors.open_spool_grams = 'Valor inválido.'

  const min = parseNumberInput(values.min_quantity)
  if (values.min_quantity.trim() !== '' && (min === null || !Number.isInteger(min) || min < 0)) errors.min_quantity = 'Número inteiro.'

  const price = parseNumberInput(values.price_per_spool)
  if (values.price_per_spool.trim() !== '' && (price === null || price < 0 || price > 999999.99)) errors.price_per_spool = 'Preço inválido.'

  if (values.notes.length > 2000) errors.notes = 'Máximo de 2000 caracteres.'

  if (Object.keys(errors).length > 0) return { errors, payload: null }

  return {
    errors,
    payload: {
      name,
      brand: values.brand.trim() || null,
      material_id: values.material_id ? Number(values.material_id) : null,
      color_name: colorName,
      color_hex: values.color_hex.toUpperCase(),
      diameter_mm: diameter as number,
      spool_weight_grams: spool as number,
      quantity: quantity as number,
      open_spool_grams: open,
      min_quantity: min,
      price_per_spool: price,
      location: values.location.trim() || null,
      notes: values.notes.trim() || null,
    },
  }
}

export interface FilamentFormModalProps {
  open: boolean
  filament: Filament | null
  materials: Material[]
  onClose: () => void
  onSubmit: (payload: FilamentPayload) => Promise<void>
}

export function FilamentFormModal({ open, filament, materials, onClose, onSubmit }: FilamentFormModalProps) {
  const [values, setValues] = useState<FormValues>(EMPTY)
  const [errors, setErrors] = useState<FieldErrors<FilamentField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    if (!open) return
    setValues(filament ? toForm(filament) : EMPTY)
    setErrors({})
    setFormError(null)
  }, [open, filament])

  const set = <K extends keyof FormValues>(key: K, value: FormValues[K]) => {
    setValues((current) => ({ ...current, [key]: value }))
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)
    const { errors: validationErrors, payload } = validate(values)
    setErrors(validationErrors)
    if (!payload) return

    setSaving(true)
    try {
      await onSubmit(payload)
    } catch (error) {
      const fieldErrors = getFieldErrors<FilamentField>(error)
      setErrors(fieldErrors)
      setFormError(Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const diameterOptions = DIAMETERS.some((d) => d.value === values.diameter_mm)
    ? DIAMETERS
    : [...DIAMETERS, { value: values.diameter_mm, label: values.diameter_mm.replace('.', ',') + ' mm' }]

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving}
      size="md"
      title={filament ? 'Editar filamento' : 'Novo filamento'}
      description="Cada cadastro representa os rolos de uma mesma marca, cor e diâmetro."
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="filament-form" loading={saving}>
            {filament ? 'Salvar' : 'Adicionar ao estoque'}
          </Button>
        </>
      }
    >
      <form id="filament-form" onSubmit={handleSubmit} noValidate className="space-y-4">
        {formError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {formError}
          </div>
        )}

        <div className="grid grid-cols-2 gap-4">
          <Field label="Nome" htmlFor="filament-name" error={errors.name} required>
            <Input id="filament-name" value={values.name} onChange={(e) => set('name', e.target.value)} invalid={!!errors.name} maxLength={100} placeholder="PLA Basic" />
          </Field>
          <Field label="Marca" htmlFor="filament-brand" error={errors.brand}>
            <Input id="filament-brand" value={values.brand} onChange={(e) => set('brand', e.target.value)} maxLength={60} placeholder="Voolt" />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Cor" htmlFor="filament-color-name" error={errors.color_name ?? errors.color_hex} required>
            <div className="flex items-center gap-2">
              <input
                type="color"
                aria-label="Selecionar cor"
                value={values.color_hex}
                onChange={(e) => set('color_hex', e.target.value)}
                className="h-9 w-12 shrink-0 cursor-pointer rounded-lg border border-zinc-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900"
              />
              <Input id="filament-color-name" value={values.color_name} onChange={(e) => set('color_name', e.target.value)} invalid={!!errors.color_name} maxLength={40} placeholder="Verde" />
            </div>
          </Field>
          <Field label="Tipo" htmlFor="filament-material" error={errors.material_id}>
            <Select
              id="filament-material"
              options={[{ value: '', label: 'Não informado' }, ...materials.map((m) => ({ value: String(m.id), label: m.name }))]}
              value={values.material_id}
              onChange={(e) => set('material_id', e.target.value)}
            />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Tamanho (diâmetro)" htmlFor="filament-diameter" error={errors.diameter_mm} required>
            <Select id="filament-diameter" options={diameterOptions} value={values.diameter_mm} onChange={(e) => set('diameter_mm', e.target.value)} />
          </Field>
          <Field label="Peso por rolo" htmlFor="filament-spool" error={errors.spool_weight_grams} required>
            <Input id="filament-spool" inputMode="decimal" value={values.spool_weight_grams} onChange={(e) => set('spool_weight_grams', e.target.value)} invalid={!!errors.spool_weight_grams} trailing="g" />
          </Field>
        </div>

        <div className="grid grid-cols-3 gap-4">
          <Field label="Rolos fechados" htmlFor="filament-quantity" error={errors.quantity} required>
            <Input id="filament-quantity" inputMode="numeric" value={values.quantity} onChange={(e) => set('quantity', e.target.value)} invalid={!!errors.quantity} />
          </Field>
          <Field label="Rolo aberto" htmlFor="filament-open" error={errors.open_spool_grams} hint="Restante">
            <Input id="filament-open" inputMode="decimal" value={values.open_spool_grams} onChange={(e) => set('open_spool_grams', e.target.value)} invalid={!!errors.open_spool_grams} trailing="g" placeholder="0" />
          </Field>
          <Field label="Mínimo" htmlFor="filament-min" error={errors.min_quantity} hint="Em rolos">
            <Input id="filament-min" inputMode="numeric" value={values.min_quantity} onChange={(e) => set('min_quantity', e.target.value)} invalid={!!errors.min_quantity} placeholder="0" />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Preço por rolo" htmlFor="filament-price" error={errors.price_per_spool} hint="Opcional">
            <Input id="filament-price" inputMode="decimal" value={values.price_per_spool} onChange={(e) => set('price_per_spool', e.target.value)} invalid={!!errors.price_per_spool} leading="R$" placeholder="0,00" />
          </Field>
          <Field label="Local" htmlFor="filament-location" error={errors.location} hint="Opcional">
            <Input id="filament-location" value={values.location} onChange={(e) => set('location', e.target.value)} maxLength={60} placeholder="Prateleira A" />
          </Field>
        </div>

        <Field label="Observações" htmlFor="filament-notes" error={errors.notes}>
          <Textarea id="filament-notes" rows={2} value={values.notes} onChange={(e) => set('notes', e.target.value)} maxLength={2000} />
        </Field>
      </form>
    </Modal>
  )
}
