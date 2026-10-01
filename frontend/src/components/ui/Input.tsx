import { forwardRef, type InputHTMLAttributes, type ReactNode } from 'react'
import { cn } from '@/lib/cn'

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  invalid?: boolean
  /** Conteúdo exibido à esquerda (ex.: "R$" ou ícone). */
  leading?: ReactNode
  /** Conteúdo exibido à direita (ex.: "g", "%"). */
  trailing?: ReactNode
}

export const Input = forwardRef<HTMLInputElement, InputProps>(function Input(
  { invalid, leading, trailing, className, id, ...props },
  ref,
) {
  const input = (
    <input
      ref={ref}
      id={id}
      aria-invalid={invalid || undefined}
      aria-describedby={invalid && id ? id + '-error' : undefined}
      className={cn(
        'input-base',
        invalid && 'input-error',
        leading ? 'pl-9' : undefined,
        trailing ? 'pr-12' : undefined,
        className,
      )}
      {...props}
    />
  )

  if (!leading && !trailing) return input

  return (
    <div className="relative">
      {leading && (
        <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-zinc-400">
          {leading}
        </span>
      )}
      {input}
      {trailing && (
        <span className="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs font-medium text-zinc-400">
          {trailing}
        </span>
      )}
    </div>
  )
})
