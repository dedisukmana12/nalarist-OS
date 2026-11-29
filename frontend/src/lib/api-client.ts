import type { ApiFailure, ApiSuccess } from '../types/api'

let csrfToken = ''

function readCsrfCookie(): string {
  const m = document.cookie.match(/(?:^|;\s*)nos_csrf_cookie=([^;]+)/)
  return m ? decodeURIComponent(m[1]) : ''
}

export class ApiError extends Error {
  status: number
  code: string
  errors?: Record<string, string[]>
  constructor(status: number, code: string, message: string, errors?: Record<string, string[]>) {
    super(message)
    this.status = status
    this.code = code
    this.errors = errors
  }
}

export async function apiFetch<T>(path: string, init: { method?: string; body?: unknown } = {}): Promise<ApiSuccess<T>> {
  const method = init.method ?? 'GET'
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (method !== 'GET') {
    headers['Content-Type'] = 'application/json'
    headers['X-CSRF-TOKEN'] = readCsrfCookie() || csrfToken
  }
  const res = await fetch('/api/v1' + path, {
    method,
    credentials: 'include',
    headers,
    body: init.body !== undefined ? JSON.stringify(init.body) : undefined,
  })
  let json: ApiSuccess<T> | ApiFailure | null = null
  try { json = await res.json() } catch { /* non-JSON */ }

  if (json && 'meta' in json && json.meta?.csrf_token) csrfToken = json.meta.csrf_token

  if (res.status === 401) {
    window.location.href = '/auth'
    throw new ApiError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.')
  }
  if (!res.ok || !json || json.success === false) {
    const f = json as ApiFailure | null
    throw new ApiError(res.status, f?.code ?? 'HTTP_ERROR', f?.message ?? 'Terjadi kesalahan pada server.', f?.errors)
  }
  return json as ApiSuccess<T>
}

export async function apiUpload<T>(path: string, formData: FormData, method = 'POST'): Promise<ApiSuccess<T>> {
  const normalizedMethod = method.toUpperCase()
  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-CSRF-TOKEN': readCsrfCookie() || csrfToken,
  }

  const res = await fetch('/api/v1' + path, {
    method: normalizedMethod,
    credentials: 'include',
    headers,
    body: formData,
  })

  let json: ApiSuccess<T> | ApiFailure | null = null
  try { json = await res.json() } catch { /* non-JSON */ }

  if (json && 'meta' in json && json.meta?.csrf_token) csrfToken = json.meta.csrf_token

  if (res.status === 401) {
    window.location.href = '/auth'
    throw new ApiError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.')
  }
  if (!res.ok || !json || json.success === false) {
    const f = json as ApiFailure | null
    throw new ApiError(res.status, f?.code ?? 'HTTP_ERROR', f?.message ?? 'Terjadi kesalahan pada server.', f?.errors)
  }
  return json as ApiSuccess<T>
}
