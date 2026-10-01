import { useEffect, useState, type FormEvent } from 'react'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { parseNumberInput } from '@/lib/format'
import type { FieldErrors } from '@/types/api'
import type { Material, MaterialPayload } from '@/types/material'

type MaterialField = keyof MaterialPayload

interface FormValues {
  name: string
  price_per_kg: string
  density: string
  color: string
  active: boolean
}

const EMPTY: FormValues = { name: '', price_per_kg: '', density: '', color: '#6366F1', active: true }

function toForm(material: Material): FormValues {
  return {
    name: material.name,
    price_per_kg: material.price_per_kg !== null ? String(material.price_per_kg).replace('.', ',') : '',
    density: material.density !== null ? String(material.density).replace('.', ',') : '',
    color: material.color ?? '#6366F1',
    active: material.active,
  }
}

function validate(values: FormValues): { errors: FieldErrors<MaterialField>; payload: MaterialPayload | null } {
  const errors: FieldErrors<MaterialField> = {}
  const name = values.name.trim()
  if (name.length < 2 || name.length > 60) errors.name = 'Informe um nome entre 2 e 60 caracteres.'

  const price = parseNumberInput(values.price_per_kg)
  if (values.price_per_kg.trim() !== '' && (price === null || price < 0 || price > 999999.99)) {
    errors.price_per_kg = 'Informe um preço válido.'
  }

  const density = parseNumberInput(values.density)
  if (values.density.trim() !== '' && (density === null || density < 0.1 || density > 30)) {
    errors.density = 'Use um valor entre 0,1 e 30 g/cm³.'
  }

  if (!/^#[0-9A-Fa-f]{6}$/.test(values.color)) errors.color = 'Cor inválida.'

  if (Object.keys(errors).length > 0) return { errors, payload: null }

  return {
    errors,
    payload: { name, price_per_kg: price, density, color: values.color.toUpperCase(), active: values.active },
  }
}

export interface MaterialFormModalProps {
  open: boolean
  material: Material | null
  onClose: () => void
  onSubmit: (payload: MaterialPayload) => Promise<void>
}

export function MaterialFormModal({ open, material, onClose, onSubmit }: MaterialFormModalProps) {
  const [values, setValues] = useState<FormValues>(EMPTY)
  const [errors, setErrors] = useState<FieldErrors<MaterialField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    if (!open) return
    setValues(material ? toForm(material) : EMPTY)
    setErrors({})
    setFormError(null)
  }, [open, material])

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
      const fieldErrors = getFieldErrors<MaterialField>(error)
      setErrors(fieldErrors)
      setFormError(Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving}
      size="sm"
      title={material ? 'Editar material' : 'Novo material'}
      description="Materiais com preço próprio substituem o preço padrão do filamento."
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="material-form" loading={saving}>
            {material ? 'Salvar' : 'Criar material'}
          </Button>
        </>
      }
    >
      <form id="material-form" onSubmit={handleSubmit} noValidate className="space-y-4">
        {formError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {formError}
          </div>
        )}

        <Field label="Nome" htmlFor="material-name" error={errors.name} required>
          <Input
            id="material-name"
            value={values.name}
            onChange={(event) => set('name', event.target.value)}
            invalid={!!errors.name}
            maxLength={60}
            placeholder="Ex.: PLA Silk"
          />
        </Field>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Preço por kg" htmlFor="material-price" error={errors.price_per_kg} hint="Opcional">
            <Input
              id="material-price"
              inputMode="decimal"
              value={values.price_per_kg}
              onChange={(event) => set('price_per_kg', event.target.value)}
              invalid={!!errors.price_per_kg}
              leading="R$"
              placeholder="0,00"
            />
          </Field>
          <Field label="Densidade" htmlFor="material-density" error={errors.density} hint="Opcional">
            <Input
              id="material-density"
              inputMode="decimal"
              value={values.density}
              onChange={(event) => set('density', event.target.value)}
              invalid={!!errors.density}
              trailing="g/cm³"
              placeholder="1,24"
            />
          </Field>
        </div>

        <Field label="Cor de identificação" htmlFor="material-color" error={errors.color}>
          <div className="flex items-center gap-3">
            <input
              id="material-color"
              type="color"
              value={values.color}
              onChange={(event) => set('color', event.target.value)}
              className="h-9 w-12 cursor-pointer rounded-lg border border-zinc-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900"
            />
            <span className="tabular text-sm uppercase text-zinc-500">{values.color}</span>
          </div>
        </Field>

        <label className="flex cursor-pointer items-center justify-between gap-4 rounded-lg border border-zinc-200 px-3 py-2.5 dark:border-zinc-800">
          <span>
            <span className="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Ativo</span>
            <span className="block text-xs text-zinc-500 dark:text-zinc-400">Inativos não aparecem para novos projetos.</span>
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
