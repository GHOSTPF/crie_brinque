import { Search, X } from 'lucide-react'
import { Select } from '@/components/ui/Select'
import { Tabs } from '@/components/ui/Tabs'
import type { Material } from '@/types/material'
import type { ProjectFilters as Filters, ProjectStatusFilter } from '@/types/project'

export interface ProjectFiltersProps {
  filters: Filters
  materials: Material[]
  onChange: (filters: Filters) => void
}

const TABS: { value: ProjectStatusFilter; label: string }[] = [
  { value: 'active', label: 'Ativos' },
  { value: 'completed', label: 'Concluídos' },
]

export function ProjectFilters({ filters, materials, onChange }: ProjectFiltersProps) {
  const materialOptions = [
    { value: '', label: 'Todos os materiais' },
    ...materials.map((material) => ({ value: String(material.id), label: material.name })),
  ]

  return (
    <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <Tabs
        ariaLabel="Situação dos projetos"
        items={TABS}
        value={filters.status}
        onChange={(status) => onChange({ ...filters, status })}
      />

      <div className="flex flex-col gap-2 sm:flex-row">
        <div className="relative sm:w-72">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-zinc-400" aria-hidden="true" />
          <input
            type="search"
            value={filters.search}
            onChange={(event) => onChange({ ...filters, search: event.target.value })}
            placeholder="Buscar projeto..."
            aria-label="Buscar projeto"
            maxLength={100}
            className="input-base pl-9 pr-8 [&::-webkit-search-cancel-button]:hidden"
          />
          {filters.search && (
            <button
              type="button"
              onClick={() => onChange({ ...filters, search: '' })}
              className="focus-ring absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200"
              aria-label="Limpar busca"
            >
              <X className="h-3.5 w-3.5" />
            </button>
          )}
        </div>

        <div className="sm:w-52">
          <Select
            aria-label="Filtrar por material"
            options={materialOptions}
            value={filters.material ? String(filters.material) : ''}
            onChange={(event) =>
              onChange({ ...filters, material: event.target.value ? Number(event.target.value) : null })
            }
          />
        </div>
      </div>
    </div>
  )
}
