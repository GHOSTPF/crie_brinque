import { useState } from 'react'
import { CalendarDays, ClipboardList, Pencil, Phone, Plus, Trash2 } from 'lucide-react'
import { OrderFormModal } from '@/components/orders/OrderFormModal'
import { ProductPhoto } from '@/components/products/ProductPhoto'
import { Badge, type BadgeTone } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { SearchInput } from '@/components/ui/SearchInput'
import { Select } from '@/components/ui/Select'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { Tabs } from '@/components/ui/Tabs'
import { useDebounce } from '@/hooks/useDebounce'
import { useOrders } from '@/hooks/useOrders'
import { useProducts } from '@/hooks/useProducts'
import { useToast } from '@/hooks/useToast'
import { cn } from '@/lib/cn'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import { formatCurrency, formatDate, formatInteger } from '@/lib/format'
import { ordersService } from '@/services/orders'
import {
  ORDER_STATUS_LABELS,
  ORDER_STATUSES,
  type Order,
  type OrderPayload,
  type OrderStatus,
  type OrderStatusFilter,
} from '@/types/order'

const STATUS_TONES: Record<OrderStatus, BadgeTone> = {
  pending: 'amber',
  in_production: 'blue',
  ready: 'green',
  delivered: 'neutral',
  cancelled: 'red',
}

const TABS: { value: OrderStatusFilter; label: string }[] = [
  { value: 'open', label: 'Abertos' },
  { value: 'delivered', label: 'Entregues' },
  { value: 'cancelled', label: 'Cancelados' },
  { value: 'all', label: 'Todos' },
]

function todayIso(): string {
  const now = new Date()
  return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10)
}

interface OrderCardProps {
  order: Order
  changingStatus: boolean
  onStatusChange: (status: OrderStatus) => void
  onEdit: () => void
  onDelete: () => void
}

function OrderCard({ order, changingStatus, onStatusChange, onEdit, onDelete }: OrderCardProps) {
  const open = order.status !== 'delivered' && order.status !== 'cancelled'
  const overdue = open && order.due_date !== null && order.due_date < todayIso()
  const shown = order.items.slice(0, 4)

  return (
    <li className="flex flex-col gap-4 px-4 py-4 sm:px-5 lg:flex-row lg:items-center">
      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap items-center gap-2">
          <span className="tabular text-xs font-semibold text-zinc-400">#{String(order.id).padStart(4, '0')}</span>
          <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{order.customer_name}</p>
          <Badge tone={STATUS_TONES[order.status]} pulse={order.status === 'in_production'}>
            {order.status_label}
          </Badge>
          {order.price_type === 'wholesale' && <Badge tone="neutral">Atacado</Badge>}
        </div>
        <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-zinc-500 dark:text-zinc-400">
          {order.customer_phone && (
            <span className="inline-flex items-center gap-1">
              <Phone className="h-3 w-3" /> {order.customer_phone}
            </span>
          )}
          {order.due_date && (
            <span className={cn('inline-flex items-center gap-1', overdue && 'font-medium text-red-600 dark:text-red-400')}>
              <CalendarDays className="h-3 w-3" /> Entrega {formatDate(order.due_date)}
              {overdue && ' (atrasado)'}
            </span>
          )}
          <span>Criado em {formatDate(order.created_at)}</span>
        </p>

        <div className="mt-3 flex items-center gap-2">
          <div className="flex -space-x-2">
            {shown.map((item) => (
              <ProductPhoto
                key={item.id}
                src={item.product?.photo_url ?? null}
                alt={item.product?.name ?? ''}
                className="h-9 w-9 rounded-full ring-2 ring-white dark:ring-zinc-900"
                iconClassName="h-4 w-4"
              />
            ))}
          </div>
          <p className="min-w-0 truncate text-sm text-zinc-600 dark:text-zinc-400">
            {order.items.map((item) => item.quantity + '× ' + (item.product?.name ?? 'Produto')).join(', ')}
          </p>
        </div>
      </div>

      <div className="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
        <div className="text-left lg:text-right">
          <p className="tabular text-base font-semibold text-zinc-900 dark:text-zinc-50">{formatCurrency(order.total)}</p>
          <p className="tabular text-xs text-zinc-500">{formatInteger(order.items_count)} item(ns)</p>
        </div>
        <div className="w-40">
          <Select
            aria-label={'Status do pedido ' + order.id}
            options={ORDER_STATUSES.map((status) => ({ value: status, label: ORDER_STATUS_LABELS[status] }))}
            value={order.status}
            disabled={changingStatus}
            onChange={(event) => onStatusChange(event.target.value as OrderStatus)}
          />
        </div>
        <div className="flex gap-1">
          <Button variant="ghost" size="sm" icon={<Pencil className="h-3.5 w-3.5" />} onClick={onEdit}>
            Editar
          </Button>
          <Button
            variant="ghost"
            size="sm"
            aria-label="Excluir pedido"
            className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
            icon={<Trash2 className="h-3.5 w-3.5" />}
            onClick={onDelete}
          />
        </div>
      </div>
    </li>
  )
}

export default function Orders() {
  const [status, setStatus] = useState<OrderStatusFilter>('open')
  const [search, setSearch] = useState('')
  const debouncedSearch = useDebounce(search)
  const { orders, loading, error, refresh } = useOrders({ search: debouncedSearch, status })
  const { products, refresh: refreshProducts } = useProducts()
  const toast = useToast()

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Order | null>(null)
  const [deleting, setDeleting] = useState<Order | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)
  const [changingId, setChangingId] = useState<number | null>(null)

  const openCreate = () => {
    setEditing(null)
    void refreshProducts()
    setFormOpen(true)
  }

  const handleSubmit = async (payload: OrderPayload) => {
    if (editing) {
      await ordersService.update(editing.id, payload)
      toast.success('Pedido atualizado', '#' + editing.id + ' · ' + payload.customer_name)
    } else {
      const created = await ordersService.create(payload)
      toast.success('Pedido criado', '#' + created.id + ' · ' + payload.customer_name)
    }
    setFormOpen(false)
    await Promise.all([refresh(), refreshProducts()])
  }

  const changeStatus = async (order: Order, next: OrderStatus) => {
    setChangingId(order.id)
    try {
      await ordersService.updateStatus(order.id, next)
      toast.success('Status atualizado', '#' + order.id + ' · ' + ORDER_STATUS_LABELS[next])
      await Promise.all([refresh(), refreshProducts()])
    } catch (err) {
      toast.error('Não foi possível alterar o status', getFieldErrors<'items'>(err).items ?? getErrorMessage(err))
    } finally {
      setChangingId(null)
    }
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await ordersService.remove(deleting.id)
      toast.success('Pedido excluído', '#' + deleting.id)
      await refresh()
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
    } finally {
      setDeleting(null)
      setDeleteLoading(false)
    }
  }

  let content
  if (loading && orders.length === 0) {
    content = <LoadingState />
  } else if (error && orders.length === 0) {
    content = <ErrorState message={error} onRetry={() => void refresh()} />
  } else if (orders.length === 0) {
    content = (
      <EmptyState
        icon={<ClipboardList className="h-5 w-5" />}
        title={debouncedSearch ? 'Nenhum pedido encontrado.' : 'Nenhum pedido aqui.'}
        description={debouncedSearch ? 'Tente outro nome, telefone ou número.' : 'Quando um cliente pedir, registre o pedido com os produtos.'}
        action={
          !debouncedSearch && (
            <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
              Novo Pedido
            </Button>
          )
        }
      />
    )
  } else {
    content = (
      <ul className="divide-y divide-zinc-100 dark:divide-zinc-800">
        {orders.map((order) => (
          <OrderCard
            key={order.id}
            order={order}
            changingStatus={changingId === order.id}
            onStatusChange={(next) => void changeStatus(order, next)}
            onEdit={() => {
              setEditing(order)
              void refreshProducts()
              setFormOpen(true)
            }}
            onDelete={() => setDeleting(order)}
          />
        ))}
      </ul>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Pedidos"
        description="Pedidos dos clientes com os produtos, valores e prazo de entrega."
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Novo Pedido
          </Button>
        }
      />

      <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <Tabs ariaLabel="Situação dos pedidos" items={TABS} value={status} onChange={setStatus} />
        <SearchInput value={search} onChange={setSearch} placeholder="Buscar cliente, telefone ou nº..." className="lg:w-80" />
      </div>

      <section className="card overflow-hidden" aria-label="Pedidos">
        {content}
      </section>

      <OrderFormModal open={formOpen} order={editing} products={products} onClose={() => setFormOpen(false)} onSubmit={handleSubmit} />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir pedido?"
        description={
          deleting?.stock_deducted
            ? 'Este pedido já baixou o estoque. Cancele-o antes para devolver os brinquedos ao estoque.'
            : 'Essa ação não poderá ser desfeita.'
        }
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
