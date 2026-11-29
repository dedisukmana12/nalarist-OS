import type { ReactNode } from 'react'
import { AlertCircle, Printer } from 'lucide-react'
import { Badge, Button, Skeleton } from '../../components/ui/ui'

export const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'
export const inputClass = selectClass

export function FormField({ label, error, children, className = '' }: { label: string; error?: string; children: ReactNode; className?: string }) {
  return <label className={`block space-y-1 text-xs font-semibold ${className}`}><span>{label}</span>{children}{error && <span className="block text-[11px] font-normal text-red-600">{error}</span>}</label>
}
export function FormActions({ pending, onClose, submitLabel = 'Simpan' }: { pending: boolean; onClose: () => void; submitLabel?: string }) {
  return <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={onClose} disabled={pending}>Batal</Button><Button type="submit" disabled={pending}>{pending ? 'Memproses…' : submitLabel}</Button></div>
}
export function QueryState({ loading, error, onRetry }: { loading: boolean; error: unknown; onRetry: () => void }) {
  if (loading) return <div className="space-y-3"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error) return <div className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/30 dark:text-red-300"><div className="mb-2 flex items-center gap-2"><AlertCircle size={16} />{(error as Error).message}</div><Button size="sm" variant="outline" onClick={onRetry}>Coba Lagi</Button></div>
  return null
}
export function StatusBadge({ status }: { status: string }) {
  const tone = ['sah', 'lunas', 'disetujui', 'dibayar', 'disahkan'].includes(status) ? 'success' : ['void', 'ditolak'].includes(status) ? 'danger' : ['menunggu_verifikasi', 'menunggu', 'cicil', 'belum_bayar', 'draft'].includes(status) ? 'warning' : 'neutral'
  return <Badge tone={tone}>{status.replace(/_/g, ' ')}</Badge>
}
export function formatDate(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value.includes('T') ? value : value + 'T00:00:00')
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}
export function download(path: string): void { window.location.assign('/api/v1' + path) }
export function PrintButton({ targetId = 'keuangan-print', label = 'Cetak' }: { targetId?: string; label?: string }) {
  return <Button type="button" size="sm" variant="outline" onClick={() => window.print()}><Printer size={13} />{label}</Button>
}
export function Metric({ label, value, hint }: { label: string; value: ReactNode; hint?: string }) {
  return <div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div>{hint && <div className="mt-0.5 text-xs text-[var(--muted)]">{hint}</div>}</div>
}
