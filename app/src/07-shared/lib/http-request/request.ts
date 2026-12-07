import { HttpAbortError } from './HttpAbortError'
import { HttpRequestError, type Method, type Options } from './types'
import { getUnauthorizedHandler } from './useHttpRequest'
import { prepareParams, toFormData, unrefs } from './utils'

const BASE_URL = import.meta.env.VITE_API_URL ?? ''
const DEFAULT_TIMEOUT_MS = 15_000
const CSRF_HEADER = 'X-CSRF-TOKEN'
const CSRF_ENDPOINT = '/api/csrf'
const TUNNELED_METHODS: Method[] = ['delete', 'put', 'patch']

// ── CSRF (merged into http-request — no separate module, avoids a circular import) ──
let _csrfToken: string | null = null
let _csrfInflight: Promise<void> | null = null

async function _fetchCsrfToken(): Promise<string | null> {
  const response = await fetch(`${BASE_URL}${CSRF_ENDPOINT}`, {
    method: 'GET',
    credentials: 'include',
    headers: { Accept: 'application/json' }
  })
  if (!response.ok) return null

  const body = (await response.json().catch(() => null)) as { result?: { csrfToken?: string } } | null
  return body?.result?.csrfToken ?? null
}

function ensureCsrf(): Promise<void> {
  if (_csrfToken) return Promise.resolve()
  if (_csrfInflight) return _csrfInflight
  _csrfInflight = _fetchCsrfToken()
    .then((next) => {
      _csrfToken = next
    })
    .finally(() => {
      _csrfInflight = null
    })
  return _csrfInflight
}

function invalidateCsrf(): void {
  _csrfToken = null
  _csrfInflight = null
}

function csrfHeader(): Record<string, string> | null {
  return _csrfToken ? { [CSRF_HEADER]: _csrfToken } : null
}

// ── core request ──────────────────────────────────────────────────────────────
async function request<T = unknown>(
  method: Method,
  url: string,
  data: Record<string, any> = {},
  options: Options = {}
): Promise<T> {
  const baseURL = options.baseURL ?? BASE_URL
  const fullUrl = buildUrl(baseURL, url, method === 'get' ? prepareParams(unrefs(data)) : null)
  const isMutating = method !== 'get' && method !== 'head' && method !== 'options'
  // Method tunneling (`_method` over POST) exists for multipart bodies only — PHP cannot
  // parse multipart on PUT/PATCH. JSON bodies go with the REAL method: Laravel parses JSON
  // on any verb and ignores `_method` inside a JSON body (it only reads POST params).
  const isTunneled = TUNNELED_METHODS.includes(method) && !options.asJson
  const transportMethod = isTunneled ? 'POST' : method.toUpperCase()

  async function send(): Promise<Response> {
    const controller = new AbortController()
    const timeoutId = setTimeout(() => controller.abort(), options.timeout ?? DEFAULT_TIMEOUT_MS)
    if (options.signal) options.signal.addEventListener('abort', () => controller.abort(), { once: true })

    const init: RequestInit = {
      method: transportMethod,
      headers: { Accept: 'application/json', ...(options.headers ?? {}) },
      credentials: options.withCredentials === false ? 'same-origin' : 'include',
      signal: controller.signal
    }

    if (isMutating) {
      await ensureCsrf()
      const header = csrfHeader()
      if (header) init.headers = { ...(init.headers as Record<string, string>), ...header }
    }

    if (method !== 'get' && method !== 'head') {
      const payload = unrefs(data)
      if (isTunneled) payload._method = method

      if (options.asJson) {
        init.body = JSON.stringify(prepareParams(payload))
        init.headers = { ...(init.headers as Record<string, string>), 'Content-Type': 'application/json' }
      } else {
        init.body = toFormData(payload)
        // Browser sets the multipart boundary — never set Content-Type manually.
      }
    }

    try {
      return await fetch(fullUrl, init)
    } finally {
      clearTimeout(timeoutId)
    }
  }

  let response: Response
  try {
    response = await send()

    // CSRF expired (419) on a mutating request → refresh token and retry once.
    if (response.status === 419 && isMutating) {
      invalidateCsrf()
      await ensureCsrf()
      response = await send()
    }
  } catch (e) {
    const isTimeout = e instanceof DOMException && e.name === 'AbortError'
    throw new HttpRequestError({
      status: 0,
      body: isTimeout ? 'Request timed out' : 'Network error',
      url: fullUrl,
      method,
      message: isTimeout ? 'Request timed out' : (e as Error).message,
      cause: e
    })
  }

  const body = await parseBody(response)

  if (!response.ok) {
    if (response.status === 401) getUnauthorizedHandler()?.()

    fireValidationError(body, options)
    fireNotification(body, 'error', options)

    if (response.status === 404 && options.allowAbort !== false) {
      throw new HttpAbortError(404)
    }

    throw new HttpRequestError({
      status: response.status,
      body,
      url: fullUrl,
      method,
      message:
        typeof body === 'object' && body !== null && 'message' in body && typeof (body as any).message === 'string'
          ? (body as any).message
          : `HTTP ${response.status}`
    })
  }

  fireNotification(body, 'success', options)

  return body as T
}

function buildUrl(baseURL: string, url: string, params: Record<string, any> | null): string {
  const isAbsolute = /^https?:\/\//i.test(url)
  const joined = isAbsolute ? url : `${baseURL.replace(/\/$/, '')}${url.startsWith('/') ? '' : '/'}${url}`

  if (!params) return joined

  const search = new URLSearchParams()
  // Booleans go as 1/0 — Laravel's `boolean` rule rejects the strings 'true'/'false'.
  const toQueryValue = (value: unknown): string => (typeof value === 'boolean' ? (value ? '1' : '0') : String(value))
  Object.entries(params).forEach(([key, value]) => {
    if (value === undefined || value === null) return
    if (Array.isArray(value)) {
      value.forEach((v) => search.append(`${key}[]`, toQueryValue(v)))
    } else {
      search.append(key, toQueryValue(value))
    }
  })

  const qs = search.toString()
  if (!qs) return joined
  return `${joined}${joined.includes('?') ? '&' : '?'}${qs}`
}

async function parseBody(response: Response): Promise<unknown> {
  if (response.status === 204) return null
  const contentType = response.headers.get('Content-Type') ?? ''
  if (contentType.includes('application/json')) {
    try {
      return await response.json()
    } catch {
      return null
    }
  }
  try {
    return await response.text()
  } catch {
    return null
  }
}

function fireNotification(body: unknown, type: 'success' | 'error', options: Options): void {
  if (!options.onNotification) return
  if (typeof body !== 'object' || body === null) return
  const description = (body as { description?: unknown }).description
  if (typeof description === 'string' || Array.isArray(description)) {
    options.onNotification(type, description as string | string[])
  }
}

function fireValidationError(body: unknown, options: Options): void {
  if (typeof body !== 'object' || body === null) return
  const errors = (body as { errors?: unknown }).errors
  if (!errors || typeof errors !== 'object' || Array.isArray(errors)) return

  const typed = errors as Record<string, string[]>
  options.onValidationError?.(typed)

  if (options.form) {
    for (const [field, messages] of Object.entries(typed)) {
      if (!Array.isArray(messages)) continue
      for (const message of messages) {
        if (typeof message === 'string') options.form.addError(field, message)
      }
    }
  }
}

export { request, ensureCsrf, invalidateCsrf }
