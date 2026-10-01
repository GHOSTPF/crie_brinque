import { CheckCircle2, Info, X, XCircle } from 'lucide-react'
import type { ReactNode } from 'react'
import { createPortal } from 'react-dom'
import { useToast } from '@/hooks/useToast'
import { cn } from '@/lib/cn'
import type { ToastVariant } from '@/contexts/ToastContext'

const icons: Record<ToastVariant, ReactNode> = {
  success: <CheckCircle2 className="h-4 w-4 text-emerald-500" />,
  error: <XCircle className="h-4 w-4 text-red-500" />,
  info: <Info className="h-4 w-4 text-brand-500" />,
}

export function Toaster() {
  const { toasts, dismiss } = useToast()

  return createPortal(
    <div
      className="pointer-events-none fixed inset-x-0 top-0 z-[60] flex flex-col items-center gap-2 p-4 sm:inset-x-auto sm:right-0 sm:items-end"
      aria-live="polite"
      aria-atomic="false"
    >
      {toasts.map((toast) => (
        <div
          key={toast.id}
          role={toast.variant === 'error' ? 'alert' : 'status'}
          className={cn(
            'pointer-events-auto flex w-full max-w-sm animate-slide-in items-start gap-3 rounded-xl border bg-white p-3.5 shadow-overlay dark:bg-zinc-900',
            toast.variant === 'error' ? 'border-red-200 dark:border-red-500/30' : 'border-zinc-200 dark:border-zinc-800',
          )}
        >
          <span className="mt-0.5">{icons[toast.variant]}</span>
          <div className="min-w-0 flex-1">
            <p className="text-sm font-medium text-zinc-900 dark:text-zinc-100">{toast.title}</p>
            {toast.description && <p className="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{toast.description}</p>}
          </div>
          <button
            type="button"
            onClick={() => dismiss(toast.id)}
            className="focus-ring rounded p-0.5 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200"
            aria-label="Fechar notificação"
          >
            <X className="h-3.5 w-3.5" />
          </button>
        </div>
      ))}
    </div>,
    document.body,
  )
}
