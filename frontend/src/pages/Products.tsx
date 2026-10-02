import { useState } from 'react'
import { Clock, Layers, Pencil, Plus, Puzzle, Ruler, ToyBrick, Trash2, Weight } from 'lucide-react'
import { ProductFormModal, type PhotoChange } from '@/components/products/ProductFormModal'
import { ProductPhoto } from '@/components/products/ProductPhoto'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { PageHeader } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { SearchInput } from '@/components/ui/SearchInput'
import { Select } from '@/components/ui/Select'
import { EmptyState, ErrorState, LoadingState } from '@/components/ui/States'
import { useDebounce } from '@/hooks/useDebounce'
import { useMaterials } from '@/hooks/useMaterials'
import { useProducts } from '@/hooks/useProducts'
import { useToast } from '@/hooks/useToast'
import { getErrorMessage } from '@/lib/errors'
import { formatCurrency, formatDimensions, formatDuration, formatInteger, formatWeight } from '@/lib/format'
import type { Product, ProductPayload } from '@/types/product'
import { productsService } from '@/services/products'

function Spec({ icon: Icon, children }: { icon: typeof Ruler; children: string }) {
  return (
    <span className="inline-flex items-center gap-1 text-xs text-zinc-500 dark:text-zinc-400">
      <Icon className="h-3.5 w-3.5 text-zinc-400" aria-hidden="true" />
      {children}
    </span>
  )
}

function ProductCard({ product, onEdit, onDelete }: { product: Product; onEdit: () => void; onDelete: () => void }) {
  const dimensions = formatDimensions(product.width_mm, product.height_mm, product.depth_mm)

  return (
    <article className="card group flex flex-col overflow-hidden">
      <button type="button" onClick={onEdit} className="focus-ring relative block text-left" aria-label={'Editar ' + product.name}>
        <ProductPhoto
          src={product.photo_url}
          alt={product.name}
          color={product.color}
          className="aspect-[4/3] w-full transition group-hover:opacity-95"
        />
        <div className="absolute left-3 top-3 flex flex-wrap gap-1.5">
          {!product.active && <Badge tone="neutral">Inativo</Badge>}
          {product.category && (
            <span className="rounded-full bg-white/90 px-2 py-0.5 text-xs font-medium text-zinc-700 shadow-sm backdrop-blur dark:bg-zinc-900/80 dark:text-zinc-200">
              {product.category}
            </span>
          )}
        </div>
      </button>

      <div className="flex flex-1 flex-col gap-3 p-4">
        <div className="min-w-0">
          <div className="flex items-start justify-between gap-2">
            <h3 className="truncate font-medium text-zinc-900 dark:text-zinc-100">{product.name}</h3>
            {product.color && (
              <span
                className="mt-1 h-3 w-3 shrink-0 rounded-full ring-1 ring-black/10 dark:ring-white/20"
                style={{ backgroundColor: product.color }}
                title={'Cor ' + product.color}
              />
            )}
          </div>
          <p className="mt-0.5 truncate text-xs text-zinc-500 dark:text-zinc-400">
            {[product.sku, product.material?.name, product.age_range ? 'Idade ' + product.age_range : null].filter(Boolean).join(' · ') || 'Sem código'}
          </p>
        </div>

        <div className="flex flex-wrap gap-x-3 gap-y-1">
          {dimensions && <Spec icon={Ruler}>{dimensions}</Spec>}
          <Spec icon={Weight}>{formatWeight(product.weight_grams)}</Spec>
          <Spec icon={Clock}>{formatDuration(product.print_time_minutes)}</Spec>
          <Spec icon={Puzzle}>{product.parts_count + (product.parts_count === 1 ? ' peça' : ' peças')}</Spec>
          {product.infill_percent !== null && <Spec icon={Layers}>{product.infill_percent + '% infill'}</Spec>}
        </div>

        <div className="mt-auto flex items-end justify-between gap-3 border-t border-zinc-100 pt-3 dark:border-zinc-800">
          <div>
            <p className="tabular text-base font-semibold text-zinc-900 dark:text-zinc-50">{formatCurrency(product.effective_retail_price)}</p>
            <p className="tabular text-xs text-zinc-500 dark:text-zinc-400">
              Atacado {formatCurrency(product.effective_wholesale_price)}
              {product.retail_price === null && ' · sugerido'}
            </p>
          </div>
          <Badge tone={product.stock_quantity === 0 ? 'red' : product.low_stock ? 'amber' : 'green'}>
            {formatInteger(product.stock_quantity)} em estoque
          </Badge>
        </div>

        <div className="-mx-1.5 -mb-1.5 flex gap-1">
          <Button variant="ghost" size="sm" icon={<Pencil className="h-3.5 w-3.5" />} onClick={onEdit}>
            Editar
          </Button>
          <Button
            variant="ghost"
            size="sm"
            className="hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10 dark:hover:text-red-400"
            icon={<Trash2 className="h-3.5 w-3.5" />}
            onClick={onDelete}
          >
            Excluir
          </Button>
        </div>
      </div>
    </article>
  )
}

export default function Products() {
  const [search, setSearch] = useState('')
  const [category, setCategory] = useState('')
  const debouncedSearch = useDebounce(search)
  const { products, categories, loading, error, refresh } = useProducts({ search: debouncedSearch, category })
  const { materials } = useMaterials()
  const toast = useToast()

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Product | null>(null)
  const [deleting, setDeleting] = useState<Product | null>(null)
  const [deleteLoading, setDeleteLoading] = useState(false)

  const openCreate = () => {
    setEditing(null)
    setFormOpen(true)
  }

  const handleSubmit = async (payload: ProductPayload, photo: PhotoChange) => {
    const saved = editing ? await productsService.update(editing.id, payload) : await productsService.create(payload)

    // A foto vai depois do produto: se falhar, o cadastro já está salvo.
    try {
      if (photo.type === 'replace') await productsService.uploadPhoto(saved.id, photo.file)
      if (photo.type === 'remove') await productsService.removePhoto(saved.id)
      toast.success(editing ? 'Produto atualizado' : 'Produto criado', payload.name)
    } catch (err) {
      toast.error('Produto salvo, mas a foto não foi atualizada', getErrorMessage(err))
    }

    setFormOpen(false)
    await refresh()
  }

  const confirmDelete = async () => {
    if (!deleting) return
    setDeleteLoading(true)
    try {
      await productsService.remove(deleting.id)
      toast.success('Produto excluído', deleting.name)
      await refresh()
    } catch (err) {
      toast.error('Não foi possível excluir', getErrorMessage(err))
    } finally {
      setDeleting(null)
      setDeleteLoading(false)
    }
  }

  const filtering = debouncedSearch !== '' || category !== ''

  let content
  if (loading && products.length === 0) {
    content = <section className="card"><LoadingState /></section>
  } else if (error && products.length === 0) {
    content = <section className="card"><ErrorState message={error} onRetry={() => void refresh()} /></section>
  } else if (products.length === 0) {
    content = (
      <section className="card">
        <EmptyState
          icon={<ToyBrick className="h-5 w-5" />}
          title={filtering ? 'Nenhum produto encontrado.' : 'Nenhum produto cadastrado.'}
          description={filtering ? 'Tente outra busca ou categoria.' : 'Cadastre seus brinquedos com foto, medidas e preço.'}
          action={
            !filtering && (
              <Button size="sm" icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
                Novo Produto
              </Button>
            )
          }
        />
      </section>
    )
  } else {
    content = (
      <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Produtos">
        {products.map((product) => (
          <ProductCard
            key={product.id}
            product={product}
            onEdit={() => {
              setEditing(product)
              setFormOpen(true)
            }}
            onDelete={() => setDeleting(product)}
          />
        ))}
      </section>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Produtos"
        description="Catálogo de brinquedos com especificações, fotos e preços."
        actions={
          <Button icon={<Plus className="h-4 w-4" />} onClick={openCreate}>
            Novo Produto
          </Button>
        }
      />

      <div className="flex flex-col gap-2 sm:flex-row">
        <SearchInput value={search} onChange={setSearch} placeholder="Buscar por nome, código ou categoria..." className="sm:w-80" />
        <div className="sm:w-52">
          <Select
            aria-label="Filtrar por categoria"
            options={[{ value: '', label: 'Todas as categorias' }, ...categories.map((c) => ({ value: c, label: c }))]}
            value={category}
            onChange={(event) => setCategory(event.target.value)}
          />
        </div>
      </div>

      {content}

      <ProductFormModal
        open={formOpen}
        product={editing}
        materials={materials}
        categories={categories}
        onClose={() => setFormOpen(false)}
        onSubmit={handleSubmit}
      />

      <ConfirmDialog
        open={deleting !== null}
        title="Excluir produto?"
        description={
          deleting && (deleting.order_items_count ?? 0) > 0
            ? 'Este produto aparece em pedidos e não poderá ser excluído. Considere desativá-lo.'
            : 'A foto e o histórico de estoque também serão removidos. Essa ação não poderá ser desfeita.'
        }
        loading={deleteLoading}
        onConfirm={confirmDelete}
        onCancel={() => !deleteLoading && setDeleting(null)}
      />
    </div>
  )
}
