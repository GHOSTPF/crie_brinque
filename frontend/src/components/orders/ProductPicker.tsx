import { useMemo, useState } from 'react'
import { Check, Plus } from 'lucide-react'
import { ProductPhoto } from '@/components/products/ProductPhoto'
import { SearchInput } from '@/components/ui/SearchInput'
import { cn } from '@/lib/cn'
import { formatCurrency, formatInteger } from '@/lib/format'
import type { PriceType } from '@/types/order'
import type { Product } from '@/types/product'
import { productPrice } from '@/lib/orderForm'

export interface ProductPickerProps {
  products: Product[]
  selectedIds: Set<number>
  priceType: PriceType
  onPick: (product: Product) => void
}

/** Grade de produtos ativos com foto para montar o pedido. */
export function ProductPicker({ products, selectedIds, priceType, onPick }: ProductPickerProps) {
  const [search, setSearch] = useState('')

  const visible = useMemo(() => {
    const term = search.trim().toLocaleLowerCase('pt-BR')
    return products.filter(
      (product) =>
        product.active &&
        (term === '' ||
          [product.name, product.sku, product.category].some((value) => value?.toLocaleLowerCase('pt-BR').includes(term))),
    )
  }, [products, search])

  return (
    <div className="space-y-3">
      <SearchInput value={search} onChange={setSearch} placeholder="Buscar produto para adicionar..." />
      {visible.length === 0 ? (
        <p className="rounded-lg border border-dashed border-zinc-200 py-6 text-center text-sm text-zinc-500 dark:border-zinc-800">
          {products.length === 0 ? 'Cadastre produtos para montar pedidos.' : 'Nenhum produto encontrado.'}
        </p>
      ) : (
        <div className="grid max-h-64 grid-cols-2 gap-2 overflow-y-auto p-0.5 sm:grid-cols-3">
          {visible.map((product) => {
            const selected = selectedIds.has(product.id)
            return (
              <button
                key={product.id}
                type="button"
                onClick={() => onPick(product)}
                className={cn(
                  'focus-ring group flex items-center gap-2.5 rounded-lg border p-2 text-left transition',
                  selected
                    ? 'border-brand-500 bg-brand-50/60 dark:border-brand-400 dark:bg-brand-500/10'
                    : 'border-zinc-200 hover:border-zinc-300 hover:bg-zinc-50 dark:border-zinc-800 dark:hover:border-zinc-700 dark:hover:bg-zinc-800/60',
                )}
                aria-pressed={selected}
              >
                <ProductPhoto src={product.photo_url} alt="" color={product.color} className="h-11 w-11 shrink-0 rounded-md" />
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{product.name}</span>
                  <span className="tabular block text-xs text-zinc-500">
                    {formatCurrency(productPrice(product, priceType))} · {formatInteger(product.stock_quantity)} un
                  </span>
                </span>
                <span
                  className={cn(
                    'flex h-6 w-6 shrink-0 items-center justify-center rounded-full',
                    selected ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-500 group-hover:bg-zinc-200 dark:bg-zinc-800',
                  )}
                >
                  {selected ? <Check className="h-3.5 w-3.5" /> : <Plus className="h-3.5 w-3.5" />}
                </span>
              </button>
            )
          })}
        </div>
      )}
    </div>
  )
}
