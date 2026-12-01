import { useEffect, useState, type ReactNode } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Search, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { ApiMeta } from '../../types/api'
import { Button, Skeleton } from '../../components/ui/ui'
import { DataTable, type PaginationState } from '../../components/ui/DataTable'
import type { Paginated } from './types'

export const inputClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'
export const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

export function useMasterList<T>(path: string, params: Record<string, string | number>, enabled = true) {
  const query = new URLSearchParams()
  Object.entries(params).forEach(([key, value]) => { if (value !== '' && value !== 0) query.set(key, String(value)) })
  const qs = query.toString()
  return useQuery({
    queryKey: ['master-list', path, qs],
    queryFn: async () => (await apiFetch<Paginated<T>>(`${path}${qs ? `?${qs}` : ''}`)),
    enabled,
  })
}

export function useDebounced(value: string) {
  const [debounced, setDebounced] = useState(value)
  useEffect(() => {
    const timer = window.setTimeout(() => setDebounced(value), 300)
    return () => window.clearTimeout(timer)
  }, [value])
  return debounced
}

export function invalidateMaster(qc: ReturnType<typeof useQueryClient>) {
  qc.invalidateQueries({ queryKey: ['master-list'] })
  qc.invalidateQueries({ queryKey: ['master-stats'] })
  qc.invalidateQueries({ queryKey: ['master-refs'] })
  qc.invalidateQueries({ queryKey: ['master-detail'] })
  qc.invalidateQueries({ queryKey: ['master-class-members'] })
  qc.invalidateQueries({ queryKey: ['bootstrap'] })
}

export function MasterControls({ search, onSearch, perPage, onPerPage, onRefresh, loading, children }: {
  search: string; onSearch: (value: string) => void; perPage: number; onPerPage: (value: number) => void
  onRefresh: () => void; loading?: boolean; children?: ReactNode
}) {
  return <div className="flex flex-wrap items-center gap-2 border-b border-[var(--border)] p-3">
    <div className="relative min-w-[220px] flex-1"><Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
      <input value={search} onChange={(event) => onSearch(event.target.value)} className={`${inputClass} pl-8`} placeholder="Cari data…" aria-label="Cari data master" />
    </div>
    {children}
    <select value={perPage} onChange={(event) => onPerPage(Number(event.target.value))} className={`${selectClass} w-auto`} aria-label="Baris per halaman">
      {[10, 20, 50, 100].map((value) => <option key={value} value={value}>{value} / hal</option>)}
    </select>
    <Button size="sm" variant="outline" onClick={onRefresh} disabled={loading}><RefreshCw size={13} className={loading ? 'animate-spin' : ''} /> Muat ulang</Button>
  </div>
}

export function FormField({ label, error, children, className = '' }: { label: string; error?: string; children: ReactNode; className?: string }) {
  return <label className={`block space-y-1 text-xs font-bold ${className}`}><span>{label}</span>{children}{error && <p className="font-normal text-red-600">{error}</p>}</label>
}

export function FormActions({ pending, onClose, saveLabel = 'Simpan' }: { pending: boolean; onClose: () => void; saveLabel?: string }) {
  return <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={onClose}>Batal</Button><Button type="submit" disabled={pending}>{pending ? 'Menyimpan…' : saveLabel}</Button></div>
}

export function TableState({ loading, error, rows }: { loading: boolean; error: unknown; rows: unknown[] }) {
  if (loading) return <div className="space-y-2 p-4"><Skeleton className="h-9" /><Skeleton className="h-9" /><Skeleton className="h-9" /></div>
  if (error) return <div className="p-6 text-center text-sm text-red-600">{(error as Error).message}</div>
  if (rows.length === 0) return <div className="p-8 text-center text-sm text-[var(--muted)]">Tidak ada data yang cocok dengan filter.</div>
  return null
}

export function buildPagination(meta: ApiMeta | undefined, page: number, onPageChange: (page: number) => void, disabled?: boolean): PaginationState {
  return { page, totalPages: meta?.total_pages ?? 1, total: meta?.total, perPage: meta?.per_page, onPageChange, disabled }
}

export function ApiRowError({ error }: { error: unknown }) {
  if (!error) return null
  const apiError = error as Error & { errors?: Record<string, string[]> }
  const fieldErrors = apiError.errors ? Object.values(apiError.errors).flat() : []
  return <div className="rounded-lg border border-red-200 bg-red-50 p-2 text-xs text-red-700 dark:border-red-900 dark:bg-red-950/30">{apiError.message}{fieldErrors.length > 0 && <ul className="mt-1 list-disc pl-4">{fieldErrors.map((message, index) => <li key={index}>{message}</li>)}</ul>}</div>
}

export function MasterDataTable<T>({ rows, columns, getRowKey, pagination, emptyTitle }: {
  rows: T[]; columns: Parameters<typeof DataTable<T>>[0]['columns']; getRowKey: (row: T) => React.Key
  pagination: PaginationState; emptyTitle: string
}) {
  return <DataTable<T> rows={rows} columns={columns} getRowKey={getRowKey} pagination={pagination} emptyTitle={emptyTitle} />
}
