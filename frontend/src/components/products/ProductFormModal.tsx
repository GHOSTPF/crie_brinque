import { useEffect, useId, useMemo, useRef, useState, type FormEvent, type ReactNode } from 'react'
import { ImagePlus, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { useCostPreview } from '@/hooks/useCostPreview'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatCurrency } from '@/lib/format'
import {
  emptyProductForm,
  productToForm,
  toProductPreviewPayload,
  validateProductForm,
  type ProductFormField,
  type ProductFormValues,
} from '@/lib/productForm'
import type { FieldErrors } from '@/types/api'
import type { Material } from '@/types/material'
import type { ProductPayload } from '@/types/product'
import type { Product } from '@/types/product'
import { ProductPhoto } from './ProductPhoto'

const MAX_PHOTO_BYTES = 5 * 1024 * 1024
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp']

/** Alteração de foto escolhida no formulário, aplicada após salvar o produto. */
export type PhotoChange = { type: 'keep' } | { type: 'replace'; file: File } | { type: 'remove' }

export interface ProductFormModalProps {
  open: boolean
  product: Product | null
  materials: Material[]
  categories: string[]
  onClose: () => void
  onSubmit: (payload: ProductPayload, photo: PhotoChange) => Promise<void>
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <fieldset className="space-y-4">
      <legend className="mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-400">{title}</legend>
      {children}
    </fieldset>
  )
}

export function ProductFormModal({ open, product, materials, categories, onClose, onSubmit }: ProductFormModalProps) {
  const [values, setValues] = useState<ProductFormValues>(emptyProductForm)
  const [errors, setErrors] = useState<FieldErrors<ProductFormField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)
  const [photo, setPhoto] = useState<PhotoChange>({ type: 'keep' })
  const [photoError, setPhotoError] = useState<string | null>(null)
  const fileInput = useRef<HTMLInputElement>(null)
  const categoryListId = useId()

  useEffect(() => {
    if (!open) return
    setValues(product ? productToForm(product) : emptyProductForm)
    setErrors({})
    setFormError(null)
    setPhoto({ type: 'keep' })
    setPhotoError(null)
  }, [open, product])

  // URL temporária para pré-visualizar a foto escolhida antes do envio.
  const localPreview = useMemo(() => (photo.type === 'replace' ? URL.createObjectURL(photo.file) : null), [photo])
  useEffect(() => () => {
    if (localPreview) URL.revokeObjectURL(localPreview)
  }, [localPreview])

  const photoSrc = photo.type === 'replace' ? localPreview : photo.type === 'remove' ? null : (product?.photo_url ?? null)

  const { preview, loading: previewLoading } = useCostPreview(open ? toProductPreviewPayload(values) : null)

  const materialOptions = [
    { value: '', label: 'Padrão das configurações' },
    ...materials
      .filter((material) => material.active || String(material.id) === values.material_id)
      .map((material) => ({ value: String(material.id), label: material.name })),
  ]

  const set = <K extends keyof ProductFormValues>(key: K, value: ProductFormValues[K]) => {
    setValues((current) => ({ ...current, [key]: value }))
  }

  const handleFile = (file: File | undefined) => {
    setPhotoError(null)
    if (!file) return
    if (!PHOTO_TYPES.includes(file.type)) {
      setPhotoError('Use uma imagem JPG, PNG ou WEBP.')
      return
    }
    if (file.size > MAX_PHOTO_BYTES) {
      setPhotoError('A imagem pode ter no máximo 5 MB.')
      return
    }
    setPhoto({ type: 'replace', file })
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)
    const { errors: validationErrors, payload } = validateProductForm(values)
    setErrors(validationErrors)
    if (!payload) return

    setSaving(true)
    try {
      await onSubmit(payload, photo)
    } catch (error) {
      const fieldErrors = getFieldErrors<ProductFormField>(error)
      setErrors(fieldErrors)
      setFormError(Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error))
    } finally {
      setSaving(false)
    }
  }

  const suggested = preview?.costs

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving}
      size="lg"
      title={product ? 'Editar produto' : 'Novo produto'}
      description="Cadastre as especificações do brinquedo para usar nos pedidos e no estoque."
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="product-form" loading={saving}>
            {product ? 'Salvar' : 'Criar produto'}
          </Button>
        </>
      }
    >
      <form id="product-form" onSubmit={handleSubmit} noValidate className="space-y-7">
        {formError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {formError}
          </div>
        )}

        <div className="grid gap-5 sm:grid-cols-[180px_1fr]">
          <div className="space-y-2">
            <ProductPhoto
              src={photoSrc}
              alt={values.name || 'Foto do produto'}
              color={values.color}
              className="aspect-square w-full rounded-xl ring-1 ring-black/5 dark:ring-white/10"
            />
            <input
              ref={fileInput}
              type="file"
              accept={PHOTO_TYPES.join(',')}
              className="hidden"
              onChange={(event) => {
                handleFile(event.target.files?.[0])
                event.target.value = ''
              }}
            />
            <div className="flex gap-1.5">
              <Button
                size="sm"
                variant="secondary"
                className="flex-1"
                icon={<ImagePlus className="h-3.5 w-3.5" />}
                onClick={() => fileInput.current?.click()}
              >
                {photoSrc ? 'Trocar' : 'Adicionar foto'}
              </Button>
              {photoSrc && (
                <Button
                  size="sm"
                  variant="ghost"
                  aria-label="Remover foto"
                  className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                  icon={<Trash2 className="h-3.5 w-3.5" />}
                  onClick={() => setPhoto(product?.photo_url ? { type: 'remove' } : { type: 'keep' })}
                />
              )}
            </div>
            {photoError ? (
              <p className="text-xs font-medium text-red-600 dark:text-red-400" role="alert">{photoError}</p>
            ) : (
              <p className="text-xs text-zinc-500 dark:text-zinc-400">JPG, PNG ou WEBP até 5 MB.</p>
            )}
          </div>

          <div className="space-y-4">
            <Field label="Nome" htmlFor="product-name" error={errors.name} required>
              <Input
                id="product-name"
                value={values.name}
                onChange={(event) => set('name', event.target.value)}
                invalid={!!errors.name}
                maxLength={150}
                placeholder="Ex.: Dragão articulado"
              />
            </Field>

            <div className="grid grid-cols-2 gap-4">
              <Field label="Código (SKU)" htmlFor="product-sku" error={errors.sku} hint="Opcional">
                <Input
                  id="product-sku"
                  value={values.sku}
                  onChange={(event) => set('sku', event.target.value)}
                  invalid={!!errors.sku}
                  maxLength={40}
                  placeholder="BRQ-0001"
                />
              </Field>
              <Field label="Categoria" htmlFor="product-category" error={errors.category} hint="Opcional">
                <Input
                  id="product-category"
                  list={categoryListId}
                  value={values.category}
                  onChange={(event) => set('category', event.target.value)}
                  invalid={!!errors.category}
                  maxLength={60}
                  placeholder="Articulados"
                />
                <datalist id={categoryListId}>
                  {categories.map((category) => (
                    <option key={category} value={category} />
                  ))}
                </datalist>
              </Field>
            </div>

            <Field label="Descrição" htmlFor="product-description" error={errors.description}>
              <Textarea
                id="product-description"
                value={values.description}
                onChange={(event) => set('description', event.target.value)}
                invalid={!!errors.description}
                maxLength={2000}
                placeholder="Detalhes, acabamento, instruções de montagem..."
              />
            </Field>
          </div>
        </div>

        <Section title="Dimensões e peso">
          <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <Field label="Largura" htmlFor="product-width" error={errors.width_mm}>
              <Input id="product-width" inputMode="decimal" value={values.width_mm} onChange={(e) => set('width_mm', e.target.value)} invalid={!!errors.width_mm} trailing="mm" />
            </Field>
            <Field label="Altura" htmlFor="product-height" error={errors.height_mm}>
              <Input id="product-height" inputMode="decimal" value={values.height_mm} onChange={(e) => set('height_mm', e.target.value)} invalid={!!errors.height_mm} trailing="mm" />
            </Field>
            <Field label="Profundidade" htmlFor="product-depth" error={errors.depth_mm}>
              <Input id="product-depth" inputMode="decimal" value={values.depth_mm} onChange={(e) => set('depth_mm', e.target.value)} invalid={!!errors.depth_mm} trailing="mm" />
            </Field>
            <Field label="Peso" htmlFor="product-weight" error={errors.weight_grams} required>
              <Input id="product-weight" inputMode="decimal" value={values.weight_grams} onChange={(e) => set('weight_grams', e.target.value)} invalid={!!errors.weight_grams} trailing="g" placeholder="0" />
            </Field>
          </div>
        </Section>

        <Section title="Impressão">
          <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <Field label="Material" htmlFor="product-material" error={errors.material_id} className="col-span-2">
              <Select
                id="product-material"
                options={materialOptions}
                value={values.material_id}
                onChange={(event) => set('material_id', event.target.value)}
              />
            </Field>
            <Field label="Cor" htmlFor="product-color" error={errors.color} className="col-span-2">
              <div className="flex items-center gap-3">
                <input
                  id="product-color"
                  type="color"
                  value={values.color}
                  onChange={(event) => set('color', event.target.value)}
                  className="h-9 w-12 cursor-pointer rounded-lg border border-zinc-200 bg-white p-1 dark:border-zinc-800 dark:bg-zinc-900"
                />
                <span className="tabular text-sm uppercase text-zinc-500">{values.color}</span>
              </div>
            </Field>

            <Field label="Tempo de impressão" htmlFor="product-hours" error={errors.print_time_minutes} required className="col-span-2">
              <div className="grid grid-cols-2 gap-2">
                <Input id="product-hours" inputMode="numeric" value={values.print_hours} onChange={(e) => set('print_hours', e.target.value)} invalid={!!errors.print_time_minutes} trailing="h" placeholder="0" />
                <Input id="product-minutes" aria-label="Minutos" inputMode="numeric" value={values.print_minutes} onChange={(e) => set('print_minutes', e.target.value)} invalid={!!errors.print_time_minutes} trailing="min" placeholder="0" />
              </div>
            </Field>
            <Field label="Nº de peças" htmlFor="product-parts" error={errors.parts_count} required>
              <Input id="product-parts" inputMode="numeric" value={values.parts_count} onChange={(e) => set('parts_count', e.target.value)} invalid={!!errors.parts_count} />
            </Field>
            <Field label="Preenchimento" htmlFor="product-infill" error={errors.infill_percent}>
              <Input id="product-infill" inputMode="numeric" value={values.infill_percent} onChange={(e) => set('infill_percent', e.target.value)} invalid={!!errors.infill_percent} trailing="%" placeholder="15" />
            </Field>
            <Field label="Altura de camada" htmlFor="product-layer" error={errors.layer_height_mm}>
              <Input id="product-layer" inputMode="decimal" value={values.layer_height_mm} onChange={(e) => set('layer_height_mm', e.target.value)} invalid={!!errors.layer_height_mm} trailing="mm" placeholder="0,2" />
            </Field>
            <Field label="Faixa etária" htmlFor="product-age" error={errors.age_range}>
              <Input id="product-age" value={values.age_range} onChange={(e) => set('age_range', e.target.value)} invalid={!!errors.age_range} maxLength={30} placeholder="3+" />
            </Field>
          </div>
        </Section>

        <Section title="Preço e estoque">
          <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <Field
              label="Preço varejo"
              htmlFor="product-retail"
              error={errors.retail_price}
              hint={suggested ? 'Sugerido: ' + formatCurrency(suggested.retail) : previewLoading ? 'Calculando...' : 'Vazio = sugerido'}
            >
              <Input id="product-retail" inputMode="decimal" value={values.retail_price} onChange={(e) => set('retail_price', e.target.value)} invalid={!!errors.retail_price} leading="R$" placeholder={suggested ? formatCurrency(suggested.retail).replace('R$', '').trim() : '0,00'} />
            </Field>
            <Field
              label="Preço atacado"
              htmlFor="product-wholesale"
              error={errors.wholesale_price}
              hint={suggested ? 'Sugerido: ' + formatCurrency(suggested.wholesale) : previewLoading ? 'Calculando...' : 'Vazio = sugerido'}
            >
              <Input id="product-wholesale" inputMode="decimal" value={values.wholesale_price} onChange={(e) => set('wholesale_price', e.target.value)} invalid={!!errors.wholesale_price} leading="R$" placeholder={suggested ? formatCurrency(suggested.wholesale).replace('R$', '').trim() : '0,00'} />
            </Field>
            <Field label="Estoque mínimo" htmlFor="product-min-stock" error={errors.min_stock} hint="Alerta de reposição" className="col-span-2 sm:col-span-1">
              <Input id="product-min-stock" inputMode="numeric" value={values.min_stock} onChange={(e) => set('min_stock', e.target.value)} invalid={!!errors.min_stock} trailing="un" placeholder="0" />
            </Field>
          </div>
          {suggested && (
            <p className="text-xs text-zinc-500 dark:text-zinc-400">
              Custo de produção por unidade: <span className="tabular font-medium text-zinc-700 dark:text-zinc-300">{formatCurrency(suggested.final)}</span>
            </p>
          )}

          <label className="flex cursor-pointer items-center justify-between gap-4 rounded-lg border border-zinc-200 px-3 py-2.5 dark:border-zinc-800">
            <span>
              <span className="block text-sm font-medium text-zinc-700 dark:text-zinc-300">Ativo</span>
              <span className="block text-xs text-zinc-500 dark:text-zinc-400">Inativos não aparecem para novos pedidos.</span>
            </span>
            <input
              type="checkbox"
              checked={values.active}
              onChange={(event) => set('active', event.target.checked)}
              className="h-4 w-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500"
            />
          </label>
        </Section>
      </form>
    </Modal>
  )
}
