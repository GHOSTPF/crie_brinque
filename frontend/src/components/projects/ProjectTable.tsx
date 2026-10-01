import { Pencil, Trash2 } from 'lucide-react'
import { formatCurrency, formatDuration, formatInteger, formatWeight } from '@/lib/format'
import type { Project } from '@/types/project'
import { StatusBadge } from './StatusBadge'

export interface ProjectTableProps {
  projects: Project[]
  onEdit: (project: Project) => void
  onDelete: (project: Project) => void
  /** Esmaece a tabela enquanto uma nova consulta está em andamento. */
  refreshing?: boolean
}

function MaterialDot({ color }: { color: string | null | undefined }) {
  return (
    <span
      className="inline-block h-2 w-2 shrink-0 rounded-full ring-1 ring-black/5 dark:ring-white/10"
      style={{ backgroundColor: color ?? '#a1a1aa' }}
      aria-hidden="true"
    />
  )
}

function ProjectInfo({ project }: { project: Project }) {
  return (
    <span className="tabular text-zinc-500 dark:text-zinc-400">
      {formatWeight(project.weight_grams)} · {formatDuration(project.print_time_minutes)}
    </span>
  )
}

function RowActions({ project, onEdit, onDelete }: { project: Project; onEdit: ProjectTableProps['onEdit']; onDelete: ProjectTableProps['onDelete'] }) {
  return (
    <div className="flex items-center justify-end gap-1">
      <button
        type="button"
        onClick={() => onEdit(project)}
        className="focus-ring inline-flex items-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
        aria-label={'Editar ' + project.name}
      >
        <Pencil className="h-3.5 w-3.5" />
        <span>Editar</span>
      </button>
      <button
        type="button"
        onClick={() => onDelete(project)}
        className="focus-ring inline-flex items-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium text-zinc-600 transition hover:bg-red-50 hover:text-red-600 dark:text-zinc-400 dark:hover:bg-red-500/10 dark:hover:text-red-400"
        aria-label={'Excluir ' + project.name}
      >
        <Trash2 className="h-3.5 w-3.5" />
        <span>Excluir</span>
      </button>
    </div>
  )
}

export function ProjectTable({ projects, onEdit, onDelete, refreshing = false }: ProjectTableProps) {
  return (
    <div className={refreshing ? 'opacity-60 transition-opacity' : 'transition-opacity'} aria-busy={refreshing}>
      {/* Desktop / tablet largo */}
      <div className="hidden overflow-x-auto md:block">
        <table className="w-full text-left text-sm">
          <thead>
            <tr className="border-b border-zinc-100 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
              <th scope="col" className="px-5 py-3 font-medium">Projeto</th>
              <th scope="col" className="px-3 py-3 font-medium">Status</th>
              <th scope="col" className="px-3 py-3 font-medium">Informações</th>
              <th scope="col" className="px-3 py-3 text-right font-medium">Custo Final</th>
              <th scope="col" className="px-3 py-3 text-right font-medium">Atacado</th>
              <th scope="col" className="px-3 py-3 text-right font-medium">Varejo</th>
              <th scope="col" className="px-5 py-3 text-right font-medium">Ações</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-zinc-100 dark:divide-zinc-800/80">
            {projects.map((project) => (
              <tr key={project.id} className="group transition-colors hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                <td className="max-w-xs px-5 py-3.5">
                  <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{project.name}</p>
                  <p className="mt-0.5 flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                    <MaterialDot color={project.material?.color} />
                    {project.material?.name ?? '—'} · {formatInteger(project.quantity)} un.
                  </p>
                </td>
                <td className="px-3 py-3.5">
                  <StatusBadge status={project.status} />
                </td>
                <td className="whitespace-nowrap px-3 py-3.5">
                  <ProjectInfo project={project} />
                </td>
                <td className="tabular whitespace-nowrap px-3 py-3.5 text-right font-medium text-zinc-900 dark:text-zinc-100">
                  {formatCurrency(project.costs.final)}
                </td>
                <td className="tabular whitespace-nowrap px-3 py-3.5 text-right text-zinc-700 dark:text-zinc-300">
                  {formatCurrency(project.costs.wholesale)}
                </td>
                <td className="tabular whitespace-nowrap px-3 py-3.5 text-right font-medium text-emerald-700 dark:text-emerald-400">
                  {formatCurrency(project.costs.retail)}
                </td>
                <td className="px-5 py-3.5">
                  <RowActions project={project} onEdit={onEdit} onDelete={onDelete} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* Mobile: cartões */}
      <ul className="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        {projects.map((project) => (
          <li key={project.id} className="px-4 py-4">
            <div className="flex items-start justify-between gap-3">
              <div className="min-w-0">
                <p className="truncate font-medium text-zinc-900 dark:text-zinc-100">{project.name}</p>
                <p className="mt-0.5 flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400">
                  <MaterialDot color={project.material?.color} />
                  {project.material?.name ?? '—'} · {formatInteger(project.quantity)} un.
                </p>
              </div>
              <StatusBadge status={project.status} />
            </div>

            <p className="mt-2 text-xs">
              <ProjectInfo project={project} />
            </p>

            <dl className="mt-3 grid grid-cols-3 gap-2 rounded-lg bg-zinc-50 p-2.5 dark:bg-zinc-800/50">
              <div>
                <dt className="text-[11px] text-zinc-500 dark:text-zinc-400">Custo</dt>
                <dd className="tabular text-sm font-medium text-zinc-900 dark:text-zinc-100">{formatCurrency(project.costs.final)}</dd>
              </div>
              <div>
                <dt className="text-[11px] text-zinc-500 dark:text-zinc-400">Atacado</dt>
                <dd className="tabular text-sm text-zinc-700 dark:text-zinc-300">{formatCurrency(project.costs.wholesale)}</dd>
              </div>
              <div>
                <dt className="text-[11px] text-zinc-500 dark:text-zinc-400">Varejo</dt>
                <dd className="tabular text-sm font-medium text-emerald-700 dark:text-emerald-400">{formatCurrency(project.costs.retail)}</dd>
              </div>
            </dl>

            <div className="mt-2 -mr-2">
              <RowActions project={project} onEdit={onEdit} onDelete={onDelete} />
            </div>
          </li>
        ))}
      </ul>
    </div>
  )
}
