import { NavLink } from 'react-router-dom'
import { Boxes, ClipboardList, Disc3, LayoutDashboard, Layers, Layers3, Package, Printer, Settings2, ToyBrick, X } from 'lucide-react'
import type { ComponentType, SVGProps } from 'react'
import { cn } from '@/lib/cn'

interface NavItem {
  to: string
  label: string
  icon: ComponentType<SVGProps<SVGSVGElement>>
}

const NAV_ITEMS: NavItem[] = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/projetos', label: 'Projetos', icon: Boxes },
  { to: '/produtos', label: 'Produtos', icon: ToyBrick },
  { to: '/pedidos', label: 'Pedidos', icon: ClipboardList },
  { to: '/impressoes', label: 'Impressões e perdas', icon: Layers },
  { to: '/impressoras', label: 'Impressoras', icon: Printer },
  { to: '/estoque/brinquedos', label: 'Estoque de brinquedos', icon: Package },
  { to: '/estoque/filamentos', label: 'Estoque de filamento', icon: Disc3 },
  { to: '/materiais', label: 'Materiais', icon: Layers3 },
  { to: '/configuracoes', label: 'Configurações', icon: Settings2 },
]

export function Logo() {
  return (
    <div className="flex items-center gap-2.5">
      <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-white shadow-sm shadow-brand-600/30">
        <svg viewBox="0 0 24 24" className="h-[18px] w-[18px]" fill="none" aria-hidden="true">
          <path d="M12 3l7.5 4.25v8.5L12 20l-7.5-4.25v-8.5L12 3z" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round" />
          <path d="M4.5 7.25L12 11.5l7.5-4.25M12 11.5V20" stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round" />
        </svg>
      </div>
      <div className="leading-tight">
        <p className="text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">PrintCost 3D</p>
        <p className="text-[11px] text-zinc-500 dark:text-zinc-400">Custos & precificação</p>
      </div>
    </div>
  )
}

export interface SidebarProps {
  open: boolean
  onClose: () => void
}

/**
 * Fixa no desktop (lg+); no mobile/tablet vira um painel deslizante.
 */
export function Sidebar({ open, onClose }: SidebarProps) {
  return (
    <>
      {open && (
        <div
          className="fixed inset-0 z-40 animate-fade-in bg-zinc-950/40 backdrop-blur-[2px] lg:hidden"
          onClick={onClose}
          aria-hidden="true"
        />
      )}

      <aside
        className={cn(
          'fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-zinc-200 bg-white transition-transform duration-200 ease-out dark:border-zinc-800 dark:bg-zinc-950',
          'lg:z-30 lg:translate-x-0',
          open ? 'translate-x-0' : '-translate-x-full',
        )}
        aria-label="Navegação principal"
      >
        <div className="flex h-16 items-center justify-between px-5">
          <Logo />
          <button
            type="button"
            onClick={onClose}
            className="focus-ring rounded-md p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 lg:hidden dark:hover:bg-zinc-800"
            aria-label="Fechar menu"
          >
            <X className="h-4 w-4" />
          </button>
        </div>

        <nav className="flex-1 space-y-0.5 px-3 py-4">
          <p className="px-2.5 pb-2 text-[11px] font-medium uppercase tracking-wider text-zinc-400">Menu</p>
          {NAV_ITEMS.map(({ to, label, icon: Icon }) => (
            <NavLink
              key={to}
              to={to}
              onClick={onClose}
              className={({ isActive }) =>
                cn(
                  'focus-ring group flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors',
                  isActive
                    ? 'bg-zinc-100 text-zinc-900 dark:bg-zinc-800/80 dark:text-zinc-50'
                    : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-900 dark:hover:text-zinc-100',
                )
              }
            >
              {({ isActive }) => (
                <>
                  <Icon
                    className={cn(
                      'h-4 w-4 transition-colors',
                      isActive ? 'text-brand-600 dark:text-brand-400' : 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-300',
                    )}
                  />
                  {label}
                </>
              )}
            </NavLink>
          ))}
        </nav>

        <div className="m-3 rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">
          Os cálculos são feitos pelo servidor e refletem os parâmetros atuais.
        </div>
      </aside>
    </>
  )
}
