/** Envelope padrão dos API Resources do Laravel. */
export interface ApiResource<T> {
  data: T
}

export interface ApiMessage {
  message: string
}

/** Corpo de erro do Laravel (422 traz "errors" por campo). */
export interface ApiErrorBody {
  message?: string
  errors?: Record<string, string[]>
}

export type FieldErrors<K extends string = string> = Partial<Record<K, string>>
