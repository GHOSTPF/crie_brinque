import { parseNumberInput } from '@/lib/format'
import type { FieldErrors } from '@/types/api'
import { PROJECT_STATUSES, type CostPreviewPayload, type Project, type ProjectPayload, type ProjectStatus } from '@/types/project'

/** Estado do formulário: tudo em string, como digitado pelo usuário. */
export interface ProjectFormValues {
  name: string
  description: string
  material_id: string
  weight_grams: string
  print_hours: string
  print_minutes: string
  quantity: string
  status: ProjectStatus
  wholesale_profit_margin: string
  retail_profit_margin: string
}

export type ProjectFormField = keyof ProjectFormValues | 'print_time_minutes'

export const emptyProjectForm: ProjectFormValues = {
  name: '',
  description: '',
  material_id: '',
  weight_grams: '',
  print_hours: '',
  print_minutes: '',
  quantity: '1',
  status: 'pending',
  wholesale_profit_margin: '',
  retail_profit_margin: '',
}

function numberToInput(value: number | null): string {
  return value === null ? '' : String(value).replace('.', ',')
}

export function projectToForm(project: Project): ProjectFormValues {
  const hours = Math.floor(project.print_time_minutes / 60)
  const minutes = project.print_time_minutes % 60

  return {
    name: project.name,
    description: project.description ?? '',
    material_id: String(project.material_id),
    weight_grams: numberToInput(project.weight_grams),
    print_hours: hours > 0 ? String(hours) : '',
    print_minutes: minutes > 0 || hours === 0 ? String(minutes) : '',
    quantity: String(project.quantity),
    status: project.status,
    wholesale_profit_margin: numberToInput(project.wholesale_profit_margin),
    retail_profit_margin: numberToInput(project.retail_profit_margin),
  }
}

/** Minutos totais a partir dos campos "horas" e "minutos". */
export function totalMinutes(values: Pick<ProjectFormValues, 'print_hours' | 'print_minutes'>): number | null {
  const hours = parseNumberInput(values.print_hours) ?? 0
  const minutes = parseNumberInput(values.print_minutes) ?? 0

  if (values.print_hours.trim() === '' && values.print_minutes.trim() === '') return null
  if (!Number.isInteger(hours) || !Number.isInteger(minutes) || hours < 0 || minutes < 0) return null

  return hours * 60 + minutes
}

function parseMargin(value: string): number | null | 'invalid' {
  if (value.trim() === '') return null
  const parsed = parseNumberInput(value)
  if (parsed === null || parsed < 0 || parsed > 1000) return 'invalid'
  return parsed
}

/**
 * Dados mínimos para a prévia (peso e tempo válidos). Retorna null enquanto
 * o formulário não tiver o suficiente para calcular.
 */
export function toPreviewPayload(values: ProjectFormValues): CostPreviewPayload | null {
  const weight = parseNumberInput(values.weight_grams)
  const minutes = totalMinutes(values)

  if (weight === null || weight <= 0 || weight > 100000) return null
  if (minutes === null || minutes <= 0 || minutes > 100000) return null

  const wholesale = parseMargin(values.wholesale_profit_margin)
  const retail = parseMargin(values.retail_profit_margin)

  return {
    weight_grams: weight,
    print_time_minutes: minutes,
    material_id: values.material_id ? Number(values.material_id) : null,
    wholesale_profit_margin: wholesale === 'invalid' ? null : wholesale,
    retail_profit_margin: retail === 'invalid' ? null : retail,
  }
}

/**
 * Validação no cliente (espelha o Form Request do Laravel). O backend valida
 * novamente e é a autoridade final.
 */
export function validateProjectForm(values: ProjectFormValues): {
  errors: FieldErrors<ProjectFormField>
  payload: ProjectPayload | null
} {
  const errors: FieldErrors<ProjectFormField> = {}

  const name = values.name.trim()
  if (name.length < 2) errors.name = 'Informe um nome com pelo menos 2 caracteres.'
  else if (name.length > 150) errors.name = 'O nome pode ter no máximo 150 caracteres.'

  if (values.description.length > 2000) errors.description = 'A descrição pode ter no máximo 2000 caracteres.'

  if (!values.material_id) errors.material_id = 'Selecione um material.'

  const weight = parseNumberInput(values.weight_grams)
  if (weight === null) errors.weight_grams = 'Informe o peso em gramas.'
  else if (weight <= 0) errors.weight_grams = 'O peso deve ser maior que zero.'
  else if (weight > 100000) errors.weight_grams = 'O peso máximo é 100.000 g.'
  else if (!/^\d+([.,]\d{1,2})?$/.test(values.weight_grams.trim())) errors.weight_grams = 'Use no máximo 2 casas decimais.'

  const minutes = totalMinutes(values)
  const rawMinutes = parseNumberInput(values.print_minutes)
  if (minutes === null) errors.print_time_minutes = 'Informe o tempo de impressão (horas e/ou minutos inteiros).'
  else if (minutes <= 0) errors.print_time_minutes = 'O tempo deve ser maior que zero.'
  else if (minutes > 100000) errors.print_time_minutes = 'Tempo máximo excedido.'
  else if (rawMinutes !== null && rawMinutes > 59 && values.print_hours.trim() !== '')
    errors.print_time_minutes = 'Use até 59 minutos (o restante vai em horas).'

  const quantity = parseNumberInput(values.quantity)
  if (quantity === null || !Number.isInteger(quantity) || quantity < 1) errors.quantity = 'Informe uma quantidade inteira a partir de 1.'
  else if (quantity > 1000000) errors.quantity = 'Quantidade máxima excedida.'

  if (!PROJECT_STATUSES.includes(values.status)) errors.status = 'Status inválido.'

  const wholesale = parseMargin(values.wholesale_profit_margin)
  if (wholesale === 'invalid') errors.wholesale_profit_margin = 'Informe um percentual entre 0 e 1000.'

  const retail = parseMargin(values.retail_profit_margin)
  if (retail === 'invalid') errors.retail_profit_margin = 'Informe um percentual entre 0 e 1000.'

  if (Object.keys(errors).length > 0) {
    return { errors, payload: null }
  }

  return {
    errors,
    payload: {
      name,
      description: values.description.trim() || null,
      material_id: Number(values.material_id),
      weight_grams: weight as number,
      print_time_minutes: minutes as number,
      quantity: quantity as number,
      status: values.status,
      wholesale_profit_margin: wholesale as number | null,
      retail_profit_margin: retail as number | null,
    },
  }
}
