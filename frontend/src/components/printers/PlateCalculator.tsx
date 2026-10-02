import { useEffect, useMemo, useState } from 'react'
import { AlertTriangle, LayoutGrid } from 'lucide-react'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { useServerCalculation } from '@/hooks/useServerCalculation'
import { formatCurrency, formatDecimal, formatDuration, formatInteger, formatWeight, numberToInput, parseNumberInput } from '@/lib/format'
import { printersService } from '@/services/printers'
import type { Printer, PlateCapacityPayload } from '@/types/printer'
import type { Product } from '@/types/product'
import { PlateDiagram } from './PlateDiagram'

interface CalculatorInput {
  printerId: number
  payload: PlateCapacityPayload
}

const requestCapacity = (input: CalculatorInput, signal: AbortSignal) => printersService.capacity(input.printerId, input.payload, signal)

interface Values {
  printer_id: string
  product_id: string
  width_mm: string
  depth_mm: string
  height_mm: string
  spacing_mm: string
  weight_grams: string
  print_time_minutes: string
}

export interface PlateCalculatorProps {
  printers: Printer[]
  products: Product[]
}

/**
 * Quantas peças cabem na bandeja de cada impressora e quanto rende a bandeja
 * cheia. As medidas são da peça deitada na mesa (X × Y no chão, Z de altura).
 */
export function PlateCalculator({ printers, products }: PlateCalculatorProps) {
  const [values, setValues] = useState<Values>({
    printer_id: '',
    product_id: '',
    width_mm: '',
    depth_mm: '',
    height_mm: '',
    spacing_mm: '5',
    weight_grams: '',
    print_time_minutes: '',
  })

  useEffect(() => {
    if (values.printer_id === '' && printers.length > 0) {
      setValues((current) => ({ ...current, printer_id: String(printers[0].id) }))
    }
  }, [printers, values.printer_id])

  const set = <K extends keyof Values>(key: K, value: Values[K]) => setValues((current) => ({ ...current, [key]: value }))

  const product = products.find((p) => String(p.id) === values.product_id) ?? null
  const printer = printers.find((p) => String(p.id) === values.printer_id) ?? null

  const chooseProduct = (id: string) => {
    const chosen = products.find((p) => String(p.id) === id)
    setValues((current) =>
      chosen
        ? {
            ...current,
            product_id: id,
            width_mm: numberToInput(chosen.width_mm),
            depth_mm: numberToInput(chosen.depth_mm),
            height_mm: numberToInput(chosen.height_mm),
            weight_grams: numberToInput(chosen.weight_grams),
            print_time_minutes: String(chosen.print_time_minutes),
          }
        : { ...current, product_id: '' },
    )
  }

  const input = useMemo<CalculatorInput | null>(() => {
    const width = parseNumberInput(values.width_mm)
    const depth = parseNumberInput(values.depth_mm)
    const height = parseNumberInput(values.height_mm)
    const spacing = parseNumberInput(values.spacing_mm)
    const weight = parseNumberInput(values.weight_grams)
    const minutes = parseNumberInput(values.print_time_minutes)
    if (!printer || !width || !depth || !height || width <= 0 || depth <= 0 || height <= 0) return null
    if (spacing !== null && (spacing < 0 || spacing > 200)) return null
    return {
      printerId: printer.id,
      payload: {
        width_mm: width,
        depth_mm: depth,
        height_mm: height,
        spacing_mm: spacing,
        weight_grams: weight && weight > 0 ? weight : null,
        print_time_minutes: minutes && minutes >= 1 ? Math.round(minutes) : null,
        material_id: product?.material_id ?? null,
      },
    }
  }, [values, printer, product])

  const { result, loading, error } = useServerCalculation(input, requestCapacity)

  const capacity = result?.capacity
  const layout =
    input && capacity && capacity.pieces > 0
      ? {
          columns: capacity.columns,
          rows: capacity.rows,
          pieceWidth: capacity.rotated ? input.payload.depth_mm : input.payload.width_mm,
          pieceDepth: capacity.rotated ? input.payload.width_mm : input.payload.depth_mm,
          spacing: result.spacing_mm,
        }
      : null

  return (
    <section className="card p-5" aria-label="Calculadora de bandeja">
      <div className="flex items-center gap-2">
        <LayoutGrid className="h-4 w-4 text-brand-600 dark:text-brand-400" />
        <h2 className="text-base font-semibold text-zinc-900 dark:text-zinc-50">Quantas peças cabem na bandeja?</h2>
        {loading && <Spinner className="h-4 w-4 text-zinc-400" />}
      </div>
      <p className="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
        Medidas da peça deitada na mesa. Escolha um produto para preencher automaticamente.
      </p>

      <div className="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-4">
            <Field label="Impressora" htmlFor="plate-printer">
              <Select
                id="plate-printer"
                options={printers.map((p) => ({ value: String(p.id), label: p.name }))}
                value={values.printer_id}
                onChange={(e) => set('printer_id', e.target.value)}
                placeholder={printers.length === 0 ? 'Cadastre uma impressora' : undefined}
              />
            </Field>
            <Field label="Produto" htmlFor="plate-product" hint="Opcional">
              <Select
                id="plate-product"
                options={[{ value: '', label: 'Medidas manuais' }, ...products.map((p) => ({ value: String(p.id), label: p.name }))]}
                value={values.product_id}
                onChange={(e) => chooseProduct(e.target.value)}
              />
            </Field>
          </div>

          <div className="grid grid-cols-4 gap-3">
            <Field label="Largura (X)" htmlFor="plate-width">
              <Input id="plate-width" inputMode="decimal" value={values.width_mm} onChange={(e) => set('width_mm', e.target.value)} trailing="mm" />
            </Field>
            <Field label="Profund. (Y)" htmlFor="plate-depth">
              <Input id="plate-depth" inputMode="decimal" value={values.depth_mm} onChange={(e) => set('depth_mm', e.target.value)} trailing="mm" />
            </Field>
            <Field label="Altura (Z)" htmlFor="plate-height">
              <Input id="plate-height" inputMode="decimal" value={values.height_mm} onChange={(e) => set('height_mm', e.target.value)} trailing="mm" />
            </Field>
            <Field label="Espaço" htmlFor="plate-spacing" hint="Entre peças">
              <Input id="plate-spacing" inputMode="decimal" value={values.spacing_mm} onChange={(e) => set('spacing_mm', e.target.value)} trailing="mm" placeholder="5" />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-4">
            <Field label="Peso por peça" htmlFor="plate-weight" hint="Para estimar a bandeja">
              <Input id="plate-weight" inputMode="decimal" value={values.weight_grams} onChange={(e) => set('weight_grams', e.target.value)} trailing="g" />
            </Field>
            <Field label="Tempo por peça" htmlFor="plate-time" hint="Em minutos">
              <Input id="plate-time" inputMode="numeric" value={values.print_time_minutes} onChange={(e) => set('print_time_minutes', e.target.value)} trailing="min" />
            </Field>
          </div>

          {error && <p className="text-sm text-red-600 dark:text-red-400">{error}</p>}
        </div>

        <div>
          {printer ? (
            <div className="mx-auto max-w-xs">
              <PlateDiagram bedWidth={printer.bed_width_mm} bedDepth={printer.bed_depth_mm} margin={printer.edge_margin_mm} layout={layout} />
              <p className="mt-1 text-center text-xs text-zinc-500">
                {formatDecimal(printer.bed_width_mm)} × {formatDecimal(printer.bed_depth_mm)} mm · altura máx. {formatDecimal(printer.max_height_mm)} mm
              </p>
            </div>
          ) : null}

          {capacity && (
            <div className="mt-4 space-y-3">
              {!capacity.fits_height ? (
                <p className="flex items-center gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                  <AlertTriangle className="h-4 w-4 shrink-0" /> A peça é mais alta que a impressora. Tente deitar a peça.
                </p>
              ) : capacity.pieces === 0 ? (
                <p className="flex items-center gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                  <AlertTriangle className="h-4 w-4 shrink-0" /> A peça não cabe na área útil da bandeja.
                </p>
              ) : (
                <div className="text-center">
                  <p className="tabular text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">{formatInteger(capacity.pieces)} peças</p>
                  <p className="text-sm text-zinc-500 dark:text-zinc-400">
                    {capacity.columns} × {capacity.rows}
                    {capacity.rotated ? ' · peça girada 90°' : ''} · {formatDecimal(capacity.area_usage_percent)}% da área
                  </p>
                </div>
              )}

              {result?.plate && (
                <dl className="grid grid-cols-2 gap-3 rounded-lg border border-zinc-200 p-3 text-sm sm:grid-cols-4 dark:border-zinc-800">
                  <div>
                    <dt className="text-xs text-zinc-500">Filamento</dt>
                    <dd className="tabular font-medium text-zinc-900 dark:text-zinc-100">{formatWeight(result.plate.grams)}</dd>
                  </div>
                  <div>
                    <dt className="text-xs text-zinc-500">Tempo</dt>
                    <dd className="tabular font-medium text-zinc-900 dark:text-zinc-100">{formatDuration(result.plate.minutes)}</dd>
                  </div>
                  <div>
                    <dt className="text-xs text-zinc-500">Custo da bandeja</dt>
                    <dd className="tabular font-medium text-zinc-900 dark:text-zinc-100">{formatCurrency(result.plate.cost)}</dd>
                  </div>
                  <div>
                    <dt className="text-xs text-zinc-500">Por peça</dt>
                    <dd className="tabular font-medium text-zinc-900 dark:text-zinc-100">{formatCurrency(result.plate.cost_per_piece)}</dd>
                  </div>
                </dl>
              )}
              {result?.plate && (
                <p className="text-xs text-zinc-500 dark:text-zinc-400">
                  Tempo estimado como tempo da peça × quantidade; no fatiador a bandeja cheia costuma sair um pouco mais rápida.
                </p>
              )}
            </div>
          )}
        </div>
      </div>
    </section>
  )
}
