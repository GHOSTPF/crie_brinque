import { useState, type FormEvent } from 'react'
import { Navigate, useLocation, useNavigate } from 'react-router-dom'
import { Lock, Mail } from 'lucide-react'
import { Logo } from '@/components/layout/Sidebar'
import { Button } from '@/components/ui/Button'
import { Field } from '@/components/ui/Field'
import { Input } from '@/components/ui/Input'
import { useAuth } from '@/hooks/useAuth'
import { getErrorMessage, getFieldErrors } from '@/lib/errors'
import type { FieldErrors } from '@/types/api'

type LoginField = 'email' | 'password'

interface LocationState {
  from?: { pathname: string }
}

export default function Login() {
  const { status, login } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [errors, setErrors] = useState<FieldErrors<LoginField>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  const redirectTo = (location.state as LocationState | null)?.from?.pathname ?? '/dashboard'

  if (status === 'authenticated') {
    return <Navigate to={redirectTo} replace />
  }

  const validate = (): boolean => {
    const next: FieldErrors<LoginField> = {}
    if (!email.trim()) next.email = 'Informe o e-mail.'
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) next.email = 'Informe um e-mail válido.'
    if (!password) next.password = 'Informe a senha.'
    setErrors(next)
    return Object.keys(next).length === 0
  }

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault()
    setFormError(null)
    if (!validate()) return

    setSubmitting(true)
    try {
      await login({ email: email.trim(), password })
      navigate(redirectTo, { replace: true })
    } catch (error) {
      const fieldErrors = getFieldErrors<LoginField>(error)
      if (fieldErrors.email && !fieldErrors.password) {
        // Credenciais inválidas: mensagem geral, sem indicar qual campo.
        setFormError(fieldErrors.email)
        setErrors({})
      } else {
        setErrors(fieldErrors)
        setFormError(Object.keys(fieldErrors).length > 0 ? null : getErrorMessage(error))
      }
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-12">
      <div
        className="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60%_50%_at_50%_0%,rgba(99,102,241,0.12),transparent)] dark:bg-[radial-gradient(60%_50%_at_50%_0%,rgba(99,102,241,0.18),transparent)]"
        aria-hidden="true"
      />

      <div className="w-full max-w-sm">
        <div className="mb-8 flex justify-center">
          <Logo />
        </div>

        <div className="card p-6 sm:p-8">
          <div className="mb-6">
            <h1 className="text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Entrar na sua conta</h1>
            <p className="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Gerencie custos e preços das suas impressões.</p>
          </div>

          <form onSubmit={handleSubmit} noValidate className="space-y-4">
            {formError && (
              <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300" role="alert">
                {formError}
              </div>
            )}

            <Field label="E-mail" htmlFor="email" error={errors.email}>
              <Input
                id="email"
                type="email"
                autoComplete="email"
                value={email}
                onChange={(event) => setEmail(event.target.value)}
                invalid={!!errors.email}
                leading={<Mail className="h-4 w-4" />}
                placeholder="voce@empresa.com"
                autoFocus
              />
            </Field>

            <Field label="Senha" htmlFor="password" error={errors.password}>
              <Input
                id="password"
                type="password"
                autoComplete="current-password"
                value={password}
                onChange={(event) => setPassword(event.target.value)}
                invalid={!!errors.password}
                leading={<Lock className="h-4 w-4" />}
                placeholder="••••••••"
              />
            </Field>

            <Button type="submit" className="w-full" loading={submitting}>
              Entrar
            </Button>
          </form>
        </div>

        <p className="mt-6 text-center text-xs text-zinc-400">PrintCost 3D · gestão de impressão 3D</p>
      </div>
    </div>
  )
}
