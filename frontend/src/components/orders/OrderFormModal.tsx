import { useEffect, useMemo, useState, type FormEvent, type ReactNode } from 'react'
import { AlertTriangle, Trash2 } from 'lucide-react'
import { ProductPhoto } from '@/components/products/ProductPhoto'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Tabs } from '@/components/ui/Tabs'
import { Textarea } from '@/components/ui/Textarea'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatCurrency, formatInteger, parseNumberInput } from '@/lib/format'
import {
  emptyOrderForm,
  itemUnitPrice,
  newItemKey,
  orderToForm,
  orderTotals,
  productPrice,
  validateOrderForm,
  type OrderFormField,
  type OrderFormValues,
  type OrderItemFormValues,
} from '@/lib/orderForm'
import type { FieldErrors } from '@/types/api'
import { ORDER_STATUS_LABELS, ORDER_STATUSES, type Order, type OrderPayload, type PriceType } from '@/types/order'
import type { Product } from '@/types/product'
import { ProductPicker } from './ProductPicker'

export interface OrderFormModalProps {
  open: boolean
  order: Order | null
  products: Product[]
  onClose: () => void
  onSubmit: (payload: OrderPayload) => Promise<void>
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <fieldset className="space-y-4">
      <legend className="mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-400">{title}</legend>
      {children}
    </fieldset>
  )
}

export function OrderFormModal({ open, order, products, onClose, onSubmit }: OrderFormModalProps) {
  const [values, setValues] = useState<OrderFormValues>(emptyOrderForm)
  const [errors, setErrors] = useState<FieldErrors<OrderFormField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    if (!open) return
    setValues(order ? orderToForm(order) : emptyOrderForm)
    setErrors({})
    setFormError(null)
  }, [open, order])

  const productsById = useMemo(() => new Map(products.map((product) => [product.id, product])), [products])
  const selectedIds = useMemo(() => new Set(values.items.map((item) => item.product_id)), [values.items])
  const totals = orderTotals(values, productsById)

  const set = <K extends keyof OrderFormValues>(key: K, value: OrderFormValues[K]) => {
    setValues((current) => ({ ...current, [key]: value }))
  }

  const updateItem = (key: string, patch: Partial<OrderItemFormValues>) => {
    setValues((current) => ({
      ...current,
      items: current.items.map((item) => (item.key === key ? { ...item, ...patch } : item)),
    }))
  }

  const removeItem = (key: string) => {
    setValues((current) => ({ ...current, items: current.items.filter((item) => item.key !== key) }))
  }

  // Produto já no pedido → soma 1 à quantidade; senão, adiciona com quantidade 1.
  const pickProduct = (product: Product) => {
    setErrors((current) => ({ ...current, items: undefined }))
    setValues((current) => {
      const existing = current.items.find((item) => item.product_id === product.id)
      if (existing) {
        const quantity = (parseNumberInput(existing.quantity) ?? 0) + 1
        return {
          ...current,
          items: current.items.map((item) => (item.key === existing.key ? { ...item, quantity: String(quantity) } : item)),
        }
      }
      return {
        ...current,
        items: [...current.items, { key: newItemKey(), product_id: product.id, quantity: '1', unit_price: '', notes: '' }],
      }
    })
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)
    const { errors: validationErrors, payload } = validateOrderForm(values)
    setErrors(validationErrors)
    if (!payload) return

    setSaving(true)
    try {
      await onSubmit(payload)
    } catch (error) {
      const fieldErrors = getFieldErrors<OrderFormField>(error)
      setErrors(fieldErrors)
      setFormError(fieldErrors.items ?? (Object.keys(fieldErrors).length > 0 ? 'Verifique os campos destacados.' : getErrorMessage(error)))
    } finally {
      setSaving(false)
    }
  }

  // Aviso (não bloqueia): entregar exige estoque; o servidor confere de novo.
  const stockWarnings =
    values.status === 'delivered' && !order?.stock_deducted
      ? values.items.filter((item) => {
          const product = productsById.get(item.product_id)
          return product && (parseNumberInput(item.quantity) ?? 0) > product.stock_quantity
        })
      : []

  return (
    <Modal
      open={open}
      onClose={onClose}
      locked={saving}
      size="lg"
      title={order ? 'Editar pedido #' + order.id : 'Novo pedido'}
      description="Registre o que o cliente pediu. Ao marcar como Entregue, o estoque de brinquedos é baixado."
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="order-form" loading={saving}>
            {order ? 'Salvar' : 'Criar pedido'}
          </Button>
        </>
      }
    >
      <form id="order-form" onSubmit={handleSubmit} noValidate className="space-y-7">
        {formError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
            {formError}
          </div>
        )}

        <Section title="Cliente">
          <div className="grid gap-4 sm:grid-cols-3">
            <Field label="Nome" htmlFor="order-customer" error={errors.customer_name} required>
              <Input id="order-customer" value={values.customer_name} onChange={(e) => set('customer_name', e.target.value)} invalid={!!errors.customer_name} maxLength={150} placeholder="Nome do cliente" />
            </Field>
            <Field label="Telefone" htmlFor="order-phone" error={errors.customer_phone}>
              <Input id="order-phone" type="tel" value={values.customer_phone} onChange={(e) => set('customer_phone', e.target.value)} invalid={!!errors.customer_phone} maxLength={30} placeholder="(11) 99999-0000" />
            </Field>
            <Field label="E-mail" htmlFor="order-email" error={errors.customer_email}>
              <Input id="order-email" type="email" value={values.customer_email} onChange={(e) => set('customer_email', e.target.value)} invalid={!!errors.customer_email} maxLength={150} />
            </Field>
          </div>
        </Section>

        <Section title="Produtos">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <Tabs<PriceType>
              ariaLabel="Tabela de preço"
              items={[
                { value: 'retail', label: 'Varejo' },
                { value: 'wholesale', label: 'Atacado' },
              ]}
              value={values.price_type}
              onChange={(priceType) => set('price_type', priceType)}
            />
            <p className="text-xs text-zinc-500 dark:text-zinc-400">Clique num produto para adicionar.</p>
          </div>

          <ProductPicker products={products} selectedIds={selectedIds} priceType={values.price_type} onPick={pickProduct} />

          {errors.items && !formError && (
            <p className="text-xs font-medium text-red-600 dark:text-red-400" role="alert">
              {errors.items}
            </p>
          )}

          {values.items.length > 0 && (
            <ul className="divide-y divide-zinc-100 rounded-lg border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-800">
              {values.items.map((item, index) => {
                const product = productsById.get(item.product_id)
                const existing = order?.items.find((orderItem) => orderItem.product_id === item.product_id)?.product
                const name = product?.name ?? existing?.name ?? 'Produto #' + item.product_id
                const quantity = parseNumberInput(item.quantity) ?? 0
                const unit = itemUnitPrice(item, product, values.price_type)
                const quantityError = errors[`items.${index}.quantity`]
                const priceError = errors[`items.${index}.unit_price`]

                return (
                  <li key={item.key} className="flex flex-col gap-3 p-3 sm:flex-row sm:items-start">
                    <div className="flex min-w-0 flex-1 items-center gap-3">
                      <ProductPhoto
                        src={product?.photo_url ?? existing?.photo_url ?? null}
                        alt=""
                        color={product?.color}
                        className="h-12 w-12 shrink-0 rounded-md"
                      />
                      <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{name}</p>
                        <p className="text-xs text-zinc-500">
                          {product ? formatInteger(product.stock_quantity) + ' em estoque' : ''}
                        </p>
                        <input
                          aria-label={'Observação de ' + name}
                          value={item.notes}
                          onChange={(e) => updateItem(item.key, { notes: e.target.value })}
                          maxLength={255}
                          placeholder="Observação (cor, personalização...)"
                          className="mt-1 w-full bg-transparent text-xs text-zinc-600 placeholder:text-zinc-400 focus:outline-none dark:text-zinc-300"
                        />
                      </div>
                    </div>

                    <div className="flex items-start gap-2">
                      <div className="w-20">
                        <Input
                          aria-label={'Quantidade de ' + name}
                          inputMode="numeric"
                          value={item.quantity}
                          onChange={(e) => updateItem(item.key, { quantity: e.target.value })}
                          invalid={!!quantityError}
                          trailing="un"
                        />
                      </div>
                      <div className="w-32">
                        <Input
                          aria-label={'Preço unitário de ' + name}
                          inputMode="decimal"
                          value={item.unit_price}
                          onChange={(e) => updateItem(item.key, { unit_price: e.target.value })}
                          invalid={!!priceError}
                          leading="R$"
                          placeholder={formatCurrency(productPrice(product, values.price_type)).replace('R$', '').trim()}
                        />
                      </div>
                      <p className="tabular w-24 pt-2 text-right text-sm font-medium text-zinc-900 dark:text-zinc-100">
                        {formatCurrency(Math.max(0, quantity) * unit)}
                      </p>
                      <Button
                        variant="ghost"
                        size="sm"
                        className="mt-0.5 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
                        aria-label={'Remover ' + name}
                        icon={<Trash2 className="h-3.5 w-3.5" />}
                        onClick={() => removeItem(item.key)}
                      />
                    </div>
                  </li>
                )
              })}
            </ul>
          )}
        </Section>

        <Section title="Entrega e pagamento">
          <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <Field label="Status" htmlFor="order-status" error={errors.status}>
              <Select
                id="order-status"
                options={ORDER_STATUSES.map((status) => ({ value: status, label: ORDER_STATUS_LABELS[status] }))}
                value={values.status}
                onChange={(e) => set('status', e.target.value as OrderFormValues['status'])}
              />
            </Field>
            <Field label="Entrega" htmlFor="order-due" error={errors.due_date}>
              <Input id="order-due" type="date" value={values.due_date} onChange={(e) => set('due_date', e.target.value)} invalid={!!errors.due_date} />
            </Field>
            <Field label="Desconto" htmlFor="order-discount" error={errors.discount}>
              <Input id="order-discount" inputMode="decimal" value={values.discount} onChange={(e) => set('discount', e.target.value)} invalid={!!errors.discount} leading="R$" placeholder="0,00" />
            </Field>
            <Field label="Frete" htmlFor="order-shipping" error={errors.shipping}>
              <Input id="order-shipping" inputMode="decimal" value={values.shipping} onChange={(e) => set('shipping', e.target.value)} invalid={!!errors.shipping} leading="R$" placeholder="0,00" />
            </Field>
          </div>

          {stockWarnings.length > 0 && (
            <div className="flex gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
              <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
              <span>
                Estoque insuficiente para entregar:{' '}
                {stockWarnings.map((item) => productsById.get(item.product_id)?.name).join(', ')}. Registre a produção no estoque antes.
              </span>
            </div>
          )}

          <Field label="Observações" htmlFor="order-notes" error={errors.notes}>
            <Textarea id="order-notes" rows={2} value={values.notes} onChange={(e) => set('notes', e.target.value)} invalid={!!errors.notes} maxLength={2000} placeholder="Forma de pagamento, endereço, embalagem..." />
          </Field>

          <dl className="ml-auto w-full max-w-xs space-y-1.5 rounded-lg bg-zinc-50 p-4 text-sm dark:bg-zinc-800/50">
            <div className="flex justify-between text-zinc-600 dark:text-zinc-400">
              <dt>Subtotal</dt>
              <dd className="tabular">{formatCurrency(totals.subtotal)}</dd>
            </div>
            {totals.discount > 0 && (
              <div className="flex justify-between text-zinc-600 dark:text-zinc-400">
                <dt>Desconto</dt>
                <dd className="tabular">− {formatCurrency(totals.discount)}</dd>
              </div>
            )}
            {totals.shipping > 0 && (
              <div className="flex justify-between text-zinc-600 dark:text-zinc-400">
                <dt>Frete</dt>
                <dd className="tabular">+ {formatCurrency(totals.shipping)}</dd>
              </div>
            )}
            <div className="flex justify-between border-t border-zinc-200 pt-1.5 text-base font-semibold text-zinc-900 dark:border-zinc-700 dark:text-zinc-50">
              <dt>Total</dt>
              <dd className="tabular">{formatCurrency(totals.total)}</dd>
            </div>
          </dl>
        </Section>
      </form>
    </Modal>
  )
}
