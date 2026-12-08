import type { UseFormRegister } from 'react-hook-form'
import { Badge } from '../../components/ui/ui'
import { sanitizeHtml } from '../../lib/sanitize'

export function SafeHtml({ html, className = '' }: { html: string; className?: string }) {
  return <div className={className} dangerouslySetInnerHTML={{ __html: sanitizeHtml(html) }} />
}

export function Honeypot({ register }: { register: UseFormRegister<any> }) {
  return <div className="hidden" aria-hidden="true"><input type="text" tabIndex={-1} autoComplete="off" {...register('website')} /></div>
}

export function formatDate(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(date)
}

export function formatRupiah(value: number): string {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value)
}

export function PublicStatus({ value }: { value: string }) {
  const tone = ['lulus', 'lunas', 'valid', 'selesai', 'approved', 'terbit', 'aktif'].includes(value)
    ? 'success'
    : ['tidak_lulus', 'tidak_valid', 'rejected', 'ditolak'].includes(value)
      ? 'danger'
      : ['proses', 'menunggu', 'menunggu_verifikasi', 'pending', 'draft', 'cadangan', 'ragu'].includes(value)
        ? 'warning'
        : 'neutral'
  return <Badge tone={tone}>{value.replace(/_/g, ' ')}</Badge>
}
