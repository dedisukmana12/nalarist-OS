import { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { CalendarDays, CheckCircle2, GraduationCap, Route, Wallet } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, EmptyState, Skeleton } from '../../components/ui/ui'
import { formatDate, formatRupiah } from './PublicUi'
import PpdbRegisterForm from './PpdbRegisterForm'
import PpdbLoginForm from './PpdbLoginForm'
import PpdbDashboard from './PpdbDashboard'
import type { PpdbOverview, PpdbStatus } from './types'

type Mode = 'info' | 'daftar' | 'login' | 'portal'

export default function PpdbPage() {
  const qc = useQueryClient()
  const [params, setParams] = useSearchParams()
  const initial = params.get('mode')
  const [mode, setMode] = useState<Mode>(initial === 'daftar' || initial === 'portal' || initial === 'login' ? initial : 'info')
  const [credentials, setCredentials] = useState<{ no_peserta: string; auth_pin: string } | null>(null)
  const overview = useQuery({ queryKey: ['public-ppdb-overview'], queryFn: async () => (await publicApiFetch<PpdbOverview>('/public/ppdb/overview')).data })
  const status = useQuery({ queryKey: ['public-ppdb-status'], queryFn: async () => (await publicApiFetch<PpdbStatus>('/public/ppdb/status')).data, retry: false })
  const changeMode = (next: Mode) => { setMode(next); setParams(next === 'info' ? {} : { mode: next }) }
  const refreshStatus = () => void qc.invalidateQueries({ queryKey: ['public-ppdb-status'] })
  if (overview.isLoading) return <div className="space-y-4"><Skeleton className="h-64 w-full" /><Skeleton className="h-72 w-full" /></div>
  if (overview.error || !overview.data) return <EmptyState title="PPDB belum dapat dimuat" description={overview.error instanceof Error ? overview.error.message : 'Silakan coba lagi.'} />
  const data = overview.data
  const wave = data.gelombang
  return (
    <div className="space-y-8">
      <section className="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 p-6 text-white sm:p-10">
        <div className="max-w-3xl"><Badge tone="success" className="bg-white/15 text-white"><GraduationCap size={13} className="mr-1" /> PPDB Online Resmi</Badge><h1 className="mt-4 text-3xl font-black leading-tight sm:text-4xl">Bergabung bersama {data.school.name}</h1><p className="mt-3 text-sm leading-7 text-white/80">Daftar secara digital, unggah berkas dan bukti pembayaran, lalu pantau pengumuman seleksi melalui satu portal.</p></div>
        {wave && <div className="mt-7 grid gap-3 sm:grid-cols-3"><div className="rounded-xl bg-white/10 p-4"><p className="text-[11px] uppercase tracking-wide text-white/65">Gelombang</p><p className="mt-1 font-bold">{wave.nama}</p></div><div className="rounded-xl bg-white/10 p-4"><p className="text-[11px] uppercase tracking-wide text-white/65">Batas Pendaftaran</p><p className="mt-1 inline-flex items-center gap-1.5 font-bold"><CalendarDays size={14} /> {formatDate(wave.tgl_selesai)}</p></div><div className="rounded-xl bg-white/10 p-4"><p className="text-[11px] uppercase tracking-wide text-white/65">Biaya Formulir</p><p className="mt-1 inline-flex items-center gap-1.5 font-bold"><Wallet size={14} /> {wave.biaya_daftar > 0 ? formatRupiah(wave.biaya_daftar) : 'Gratis'}</p></div></div>}
      </section>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        {([['info', 'Informasi'], ['daftar', 'Daftar'], ['login', 'Masuk Peserta'], ['portal', 'Portal Peserta']] as Array<[Mode, string]>).map(([value, label]) => <Button key={value} size="sm" variant={mode === value ? 'primary' : 'outline'} onClick={() => changeMode(value)}>{label}</Button>)}
      </div>

      {credentials && <Card className="border-amber-300 bg-amber-50 p-5 dark:bg-amber-950/30"><div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div><p className="inline-flex items-center gap-1.5 text-sm font-black text-amber-900 dark:text-amber-200"><CheckCircle2 size={16} /> Simpan kredensial Anda</p><p className="mt-1 font-mono text-sm text-amber-800 dark:text-amber-300">{credentials.no_peserta} • PIN {credentials.auth_pin}</p><p className="mt-1 text-xs text-amber-700">PIN hanya ditampilkan sekali. Gunakan untuk masuk kembali.</p></div><Button size="sm" variant="outline" onClick={() => setCredentials(null)}>Sembunyikan</Button></div></Card>}

      {mode === 'info' && <div className="space-y-6">{!wave ? <Card><EmptyState title="Pendaftaran belum dibuka" description="Belum ada gelombang PPDB aktif. Silakan pantau portal ini secara berkala." /></Card> : <Card className="p-6"><div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div><h2 className="text-xl font-black">{wave.nama}</h2><p className="mt-1 text-sm text-[var(--muted)]">{wave.keterangan || 'Pendaftaran calon peserta didik baru.'}</p><p className="mt-2 text-xs text-[var(--muted)]">Kuota {wave.kuota} peserta • Pengumuman {wave.tgl_pengumuman ? formatDate(wave.tgl_pengumuman) : 'mengikuti jadwal sekolah'}</p></div><Button onClick={() => changeMode('daftar')}>Daftar Sekarang</Button></div></Card>}<div><h2 className="mb-3 inline-flex items-center gap-2 text-xl font-black"><Route size={20} className="text-teal-nos" /> Jalur Pendaftaran</h2>{data.jalur.length === 0 ? <Card><EmptyState title="Jalur belum tersedia" /></Card> : <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">{data.jalur.map((path) => <Card key={path.id} className="p-5"><Badge tone="info">{path.kode}</Badge><h3 className="mt-3 font-black">{path.nama}</h3><p className="mt-2 text-sm leading-6 text-[var(--muted)]">{path.deskripsi}</p>{path.syarat_khusus && <p className="mt-3 rounded-lg bg-black/[0.03] p-3 text-xs leading-5 text-[var(--muted)]"><strong>Syarat:</strong> {path.syarat_khusus}</p>}</Card>)}</div>}</div></div>}

      {mode === 'daftar' && (wave ? <PpdbRegisterForm waveId={wave.id} paths={data.jalur} onSuccess={(result) => { setCredentials(result); changeMode('portal'); refreshStatus() }} /> : <Card><EmptyState title="Pendaftaran belum dibuka" description="Formulir akan tersedia saat gelombang aktif." /></Card>)}
      {mode === 'login' && <PpdbLoginForm onSuccess={() => { changeMode('portal'); refreshStatus() }} />}
      {mode === 'portal' && (status.data ? <PpdbDashboard status={status.data} methods={data.metode_bayar} onChanged={refreshStatus} onLogout={() => { setCredentials(null); void qc.invalidateQueries({ queryKey: ['public-ppdb-status'] }); changeMode('login') }} /> : <PpdbLoginForm onSuccess={() => refreshStatus()} />)}
    </div>
  )
}
