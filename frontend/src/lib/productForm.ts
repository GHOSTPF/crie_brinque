import { numberToInput, parseNumberInput } from '@/lib/format'
import type { FieldErrors } from '@/types/api'
import type { Product, ProductPayload } from '@/types/product'
import type { CostPreviewPayload } from '@/types/project'

/** Estado do formulário: tudo em string, como digitado pelo usuário. */
export interface ProductFormValues {
  name: string
  sku: string
  category: string
  description: string
  material_id: string
  color: string
  width_mm: string
  height_mm: string
  depth_mm: string
  weight_grams: string
  print_hours: string
  print_minutes: string
  parts_count: string
  infill_percent: string
  layer_height_mm: string
  age_range: string
  wholesale_price: string
  retail_price: string
  min_stock: string
  active: boolean
}

export type ProductFormField = keyof ProductFormValues | 'print_time_minutes'

export const emptyProductForm: ProductFormValues = {
  name: '',
  sku: '',
  category: '',
  description: '',
  material_id: '',
  color: '#6366F1',
  width_mm: '',
  height_mm: '',
  depth_mm: '',
  weight_grams: '',
  print_hours: '',
  print_minutes: '',
  parts_count: '1',
  infill_percent: '',
  layer_height_mm: '',
  age_range: '',
  wholesale_price: '',
  retail_price: '',
  min_stock: '',
  active: true,
}

export function productToForm(product: Product): ProductFormValues {
  const hours = Math.floor(product.print_time_minutes / 60)
  const minutes = product.print_time_minutes % 60

  return {
    name: product.name,
    sku: product.sku ?? '',
    category: product.category ?? '',
    description: product.description ?? '',
    material_id: product.material_id ? String(product.material_id) : '',
    color: product.color ?? '#6366F1',
    width_mm: numberToInput(product.width_mm),
    height_mm: numberToInput(product.height_mm),
    depth_mm: numberToInput(product.depth_mm),
    weight_grams: numberToInput(product.weight_grams),
    print_hours: hours > 0 ? String(hours) : '',
    print_minutes: minutes > 0 || hours === 0 ? String(minutes) : '',
    parts_count: String(product.parts_count),
    infill_percent: product.infill_percent !== null ? String(product.infill_percent) : '',
    layer_height_mm: numberToInput(product.layer_height_mm),
    age_range: product.age_range ?? '',
    wholesale_price: numberToInput(product.wholesale_price),
    retail_price: numberToInput(product.retail_price),
    min_stock: product.min_stock > 0 ? String(product.min_stock) : '',
    active: product.active,
  }
}

function totalMinutes(values: ProductFormValues): number | null {
  if (values.print_hours.trim() === '' && values.print_minutes.trim() === '') return null
  const hours = parseNumberInput(values.print_hours) ?? 0
  const minutes = parseNumberInput(values.print_minutes) ?? 0
  if (!Number.isInteger(hours) || !Number.isInteger(minutes) || hours < 0 || minutes < 0) return null
  return hours * 60 + minutes
}

/** Dados para a prévia de custos (margens globais). */
export function toProductPreviewPayload(values: ProductFormValues): CostPreviewPayload | null {
  const weight = parseNumberInput(values.weight_grams)
  const minutes = totalMinutes(values)
  if (weight === null || weight <= 0 || weight > 100000) return null
  if (minutes === null || minutes <= 0 || minutes > 100000) return null

  return {
    weight_grams: weight,
    print_time_minutes: minutes,
    material_id: values.material_id ? Number(values.material_id) : null,
    wholesale_profit_margin: null,
    retail_profit_margin: null,
  }
}

type Parsed = number | null | 'invalid'

/** Campo numérico opcional dentro de [min, max]. */
function optionalNumber(value: string, min: number, max: number, options: { integer?: boolean; exclusiveMin?: boolean } = {}): Parsed {
  if (value.trim() === '') return null
  const parsed = parseNumberInput(value)
  if (parsed === null || parsed > max) return 'invalid'
  if (options.exclusiveMin ? parsed <= min : parsed < min) return 'invalid'
  if (options.integer && !Number.isInteger(parsed)) return 'invalid'
  return parsed
}

/**
 * Validação no cliente (espelha o Form Request do Laravel). O backend valida
 * novamente e é a autoridade final.
 */
export function validateProductForm(values: ProductFormValues): {
  errors: FieldErrors<ProductFormField>
  payload: ProductPayload | null
} {
  const errors: FieldErrors<ProductFormField> = {}

  const name = values.name.trim()
  if (name.length < 2 || name.length > 150) errors.name = 'Informe um nome entre 2 e 150 caracteres.'
  if (values.sku.trim().length > 40) errors.sku = 'Use no máximo 40 caracteres.'
  if (values.category.trim().length > 60) errors.category = 'Use no máximo 60 caracteres.'
  if (values.description.length > 2000) errors.description = 'A descrição pode ter no máximo 2000 caracteres.'
  if (values.age_range.trim().length > 30) errors.age_range = 'Use no máximo 30 caracteres.'
  if (!/^#[0-9A-Fa-f]{6}$/.test(values.color)) errors.color = 'Cor inválida.'

  const dims = {
    width_mm: optionalNumber(values.width_mm, 0, 100000, { exclusiveMin: true }),
    height_mm: optionalNumber(values.height_mm, 0, 100000, { exclusiveMin: true }),
    depth_mm: optionalNumber(values.depth_mm, 0, 100000, { exclusiveMin: true }),
  }
  for (const [field, parsed] of Object.entries(dims)) {
    if (parsed === 'invalid') errors[field as ProductFormField] = 'Medida inválida.'
  }

  const weight = parseNumberInput(values.weight_grams)
  if (weight === null) errors.weight_grams = 'Informe o peso em gramas.'
  else if (weight <= 0 || weight > 100000) errors.weight_grams = 'Use um peso entre 0 e 100.000 g.'
  else if (!/^\d+([.,]\d{1,2})?$/.test(values.weight_grams.trim())) errors.weight_grams = 'Use no máximo 2 casas decimais.'

  const minutes = totalMinutes(values)
  if (minutes === null || minutes <= 0) errors.print_time_minutes = 'Informe o tempo de impressão.'
  else if (minutes > 100000) errors.print_time_minutes = 'Tempo máximo excedido.'

  const parts = optionalNumber(values.parts_count, 1, 1000, { integer: true })
  if (parts === null || parts === 'invalid') errors.parts_count = 'De 1 a 1000 peças.'

  const infill = optionalNumber(values.infill_percent, 0, 100, { integer: true })
  if (infill === 'invalid') errors.infill_percent = 'De 0 a 100%.'

  const layer = optionalNumber(values.layer_height_mm, 0.01, 2)
  if (layer === 'invalid') errors.layer_height_mm = 'De 0,01 a 2 mm.'

  const wholesale = optionalNumber(values.wholesale_price, 0, 9999999.99)
  if (wholesale === 'invalid') errors.wholesale_price = 'Preço inválido.'

  const retail = optionalNumber(values.retail_price, 0, 9999999.99)
  if (retail === 'invalid') errors.retail_price = 'Preço inválido.'

  const minStock = optionalNumber(values.min_stock, 0, 1000000, { integer: true })
  if (minStock === 'invalid') errors.min_stock = 'Informe um número inteiro.'

  if (Object.keys(errors).length > 0) return { errors, payload: null }

  return {
    errors,
    payload: {
      name,
      sku: values.sku.trim() || null,
      category: values.category.trim() || null,
      description: values.description.trim() || null,
      material_id: values.material_id ? Number(values.material_id) : null,
      color: values.color.toUpperCase(),
      width_mm: dims.width_mm as number | null,
      height_mm: dims.height_mm as number | null,
      depth_mm: dims.depth_mm as number | null,
      weight_grams: weight as number,
      print_time_minutes: minutes as number,
      parts_count: parts as number,
      infill_percent: infill as number | null,
      layer_height_mm: layer as number | null,
      age_range: values.age_range.trim() || null,
      wholesale_price: wholesale as number | null,
      retail_price: retail as number | null,
      min_stock: minStock as number | null,
      active: values.active,
    },
  }
}
