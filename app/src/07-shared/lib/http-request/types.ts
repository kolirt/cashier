type Method = 'get' | 'delete' | 'head' | 'options' | 'post' | 'put' | 'patch'

type NotificationType = 'success' | 'error'

interface ValidationFormSink {
  addError: (fieldPath: string, message: string) => void
}

type Options = {
  baseURL?: string
  headers?: Record<string, string>
  withCredentials?: boolean
  asJson?: boolean
  timeout?: number
  signal?: AbortSignal
  form?: ValidationFormSink
  onNotification?: (type: NotificationType, message: string | string[]) => void
  onValidationError?: (errors: Record<string, string[]>) => void
  allowAbort?: boolean
}

type HttpRequestErrorInit = {
  status: number
  body: unknown
  url: string
  method: Method
  message?: string
  cause?: unknown
}

class HttpRequestError extends Error {
  readonly status: number
  readonly body: unknown
  readonly url: string
  readonly method: Method
  readonly reason?: unknown

  constructor(init: HttpRequestErrorInit) {
    super(init.message ?? `HTTP ${init.status} ${init.method.toUpperCase()} ${init.url}`)
    this.name = 'HttpRequestError'
    this.status = init.status
    this.body = init.body
    this.url = init.url
    this.method = init.method
    this.reason = init.cause
  }
}

export { HttpRequestError, type Method, type NotificationType, type Options, type ValidationFormSink }
