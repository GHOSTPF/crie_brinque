import { createContext, useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { authService } from '@/services/auth'
import { onUnauthorized } from '@/services/api'
import type { LoginCredentials, User } from '@/types/user'

export type AuthStatus = 'checking' | 'authenticated' | 'guest'

export interface AuthContextValue {
  user: User | null
  status: AuthStatus
  login: (credentials: LoginCredentials) => Promise<void>
  logout: () => Promise<void>
}

export const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [status, setStatus] = useState<AuthStatus>(() => (authService.hasToken() ? 'checking' : 'guest'))

  // Valida o token salvo ao abrir a aplicação.
  useEffect(() => {
    if (!authService.hasToken()) return

    let active = true

    authService
      .me()
      .then((current) => {
        if (!active) return
        setUser(current)
        setStatus('authenticated')
      })
      .catch(() => {
        if (!active) return
        setUser(null)
        setStatus('guest')
      })

    return () => {
      active = false
    }
  }, [])

  // Qualquer 401 da API encerra a sessão local.
  useEffect(
    () =>
      onUnauthorized(() => {
        setUser(null)
        setStatus('guest')
      }),
    [],
  )

  const login = useCallback(async (credentials: LoginCredentials) => {
    const loggedUser = await authService.login(credentials)
    setUser(loggedUser)
    setStatus('authenticated')
  }, [])

  const logout = useCallback(async () => {
    try {
      await authService.logout()
    } finally {
      setUser(null)
      setStatus('guest')
    }
  }, [])

  const value = useMemo<AuthContextValue>(() => ({ user, status, login, logout }), [user, status, login, logout])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
