import { useEffect, useState, type FormEvent } from 'react'
import { ArrowDownRight, ArrowUpRight } from 'lucide-react'
import { ProductPhoto } from '@/components/products/ProductPhoto'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Spinner } from '@/components/ui/Spinner'
import { Tabs } from '@/components/ui/Tabs'
import { cn } from '@/lib/cn'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatDate, formatInteger, parseNumberInput } from '@/lib/format'
import { productsService } from '@/services/products'
import type { Product, StockMovement } from '@/types/product'

type Mode = 'in' | 'out'

export interface ProductStockModalProps {
  product: Product | null
  initialMode?: Mode
  onClose: () => void
  onSaved: (product: Product) => void
}

/** Entrada/saída manual de brinquedos + histórico recente de movimentações. */
export function ProductStockModal({ product, initialMode = 'in', onClose, onSaved }: ProductStockModalProps) {
  const [mode, setMode] = useState<Mode>(initialMode)
  const [quantity, setQuantity] = useState('')
  const [reason, setReason] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)
  const [movements, setMovements] = useState<StockMovement[] | null>(null)
  const [historyError, setHistoryError] = useState<string | null>(null)

  const productId = product?.id

  useEffect(() => {
    if (productId === undefined) return
    setMode(initialMode)
    setQuantity('')
    setReason('')
    setError(null)
    setMovements(null)
    setHistoryError(null)

    let cancelled = false
    productsService
      .stockMovements(productId)
      .then((result) => !cancelled && setMovements(result))
      .catch((err: unknown) => !cancelled && setHistoryError(getErrorMessage(err)))
    return () => {
      cancelled = true
    }
  }, [productId, initialMode])

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    if (!product) return
    const parsed = parseNumberInput(quantity)
    if (parsed === null || !Number.isInteger(parsed) || parsed <= 0) {
      setError('Informe uma quantidade inteira maior que zero.')
      return
    }
    if (mode === 'out' && parsed > product.stock_quantity) {
      setError('Há apenas ' + product.stock_quantity + ' unidade(s) em estoque.')
      return
    }

    setSaving(true)
    setError(null)
    try {
      const updated = await productsService.adjustStock(product.id, mode === 'in' ? parsed : -parsed, reason.trim() || null)
      onSaved(updated)
    } catch (err) {
      setError(getFieldErrors<'quantity' | 'reason'>(err).quantity ?? getErrorMessage(err))
    } finally {
      setSaving(false)
    }
  }

  return (
    <Modal
      open={product !== null}
      onClose={onClose}
      locked={saving}
      size="md"
      title="Movimentar estoque"
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Fechar
          </Button>
          <Button type="submit" form="stock-form" loading={saving}>
            {mode === 'in' ? 'Registrar entrada' : 'Registrar saída'}
          </Button>
        </>
      }
    >
      {product && (
        <div className="space-y-6">
          <div className="flex items-center gap-3">
            <ProductPhoto src={product.photo_url} alt={product.name} color={product.color} className="h-12 w-12 shrink-0 rounded-lg" />
            <div className="min-w-0 flex-1">
              <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{product.name}</p>
              <p className="text-xs text-zinc-500 dark:text-zinc-400">{product.sku ?? 'Sem código'}</p>
            </div>
            <div className="text-right">
              <p className="tabular text-xl font-semibold text-zinc-900 dark:text-zinc-50">{formatInteger(product.stock_quantity)}</p>
              <p className="text-xs text-zinc-500">em estoque</p>
            </div>
          </div>

          <form id="stock-form" onSubmit={handleSubmit} noValidate className="space-y-4">
            <Tabs
              ariaLabel="Tipo de movimentação"
              items={[
                { value: 'in', label: 'Entrada' },
                { value: 'out', label: 'Saída' },
              ]}
              value={mode}
              onChange={setMode}
            />
            <div className="grid grid-cols-[120px_1fr] gap-4">
              <Field label="Quantidade" htmlFor="stock-quantity" required>
                <Input
                  id="stock-quantity"
                  inputMode="numeric"
                  value={quantity}
                  onChange={(event) => setQuantity(event.target.value)}
                  invalid={!!error}
                  trailing="un"
                  placeholder="0"
                />
              </Field>
              <Field label="Motivo" htmlFor="stock-reason" hint="Opcional">
                <Input
                  id="stock-reason"
                  value={reason}
                  onChange={(event) => setReason(event.target.value)}
                  maxLength={150}
                  placeholder={mode === 'in' ? 'Ex.: Produção do dia' : 'Ex.: Peça com defeito'}
                />
              </Field>
            </div>
            {error && (
              <p className="text-xs font-medium text-red-600 dark:text-red-400" role="alert">
                {error}
              </p>
            )}
          </form>

          <div>
            <p className="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">Histórico</p>
            {historyError ? (
              <p className="text-sm text-red-600 dark:text-red-400">{historyError}</p>
            ) : movements === null ? (
              <div className="flex justify-center py-6">
                <Spinner className="h-4 w-4 text-zinc-400" />
              </div>
            ) : movements.length === 0 ? (
              <p className="py-4 text-center text-sm text-zinc-500">Nenhuma movimentação registrada.</p>
            ) : (
              <ul className="max-h-64 divide-y divide-zinc-100 overflow-y-auto rounded-lg border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
                {movements.map((movement) => {
                  const incoming = movement.quantity > 0
                  return (
                    <li key={movement.id} className="flex items-center gap-3 px-3 py-2.5 text-sm">
                      <span
                        className={cn(
                          'flex h-7 w-7 shrink-0 items-center justify-center rounded-full',
                          incoming ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400',
                        )}
                      >
                        {incoming ? <ArrowUpRight className="h-3.5 w-3.5" /> : <ArrowDownRight className="h-3.5 w-3.5" />}
                      </span>
                      <div className="min-w-0 flex-1">
                        <p className="truncate text-zinc-800 dark:text-zinc-200">{movement.reason}</p>
                        <p className="text-xs text-zinc-500">
                          {formatDate(movement.created_at)}
                          {movement.user ? ' · ' + movement.user : ''}
                        </p>
                      </div>
                      <div className="text-right">
                        <p className={cn('tabular font-medium', incoming ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400')}>
                          {(incoming ? '+' : '') + formatInteger(movement.quantity)}
                        </p>
                        <p className="tabular text-xs text-zinc-500">saldo {formatInteger(movement.balance_after)}</p>
                      </div>
                    </li>
                  )
                })}
              </ul>
            )}
          </div>
        </div>
      )}
    </Modal>
  )
}
