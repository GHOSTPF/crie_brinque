const currencyFormatter = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

const integerFormatter = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 0 })

const decimalFormatter = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 2 })

/** R$ 1.234,56 */
export function formatCurrency(value: number): string {
  return currencyFormatter.format(Number.isFinite(value) ? value : 0)
}

export function formatInteger(value: number): string {
  return integerFormatter.format(value)
}

export function formatDecimal(value: number): string {
  return decimalFormatter.format(value)
}

/** 150g · 1,5kg */
export function formatWeight(grams: number): string {
  if (grams >= 1000) {
    return decimalFormatter.format(grams / 1000) + 'kg'
  }
  return decimalFormatter.format(grams) + 'g'
}

/** 135 → "2h 15min" · 45 → "45min" · 120 → "2h" */
export function formatDuration(totalMinutes: number): string {
  const minutes = Math.max(0, Math.round(totalMinutes))
  const hours = Math.floor(minutes / 60)
  const rest = minutes % 60

  if (hours === 0) return rest + 'min'
  if (rest === 0) return integerFormatter.format(hours) + 'h'
  return integerFormatter.format(hours) + 'h ' + rest + 'min'
}

/** 30 → "30%" */
export function formatPercent(value: number): string {
  return decimalFormatter.format(value) + '%'
}

/**
 * Converte o texto digitado pelo usuário (aceita vírgula decimal) em número.
 * Retorna null quando vazio ou inválido.
 */
export function parseNumberInput(value: string): number | null {
  const normalized = value.trim().replace(/\s/g, '').replace(',', '.')
  if (normalized === '') return null
  const parsed = Number(normalized)
  return Number.isFinite(parsed) ? parsed : null
}

/** Número → texto do formulário com vírgula decimal (null → ""). */
export function numberToInput(value: number | null | undefined): string {
  return value === null || value === undefined ? '' : String(value).replace('.', ',')
}

/** 280 × 40 × 60 mm (ignora medidas vazias). */
export function formatDimensions(width: number | null, height: number | null, depth: number | null): string | null {
  const parts = [width, height, depth].filter((value): value is number => value !== null)
  if (parts.length === 0) return null
  return parts.map((value) => decimalFormatter.format(value)).join(' × ') + ' mm'
}

const dateFormatter = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' })

/** "2026-10-20" ou ISO completo → 20/10/2026 (datas simples sem fuso). */
export function formatDate(value: string | null): string {
  if (!value) return ''
  const date = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(value + 'T00:00:00') : new Date(value)
  return Number.isNaN(date.getTime()) ? '' : dateFormatter.format(date)
}
