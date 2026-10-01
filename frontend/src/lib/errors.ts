import { isAxiosError, isCancel } from 'axios'
import type { ApiErrorBody, FieldErrors } from '@/types/api'

/** Requisição cancelada (AbortController) — não deve exibir erro. */
export function isAbortError(error: unknown): boolean {
  return isCancel(error) || (error instanceof DOMException && error.name === 'AbortError')
}

/** Mensagem amigável para qualquer erro de requisição. */
export function getErrorMessage(error: unknown, fallback = 'Não foi possível concluir a operação.'): string {
  if (isAxiosError<ApiErrorBody>(error)) {
    if (!error.response) {
      return 'Não foi possível conectar ao servidor. Verifique se a API está em execução.'
    }

    const { status, data } = error.response

    if (status === 422) return data?.message ?? 'Verifique os campos destacados.'
    if (status === 401) return 'Sua sessão expirou. Faça login novamente.'
    if (status === 403) return data?.message ?? 'Você não tem permissão para esta ação.'
    if (status === 404) return data?.message ?? 'Registro não encontrado.'
    if (status === 429) return data?.message ?? 'Muitas tentativas. Aguarde um instante.'
    if (status >= 500) return 'Erro interno do servidor. Tente novamente em instantes.'

    return data?.message ?? fallback
  }

  if (error instanceof Error && error.message) return error.message

  return fallback
}

/** Primeira mensagem de cada campo retornado em um 422. */
export function getFieldErrors<K extends string = string>(error: unknown): FieldErrors<K> {
  if (!isAxiosError<ApiErrorBody>(error) || error.response?.status !== 422) {
    return {}
  }

  const errors = error.response.data?.errors ?? {}
  const result: Partial<Record<string, string>> = {}

  for (const [field, messages] of Object.entries(errors)) {
    if (messages.length > 0) result[field] = messages[0]
  }

  return result as FieldErrors<K>
}
