import type { ReactNode } from 'react'
import { AlertCircle, RefreshCw } from 'lucide-react'
import { Button, Card, Skeleton } from '../../components/ui/ui'

export function PortalLoading({ rows = 3 }: { rows?: number }) {
  return <div className="space-y-3">{Array.from({ length: rows }, (_, index) => <Skeleton key={index} className="h-24 w-full" />)}</div>
}

export function PortalError({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return <Card className="mx-auto mt-8 max-w-lg p-6 text-center"><AlertCircle className="mx-auto mb-3 text-red-500" size={30} /><div className="font-bold text-red-600">Data belum dapat dimuat</div><p className="mt-2 text-sm text-[var(--muted)]">{message}</p>{onRetry && <Button className="mt-4" variant="outline" onClick={onRetry}><RefreshCw size={14} /> Coba Lagi</Button>}</Card>
}

export function StatCard({ label, value, hint, icon }: { label: string; value: ReactNode; hint?: string; icon?: ReactNode }) {
  return <Card className="p-4"><div className="flex items-start justify-between gap-2"><div><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div>{hint && <div className="mt-1 text-[11px] text-[var(--muted)]">{hint}</div>}</div>{icon && <div className="rounded-xl bg-teal-nos/10 p-2 text-teal-nos">{icon}</div>}</div></Card>
}

export function SectionTitle({ title, description, action }: { title: string; description?: string; action?: ReactNode }) {
  return <div className="mb-3 flex flex-wrap items-end justify-between gap-2"><div><h2 className="text-base font-extrabold">{title}</h2>{description && <p className="text-xs text-[var(--muted)]">{description}</p>}</div>{action}</div>
}

export function formatDate(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value.includes('T') ? value : value.replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(date)
}

export function formatDateTime(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value.includes('T') ? value : value.replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date)
}

export function formatRupiah(value: number | string | null | undefined): string {
  return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value ?? 0))
}

export function textValue(value: unknown): string {
  return value === null || value === undefined || value === '' ? '-' : String(value)
}
