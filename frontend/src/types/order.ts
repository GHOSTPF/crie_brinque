export type OrderStatus = 'pending' | 'in_production' | 'ready' | 'delivered' | 'cancelled'

export const ORDER_STATUSES: readonly OrderStatus[] = ['pending', 'in_production', 'ready', 'delivered', 'cancelled']

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
  pending: 'Pendente',
  in_production: 'Em produção',
  ready: 'Pronto',
  delivered: 'Entregue',
  cancelled: 'Cancelado',
}

export type PriceType = 'retail' | 'wholesale'

export const PRICE_TYPE_LABELS: Record<PriceType, string> = {
  retail: 'Varejo',
  wholesale: 'Atacado',
}

export interface OrderItemProduct {
  id: number
  name: string
  sku: string | null
  photo_url: string | null
  stock_quantity: number
}

export interface OrderItem {
  id: number
  product_id: number
  product: OrderItemProduct | null
  quantity: number
  unit_price: number
  total: number
  notes: string | null
}

export interface Order {
  id: number
  customer_name: string
  customer_phone: string | null
  customer_email: string | null
  price_type: PriceType
  price_type_label: string
  status: OrderStatus
  status_label: string
  due_date: string | null
  discount: number
  shipping: number
  notes: string | null
  /** O pedido já baixou o estoque de brinquedos (entregue). */
  stock_deducted: boolean
  items: OrderItem[]
  items_count: number
  subtotal: number
  total: number
  created_by?: string | null
  created_at: string | null
  updated_at: string | null
}

export interface OrderItemPayload {
  product_id: number
  quantity: number
  /** null = preço do produto conforme a tabela do pedido. */
  unit_price: number | null
  notes: string | null
}

export interface OrderPayload {
  customer_name: string
  customer_phone: string | null
  customer_email: string | null
  price_type: PriceType
  status: OrderStatus
  due_date: string | null
  discount: number | null
  shipping: number | null
  notes: string | null
  items: OrderItemPayload[]
}

export type OrderStatusFilter = 'open' | 'all' | OrderStatus
