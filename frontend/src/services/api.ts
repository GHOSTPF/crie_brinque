import axios, { AxiosError, type AxiosInstance } from 'axios'

const TOKEN_KEY = 'printcost3d:token'

/**
 * Armazenamento do token Sanctum. Fica no localStorage para sobreviver a
 * recarregamentos; o token expira no servidor (SANCTUM_TOKEN_EXPIRATION) e é
 * revogado no logout.
 */
export const tokenStorage = {
  get(): string | null {
    try {
      return localStorage.getItem(TOKEN_KEY)
    } catch {
      return null
    }
  },
  set(token: string): void {
    try {
      localStorage.setItem(TOKEN_KEY, token)
    } catch {
      // Armazenamento indisponível (modo privado): a sessão dura até fechar a aba.
    }
  },
  clear(): void {
    try {
      localStorage.removeItem(TOKEN_KEY)
    } catch {
      // ignorado
    }
  },
}

type UnauthorizedListener = () => void
const unauthorizedListeners = new Set<UnauthorizedListener>()

/** Permite que o AuthContext reaja a um 401 vindo de qualquer requisição. */
export function onUnauthorized(listener: UnauthorizedListener): () => void {
  unauthorizedListeners.add(listener)
  return () => {
    unauthorizedListeners.delete(listener)
  }
}

export const api: AxiosInstance = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  timeout: 20000,
})

api.interceptors.request.use((config) => {
  const token = tokenStorage.get()
  if (token) {
    config.headers.set('Authorization', 'Bearer ' + token)
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    const isLoginRequest = error.config?.url?.endsWith('/login') ?? false

    if (error.response?.status === 401 && !isLoginRequest) {
      tokenStorage.clear()
      unauthorizedListeners.forEach((listener) => listener())
    }

    return Promise.reject(error)
  },
)
