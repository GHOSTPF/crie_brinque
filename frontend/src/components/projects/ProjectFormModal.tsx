import { useEffect, useMemo, useState, type FormEvent } from 'react'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { useCostPreview } from '@/hooks/useCostPreview'
import { useSettings } from '@/hooks/useSettings'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatCurrency, formatDecimal } from '@/lib/format'
import {
  emptyProjectForm,
  projectToForm,
  toPreviewPayload,
  validateProjectForm,
  type ProjectFormField,
  type ProjectFormValues,
} from '@/lib/projectForm'
import type { FieldErrors } from '@/types/api'
import type { Material } from '@/types/material'
import { PROJECT_STATUS_LABELS, PROJECT_STATUSES, type Project, type ProjectPayload } from '@/types/project'
import { CostPreview } from './CostPreview'

export interface ProjectFormModalProps {
  open: boolean
  /** null = criação; projeto = edição */
  project: Project | null
  materials: Material[]
  onClose: () => void
  onSubmit: (payload: ProjectPayload) => Promise<void>
}

export function ProjectFormModal({ open, project, materials, onClose, onSubmit }: ProjectFormModalProps) {
  const { settings } = useSettings()
  const [values, setValues] = useState<ProjectFormValues>(emptyProjectForm)
  const [errors, setErrors] = useState<FieldErrors<ProjectFormField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)

  const isEditing = project !== null

  // Reinicia o formulário sempre que o modal abre.
  useEffect(() => {
    if (!open) return
    setValues(project ? projectToForm(project) : emptyProjectForm)
    setErrors({})
    setFormError(null)
    setSaving(false)
  }, [open, project])

  // Ativos + o material atual do projeto (mesmo se desativado depois).
  const materialOptions = useMemo(
    () =>
      materials
        .filter((material) => material.active || String(material.id) === values.material_id)
        .map((material) => ({
          value: String(material.id),
          label:
            material.name +
            (material.price_per_kg !== null ? ' — ' + formatCurrency(material.price_per_kg) + '/kg' : '') +
            (material.active ? '' : ' (inativo)'),
        })),
    [materials, values.material_id],
  )

  const previewPayload = useMemo(() => (open ? toPreviewPayload(values) : null), [open, values])
  const { preview, loading: previewLoading, error: previewError } = useCostPreview(previewPayload)

  const set = <K extends keyof ProjectFormValues>(field: K, value: ProjectFormValues[K]) => {
    setValues((current) => ({ ...current, [field]: value }))
    setErrors((current) => {
      const key: ProjectFormField = field === 'print_hours' || field === 'print_minutes' ? 'print_time_minutes' : field
      if (!current[key]) return current
      const next = { ...current }
      delete next[key]
      return next
    })
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)

    const { errors: validationErrors, payload } = validateProjectForm(values)
    if (!payload) {
      setErrors(validationErrors)
      return
    }

    setSaving(true)
    try {
      await onSubmit(payload)
    } catch (error) {
      const fieldErrors = getFieldErrors<ProjectFormField>(error)
      setErrors(fieldErrors)
      setFormError(Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const globalWholesale = settings ? formatDecimal(settings.wholesale_profit_margin) : '—'
  const globalRetail = settings ? formatDecimal(settings.retail_profit_margin) : '—'

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving}
      size="lg"
      title={isEditing ? 'Editar projeto' : 'Novo projeto'}
      description={isEditing ? 'Atualize os dados; os custos são recalculados automaticamente.' : 'Cadastre a peça e acompanhe custos e preços em tempo real.'}
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="project-form" loading={saving}>
            {isEditing ? 'Salvar alterações' : 'Criar projeto'}
          </Button>
        </>
      }
    >
      <form id="project-form" onSubmit={handleSubmit} noValidate className="space-y-5">
        {formError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {formError}
          </div>
        )}

        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Nome" htmlFor="project-name" error={errors.name} required className="sm:col-span-2">
            <Input
              id="project-name"
              value={values.name}
              onChange={(event) => set('name', event.target.value)}
              invalid={!!errors.name}
              maxLength={150}
              placeholder="Ex.: Suporte para celular"
              autoComplete="off"
            />
          </Field>

          <Field label="Descrição" htmlFor="project-description" error={errors.description} className="sm:col-span-2">
            <Textarea
              id="project-description"
              value={values.description}
              onChange={(event) => set('description', event.target.value)}
              invalid={!!errors.description}
              maxLength={2000}
              rows={2}
              placeholder="Detalhes, acabamento, cliente..."
            />
          </Field>

          <Field label="Material" htmlFor="project-material" error={errors.material_id} required>
            <Select
              id="project-material"
              value={values.material_id}
              onChange={(event) => set('material_id', event.target.value)}
              invalid={!!errors.material_id}
              options={materialOptions}
              placeholder="Selecione..."
              required
            />
          </Field>

          <Field label="Status" htmlFor="project-status" error={errors.status} required>
            <Select
              id="project-status"
              value={values.status}
              onChange={(event) => set('status', event.target.value as ProjectFormValues['status'])}
              invalid={!!errors.status}
              options={PROJECT_STATUSES.map((status) => ({ value: status, label: PROJECT_STATUS_LABELS[status] }))}
            />
          </Field>

          <Field label="Peso em gramas" htmlFor="project-weight" error={errors.weight_grams} required>
            <Input
              id="project-weight"
              inputMode="decimal"
              value={values.weight_grams}
              onChange={(event) => set('weight_grams', event.target.value)}
              invalid={!!errors.weight_grams}
              placeholder="150"
              trailing="g"
            />
          </Field>

          <Field label="Quantidade" htmlFor="project-quantity" error={errors.quantity} required>
            <Input
              id="project-quantity"
              type="number"
              inputMode="numeric"
              min={1}
              step={1}
              value={values.quantity}
              onChange={(event) => set('quantity', event.target.value)}
              invalid={!!errors.quantity}
              trailing="un."
            />
          </Field>

          <Field
            label="Tempo de impressão (por unidade)"
            htmlFor="project-hours"
            error={errors.print_time_minutes}
            required
            className="sm:col-span-2"
          >
            <div className="grid grid-cols-2 gap-3">
              <Input
                id="project-hours"
                type="number"
                inputMode="numeric"
                min={0}
                step={1}
                value={values.print_hours}
                onChange={(event) => set('print_hours', event.target.value)}
                invalid={!!errors.print_time_minutes}
                placeholder="2"
                trailing="h"
                aria-label="Horas"
              />
              <Input
                id="project-minutes"
                type="number"
                inputMode="numeric"
                min={0}
                step={1}
                value={values.print_minutes}
                onChange={(event) => set('print_minutes', event.target.value)}
                invalid={!!errors.print_time_minutes}
                placeholder="15"
                trailing="min"
                aria-label="Minutos"
              />
            </div>
          </Field>

          <Field
            label="Margem de lucro atacado"
            htmlFor="project-wholesale"
            error={errors.wholesale_profit_margin}
            hint={'Vazio = margem padrão (' + globalWholesale + '%)'}
          >
            <Input
              id="project-wholesale"
              inputMode="decimal"
              value={values.wholesale_profit_margin}
              onChange={(event) => set('wholesale_profit_margin', event.target.value)}
              invalid={!!errors.wholesale_profit_margin}
              placeholder={globalWholesale}
              trailing="%"
            />
          </Field>

          <Field
            label="Margem de lucro varejo"
            htmlFor="project-retail"
            error={errors.retail_profit_margin}
            hint={'Vazio = margem padrão (' + globalRetail + '%)'}
          >
            <Input
              id="project-retail"
              inputMode="decimal"
              value={values.retail_profit_margin}
              onChange={(event) => set('retail_profit_margin', event.target.value)}
              invalid={!!errors.retail_profit_margin}
              placeholder={globalRetail}
              trailing="%"
            />
          </Field>
        </div>

        <CostPreview preview={preview} loading={previewLoading} error={previewError} ready={previewPayload !== null} />
      </form>
    </Modal>
  )
}
