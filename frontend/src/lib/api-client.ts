import type { ApiFailure, ApiSuccess } from '../types/api'

let csrfToken = ''

function readCsrfCookie(): string {
  const m = document.cookie.match(/(?:^|;\s*)nos_csrf_cookie=([^;]+)/)
  return m ? decodeURIComponent(m[1]) : ''
}

export function getCsrfToken(): string {
  return readCsrfCookie() || csrfToken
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

export async function apiFetch<T>(path: string, init: { method?: string; body?: unknown; redirectOnUnauthorized?: boolean } = {}): Promise<ApiSuccess<T>> {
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

  // Always extract CSRF token from response, even on error
  if (json && 'meta' in json && json.meta?.csrf_token) csrfToken = json.meta.csrf_token

  if (res.status === 401 && init.redirectOnUnauthorized !== false) {
    window.location.href = '/auth'
    throw new ApiError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.')
  }
  if (!res.ok || !json || json.success === false) {
    const f = json as ApiFailure | null
    throw new ApiError(res.status, f?.code ?? 'HTTP_ERROR', f?.message ?? 'Terjadi kesalahan pada server.', f?.errors)
  }
  return json as ApiSuccess<T>
}

export async function publicApiFetch<T>(path: string, init: { method?: string; body?: unknown } = {}): Promise<ApiSuccess<T>> {
  // For public endpoints, pass redirectOnUnauthorized: false to prevent redirects on 401
  try {
    return await apiFetch<T>(path, { ...init, redirectOnUnauthorized: false })
  } catch (err) {
    if (err instanceof ApiError && err.status === 401) {
      // Even on 401, don't redirect - just re-throw so caller handles it
      throw err
    }
    throw err
  }
}

export async function publicApiUpload<T>(path: string, formData: FormData): Promise<ApiSuccess<T>> {
  return apiUpload<T>(path, formData, 'POST', false)
}

export async function apiDownload(path: string, fallbackFilename = 'download'): Promise<void> {
  const res = await fetch('/api/v1' + path, { credentials: 'include', headers: { Accept: '*/*' } })
  if (!res.ok) {
    let message = 'Unduhan gagal diproses.'
    try {
      const json = await res.json() as ApiFailure
      if (json?.message) message = json.message
    } catch { /* binary or non-JSON error */ }
    throw new ApiError(res.status, 'DOWNLOAD_FAILED', message)
  }
  const blob = await res.blob()
  const disposition = res.headers.get('Content-Disposition') ?? ''
  const match = disposition.match(/filename="?([^";]+)"?/i)
  const filename = match?.[1] || fallbackFilename
  const url = URL.createObjectURL(blob)
  const anchor = document.createElement('a')
  anchor.href = url
  anchor.download = filename
  document.body.appendChild(anchor)
  anchor.click()
  anchor.remove()
  URL.revokeObjectURL(url)
}

export async function apiUpload<T>(path: string, formData: FormData, method = 'POST', redirectOnUnauthorized = true): Promise<ApiSuccess<T>> {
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

  if (res.status === 401 && redirectOnUnauthorized) {
    window.location.href = '/auth'
    throw new ApiError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.')
  }
  if (!res.ok || !json || json.success === false) {
    const f = json as ApiFailure | null
    throw new ApiError(res.status, f?.code ?? 'HTTP_ERROR', f?.message ?? 'Terjadi kesalahan pada server.', f?.errors)
  }
  return json as ApiSuccess<T>
}
