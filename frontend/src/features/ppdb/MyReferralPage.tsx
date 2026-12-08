import { useQuery } from '@tanstack/react-query'
import { Copy, ExternalLink, Megaphone, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, EmptyState, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface MyReferrer {
  id: number
  kode: string
  nama: string
  tipe: string
  komisi_nominal: number
  aktif: number
}

interface ProspectRow {
  id: number
  no_peserta: string
  nama_lengkap: string
  sekolah_asal: string | null
  nama_gelombang: string | null
  nama_jalur: string | null
  created_at: string
  status_bayar: string
  status_kelulusan: string
  status_daftar_ulang: string
  is_resmi: boolean
  komisi_status: string
}

interface MyReferralData {
  has_referral: boolean
  referrers: MyReferrer[]
  summary: {
    total_daftar: number
    total_lulus: number
    total_resmi: number
    estimasi_komisi: number
  }
  prospects: ProspectRow[]
}

const rp = (n: number) => `Rp ${Math.round(n).toLocaleString('id-ID')}`

export default function MyReferralPage({ boot }: { boot: BootstrapData }) {
  const { toast } = useToast()
  const q = useQuery({
    queryKey: ['ppdb-my-referral'],
    queryFn: async () => (await apiFetch<MyReferralData>('/ppdb/my-referral')).data,
  })

  const copyLink = async (kode: string) => {
    const url = `${window.location.origin}/ppdb?mode=daftar&ref=${encodeURIComponent(kode)}`
    try {
      await navigator.clipboard.writeText(url)
      toast(`Link referral ${kode} disalin ke clipboard.`, 'success')
    } catch {
      toast(url, 'info')
    }
  }

  if (q.isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (q.error || !q.data) {
    return (
      <Card className="p-6 text-center">
        <div className="font-bold text-rose-600">Gagal memuat dashboard referral Anda</div>
        <p className="mt-1 text-xs text-[var(--muted)]">{q.error instanceof Error ? q.error.message : 'Terjadi kesalahan.'}</p>
        <Button size="sm" className="mt-3" onClick={() => q.refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const { has_referral, referrers, summary, prospects } = q.data

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="flex items-center gap-2 text-xl font-black"><Megaphone size={20} className="text-teal-nos" /> Referral &amp; Komisi PPDB Saya</h1>
          <p className="text-xs text-[var(--muted)]">Pantau prospek calon siswa dan estimasi komisi marketing Anda di {boot.school.nama}.</p>
        </div>
        <div className="flex gap-2">
          <Button size="sm" variant="outline" onClick={() => q.refetch()} disabled={q.isFetching}><RefreshCw size={13} className={q.isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>
          <Button size="sm" variant="outline" onClick={() => window.open('/ppdb/referral', '_blank', 'noopener,noreferrer')}><ExternalLink size={13} /> Portal Affiliate Publik</Button>
        </div>
      </div>

      {!has_referral ? (
        <Card className="p-6">
          <EmptyState
            title="Akun Anda belum memiliki kode referral marketing"
            description="Minta Admin / Panitia PPDB untuk mendaftarkan kode referral Anda di menu PPDB → Referral & Marketing dan menautkannya ke akun Anda."
          />
        </Card>
      ) : (
        <>
          <div className="grid gap-3 sm:grid-cols-4">
            <Card className="p-4"><div className="text-xs text-[var(--muted)]">Total Prospek Daftar</div><div className="mt-1 text-2xl font-black text-teal-600">{summary.total_daftar}</div></Card>
            <Card className="p-4"><div className="text-xs text-[var(--muted)]">Lulus Seleksi</div><div className="mt-1 text-2xl font-black text-blue-600">{summary.total_lulus}</div></Card>
            <Card className="p-4"><div className="text-xs text-[var(--muted)]">Siswa Resmi Diterima</div><div className="mt-1 text-2xl font-black text-emerald-600">{summary.total_resmi}</div></Card>
            <Card className="p-4"><div className="text-xs text-[var(--muted)]">Estimasi Total Komisi</div><div className="mt-1 text-xl font-black text-amber-600">{rp(summary.estimasi_komisi)}</div></Card>
          </div>

          <Card className="p-4">
            <div className="text-xs font-bold uppercase tracking-wide text-[var(--muted)]">Link Referral Anda</div>
            <div className="mt-2 space-y-2">
              {referrers.map((r) => {
                const url = `${window.location.origin}/ppdb?mode=daftar&ref=${encodeURIComponent(r.kode)}`
                return (
                  <div key={r.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] p-3">
                    <div>
                      <div className="flex items-center gap-2">
                        <code className="rounded bg-teal-500/15 px-2 py-0.5 font-mono text-xs font-bold text-teal-700 dark:text-teal-300">{r.kode}</code>
                        <span className="text-sm font-bold">{r.nama}</span>
                        <Badge tone={r.aktif ? 'success' : 'neutral'}>{r.aktif ? 'AKTIF' : 'NONAKTIF'}</Badge>
                      </div>
                      <div className="mt-1 font-mono text-xs text-[var(--muted)]">{url}</div>
                      <div className="mt-0.5 text-xs text-[var(--muted)]">Komisi per siswa resmi: <strong>{r.komisi_nominal > 0 ? rp(r.komisi_nominal) : 'Non-komisi'}</strong></div>
                    </div>
                    <Button size="sm" onClick={() => copyLink(r.kode)}><Copy size={13} /> Salin Link</Button>
                  </div>
                )
              })}
            </div>
          </Card>

          <Card>
            <CardHeader>Daftar Prospek Calon Siswa ({prospects.length})</CardHeader>
            <div className="divide-y divide-[var(--border)]">
              {prospects.length === 0 ? (
                <div className="p-6 text-center text-sm text-[var(--muted)]">Belum ada calon siswa yang mendaftar menggunakan link referral Anda.</div>
              ) : prospects.map((p) => (
                <div key={p.id} className="flex flex-wrap items-center justify-between gap-3 p-4 text-xs">
                  <div>
                    <div className="font-bold text-sm">{p.nama_lengkap} <span className="font-mono text-xs font-normal text-[var(--muted)]">({p.no_peserta})</span></div>
                    <div className="mt-0.5 text-[var(--muted)]">{[p.sekolah_asal || 'Asal sekolah -', p.nama_gelombang, p.nama_jalur, p.created_at.slice(0, 10)].filter(Boolean).join(' • ')}</div>
                  </div>
                  <div className="flex flex-wrap items-center gap-1.5">
                    <Badge tone={p.status_bayar === 'lunas' || p.status_bayar === 'gratis' ? 'success' : 'warning'}>Bayar: {p.status_bayar}</Badge>
                    <Badge tone={p.status_kelulusan === 'lulus' ? 'success' : p.status_kelulusan === 'tidak_lulus' ? 'danger' : 'neutral'}>Seleksi: {p.status_kelulusan}</Badge>
                    {p.is_resmi ? <Badge tone="success">SISWA RESMI</Badge> : <Badge tone="neutral">Calon Siswa</Badge>}
                  </div>
                </div>
              ))}
            </div>
          </Card>
        </>
      )}
    </div>
  )
}
