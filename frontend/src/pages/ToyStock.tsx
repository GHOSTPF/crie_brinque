import { useMemo, useState } from 'react'
import { AlertTriangle, Boxes, Minus, PackageX, Plus, ToyBrick, Wallet } from 'lucide-react'
import { StatCard } from '@/components/dashboard/StatCard'
import { ProductPhoto } from '@/components/products/ProductPhoto'
import { ProductStockModal } from '@/components/stock/ProductStockModal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { SearchInput } from '@/components/ui/SearchInput'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { Tabs } from '@/components/ui/Tabs'
import { useDebounce } from '@/hooks/useDebounce'
import { useProducts } from '@/hooks/useProducts'
import { useToast } from '@/hooks/useToast'
import { formatCurrency, formatInteger } from '@/lib/format'
import type { Product } from '@/types/product'

type View = 'all' | 'low'

export default function ToyStock() {
  const [search, setSearch] = useState('')
  const [view, setView] = useState<View>('all')
  const debouncedSearch = useDebounce(search)
  const { products, loading, error, refresh } = useProducts({ search: debouncedSearch, low_stock: view === 'low' })
  const toast = useToast()

  const [adjusting, setAdjusting] = useState<{ product: Product; mode: 'in' | 'out' } | null>(null)

  const stats = useMemo(() => {
    let units = 0
    let value = 0
    let low = 0
    let out = 0
    for (const product of products) {
      units += product.stock_quantity
      value += product.stock_quantity * product.effective_retail_price
      if (product.stock_quantity === 0) out++
      else if (product.low_stock) low++
    }
    return { units, value, low, out }
  }, [products])

  let content
  if (loading && products.length === 0) {
    content = <LoadingState />
  } else if (error && products.length === 0) {
    content = <ErrorState message={error} onRetry={() => void refresh()} />
  } else if (products.length === 0) {
    content = (
      <EmptyState
        icon={<ToyBrick className="h-5 w-5" />}
        title={view === 'low' ? 'Nenhum produto com estoque baixo.' : 'Nenhum produto encontrado.'}
        description={view === 'low' ? 'Tudo acima do estoque mínimo.' : 'Cadastre produtos na página Produtos para controlar o estoque.'}
      />
    )
  } else {
    content = (
      <ul className="divide-y divide-zinc-100 dark:divide-zinc-800">
        {products.map((product) => (
          <li key={product.id} className="flex flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center sm:px-5">
            <div className="flex min-w-0 flex-1 items-center gap-3">
              <ProductPhoto src={product.photo_url} alt={product.name} color={product.color} className="h-12 w-12 shrink-0 rounded-lg" />
              <div className="min-w-0">
                <div className="flex items-center gap-2">
                  <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{product.name}</p>
                  {!product.active && <Badge tone="neutral">Inativo</Badge>}
                </div>
                <p className="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
                  {[product.sku, product.category].filter(Boolean).join(' · ') || 'Sem código'}
                  {product.min_stock > 0 && ' · mínimo ' + formatInteger(product.min_stock)}
                </p>
              </div>
            </div>

            <div className="flex items-center justify-between gap-4 sm:justify-end">
              <div className="flex items-center gap-3">
                <p className="tabular w-14 text-right text-lg font-semibold text-zinc-900 dark:text-zinc-50">{formatInteger(product.stock_quantity)}</p>
                <div className="w-24">
                  {product.stock_quantity === 0 ? (
                    <Badge tone="red">Esgotado</Badge>
                  ) : product.low_stock ? (
                    <Badge tone="amber">Baixo</Badge>
                  ) : (
                    <Badge tone="green">OK</Badge>
                  )}
                </div>
              </div>
              <div className="flex gap-1">
                <Button variant="secondary" size="sm" icon={<Plus className="h-3.5 w-3.5" />} onClick={() => setAdjusting({ product, mode: 'in' })}>
                  Entrada
                </Button>
                <Button
                  variant="secondary"
                  size="sm"
                  icon={<Minus className="h-3.5 w-3.5" />}
                  disabled={product.stock_quantity === 0}
                  onClick={() => setAdjusting({ product, mode: 'out' })}
                >
                  Saída
                </Button>
              </div>
            </div>
          </li>
        ))}
      </ul>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Estoque de brinquedos"
        description="Brinquedos prontos. Pedidos entregues dão baixa automaticamente."
      />

      <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <StatCard label="Unidades" value={formatInteger(stats.units)} icon={Boxes} accent="indigo" loading={loading && products.length === 0} />
        <StatCard label="Valor (varejo)" value={formatCurrency(stats.value)} icon={Wallet} accent="emerald" loading={loading && products.length === 0} />
        <StatCard label="Estoque baixo" value={formatInteger(stats.low)} icon={AlertTriangle} accent="amber" loading={loading && products.length === 0} />
        <StatCard label="Esgotados" value={formatInteger(stats.out)} icon={PackageX} accent="violet" loading={loading && products.length === 0} />
      </div>

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <Tabs
          ariaLabel="Filtro de estoque"
          items={[
            { value: 'all', label: 'Todos' },
            { value: 'low', label: 'Repor' },
          ]}
          value={view}
          onChange={setView}
        />
        <SearchInput value={search} onChange={setSearch} placeholder="Buscar produto..." className="sm:w-72" />
      </div>

      <section className="card overflow-hidden" aria-label="Estoque de brinquedos">
        {content}
      </section>

      <ProductStockModal
        product={adjusting?.product ?? null}
        initialMode={adjusting?.mode}
        onClose={() => setAdjusting(null)}
        onSaved={(updated) => {
          toast.success('Estoque atualizado', updated.name + ': ' + updated.stock_quantity + ' un')
          setAdjusting(null)
          void refresh()
        }}
      />
    </div>
  )
}
