import { numberToInput, parseNumberInput } from '@/lib/format'
import type { FieldErrors } from '@/types/api'
import type { Order, OrderPayload, OrderStatus, PriceType } from '@/types/order'
import type { Product } from '@/types/product'

export interface OrderItemFormValues {
  /** Chave local estável para a lista (itens novos ainda não têm id). */
  key: string
  product_id: number
  quantity: string
  /** Vazio = preço do produto conforme a tabela do pedido. */
  unit_price: string
  notes: string
}

export interface OrderFormValues {
  customer_name: string
  customer_phone: string
  customer_email: string
  price_type: PriceType
  status: OrderStatus
  due_date: string
  discount: string
  shipping: string
  notes: string
  items: OrderItemFormValues[]
}

export type OrderFormField = Exclude<keyof OrderFormValues, 'items'> | 'items' | `items.${number}.${'product_id' | 'quantity' | 'unit_price' | 'notes'}`

export const emptyOrderForm: OrderFormValues = {
  customer_name: '',
  customer_phone: '',
  customer_email: '',
  price_type: 'retail',
  status: 'pending',
  due_date: '',
  discount: '',
  shipping: '',
  notes: '',
  items: [],
}

let keySeq = 0
export function newItemKey(): string {
  keySeq += 1
  return 'item-' + keySeq
}

export function orderToForm(order: Order): OrderFormValues {
  return {
    customer_name: order.customer_name,
    customer_phone: order.customer_phone ?? '',
    customer_email: order.customer_email ?? '',
    price_type: order.price_type,
    status: order.status,
    due_date: order.due_date ?? '',
    discount: order.discount > 0 ? numberToInput(order.discount) : '',
    shipping: order.shipping > 0 ? numberToInput(order.shipping) : '',
    notes: order.notes ?? '',
    items: order.items.map((item) => ({
      key: newItemKey(),
      product_id: item.product_id,
      quantity: String(item.quantity),
      unit_price: numberToInput(item.unit_price),
      notes: item.notes ?? '',
    })),
  }
}

export function productPrice(product: Product | undefined, priceType: PriceType): number {
  if (!product) return 0
  return priceType === 'wholesale' ? product.effective_wholesale_price : product.effective_retail_price
}

/** Preço unitário efetivo de um item (digitado ou o do produto). */
export function itemUnitPrice(item: OrderItemFormValues, product: Product | undefined, priceType: PriceType): number {
  const typed = parseNumberInput(item.unit_price)
  return typed !== null && typed >= 0 ? typed : productPrice(product, priceType)
}

export function orderTotals(values: OrderFormValues, products: Map<number, Product>) {
  const subtotal = values.items.reduce((sum, item) => {
    const quantity = parseNumberInput(item.quantity) ?? 0
    return sum + Math.max(0, quantity) * itemUnitPrice(item, products.get(item.product_id), values.price_type)
  }, 0)
  const discount = parseNumberInput(values.discount) ?? 0
  const shipping = parseNumberInput(values.shipping) ?? 0
  return { subtotal, discount, shipping, total: Math.max(0, subtotal - discount + shipping) }
}

function money(value: string): number | null | 'invalid' {
  if (value.trim() === '') return null
  const parsed = parseNumberInput(value)
  if (parsed === null || parsed < 0 || parsed > 9999999.99) return 'invalid'
  return parsed
}

/**
 * Validação no cliente (espelha o Form Request do Laravel). O backend valida
 * novamente e é a autoridade final.
 */
export function validateOrderForm(values: OrderFormValues): {
  errors: FieldErrors<OrderFormField>
  payload: OrderPayload | null
} {
  const errors: FieldErrors<OrderFormField> = {}

  const customer = values.customer_name.trim()
  if (customer.length < 2 || customer.length > 150) errors.customer_name = 'Informe o nome do cliente.'
  if (values.customer_phone.trim().length > 30) errors.customer_phone = 'Telefone muito longo.'
  const email = values.customer_email.trim()
  if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.customer_email = 'E-mail inválido.'
  if (values.due_date && !/^\d{4}-\d{2}-\d{2}$/.test(values.due_date)) errors.due_date = 'Data inválida.'

  const discount = money(values.discount)
  if (discount === 'invalid') errors.discount = 'Valor inválido.'
  const shipping = money(values.shipping)
  if (shipping === 'invalid') errors.shipping = 'Valor inválido.'
  if (values.notes.length > 2000) errors.notes = 'Máximo de 2000 caracteres.'

  if (values.items.length === 0) errors.items = 'Adicione pelo menos um produto ao pedido.'

  const items = values.items.map((item, index) => {
    const quantity = parseNumberInput(item.quantity)
    if (quantity === null || !Number.isInteger(quantity) || quantity < 1 || quantity > 100000) {
      errors[`items.${index}.quantity`] = 'Quantidade inválida.'
    }
    const price = money(item.unit_price)
    if (price === 'invalid') errors[`items.${index}.unit_price`] = 'Preço inválido.'

    return {
      product_id: item.product_id,
      quantity: quantity ?? 0,
      unit_price: price === 'invalid' ? null : price,
      notes: item.notes.trim() || null,
    }
  })

  if (Object.keys(errors).length > 0) return { errors, payload: null }

  return {
    errors,
    payload: {
      customer_name: customer,
      customer_phone: values.customer_phone.trim() || null,
      customer_email: email || null,
      price_type: values.price_type,
      status: values.status,
      due_date: values.due_date || null,
      discount: discount as number | null,
      shipping: shipping as number | null,
      notes: values.notes.trim() || null,
      items,
    },
  }
}
