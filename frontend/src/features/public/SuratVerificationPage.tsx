import { useEffect } from 'react'
import { useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { BadgeCheck, BadgeX, ShieldCheck } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Card, EmptyState, Skeleton } from '../../components/ui/ui'
import { formatDate } from './PublicUi'
import type { SuratVerification } from './types'

export default function SuratVerificationPage() {
  const { token = '' } = useParams()
  const { data, isLoading, error } = useQuery({ queryKey: ['public-surat', token], queryFn: async () => (await publicApiFetch<SuratVerification>(`/public/surat/verifikasi/${encodeURIComponent(token)}`)).data })
  useEffect(() => { document.title = 'Verifikasi Keaslian Surat — NOS' }, [])
  if (isLoading) return <Skeleton className="mx-auto h-80 max-w-2xl" />
  if (error || !data) return <EmptyState title="Verifikasi gagal dimuat" description={error instanceof Error ? error.message : 'Silakan pindai ulang QR Code.'} />
  return (
    <div className="mx-auto max-w-2xl">
      <Card className="overflow-hidden">
        <div className={`p-6 text-white ${data.valid ? 'bg-gradient-to-br from-emerald-700 to-teal-600' : 'bg-gradient-to-br from-rose-700 to-red-600'}`}>
          <div className="flex items-center gap-3">{data.valid ? <BadgeCheck size={34} /> : <BadgeX size={34} />}<div><p className="text-xs font-bold uppercase tracking-[0.18em] text-white/70">Verifikasi Dokumen Resmi</p><h1 className="mt-1 text-2xl font-black">{data.valid ? 'Dokumen Terverifikasi Asli' : 'Dokumen Tidak Ditemukan'}</h1></div></div>
          <p className="mt-3 text-sm text-white/80">{data.school.name}</p>
        </div>
        {data.valid ? <div className="p-5 sm:p-7"><dl className="divide-y divide-[var(--border)]">{[
          ['Nomor Surat', data.nomor_surat], ['Tanggal Surat', formatDate(data.tanggal_surat)], ['Jenis Agenda', `Surat ${data.jenis}`], ['Perihal', data.perihal], ['Pengirim / Tujuan', data.pengirim_tujuan], ['Penandatangan', data.penandatangan], ['Status Arsip', data.status],
        ].map(([label, value]) => <div key={label} className="grid gap-1 py-3 sm:grid-cols-[180px_1fr]"><dt className="text-xs font-bold uppercase tracking-wide text-[var(--muted)]">{label}</dt><dd className="text-sm font-semibold">{value || '-'}</dd></div>)}</dl><div className="mt-5 flex items-start gap-2 rounded-xl bg-emerald-50 p-4 text-xs leading-5 text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300"><ShieldCheck size={17} className="mt-0.5 shrink-0" /><p>Informasi ini berasal langsung dari sistem tata usaha sekolah. Dokumen fisik tetap harus diperiksa keaslian tanda tangan dan materainya oleh pihak yang berwenang.</p></div></div> : <div className="p-6 text-sm leading-6 text-[var(--muted)]"><p>{data.message || 'Token verifikasi tidak terdaftar atau tidak valid.'}</p><p className="mt-2">Pastikan QR Code dipindai dari dokumen resmi sekolah.</p></div>}
      </Card>
    </div>
  )
}
