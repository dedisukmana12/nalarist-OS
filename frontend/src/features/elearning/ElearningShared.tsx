import type { ReactNode } from 'react'
import { AlertCircle } from 'lucide-react'

export const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'
export const inputClass = selectClass
export const dayNames = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']

export function FormField({ label, error, children, className = '' }: { label: string; error?: string; children: ReactNode; className?: string }) {
  return <label className={`block space-y-1 text-xs font-semibold ${className}`}>
    <span>{label}</span>
    {children}
    {error && <span className="block text-[11px] font-normal text-red-600">{error}</span>}
  </label>
}

export function FormActions({ pending, onClose, submitLabel = 'Simpan' }: { pending: boolean; onClose: () => void; submitLabel?: string }) {
  return <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
    <button type="button" onClick={onClose} disabled={pending} className="cursor-pointer rounded-lg border border-[var(--border)] px-4 py-2 text-sm font-semibold disabled:opacity-50">Batal</button>
    <button type="submit" disabled={pending} className="cursor-pointer rounded-lg bg-teal-nos px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{pending ? 'Memproses…' : submitLabel}</button>
  </div>
}

export function QueryError({ error }: { error: unknown }) {
  if (!error) return null
  return <div className="mb-3 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300">
    <AlertCircle size={16} className="mt-0.5 shrink-0" />{(error as Error).message}
  </div>
}

export function formatDate(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value.replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

export function formatDateTime(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value.replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}

export function uniqueById<T extends { id: number; nama?: string }>(rows: T[]): T[] {
  return Array.from(new Map(rows.map((row) => [row.id, row])).values())
}
