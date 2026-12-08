import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Copy, LogIn, LogOut, Megaphone, RefreshCw } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface AffiliateDashboard {
  school: { name: string }
  referrer: {
    id: number
    kode: string
    nama: string
    tipe: string
    komisi_nominal: number
  }
  summary: {
    total_daftar: number
    total_lulus: number
    total_resmi: number
    estimasi_komisi: number
  }
  prospects: Array<{
    id: number
    no_peserta: string
    nama_lengkap: string
    sekolah_asal: string
    nama_gelombang: string
    nama_jalur: string
    created_at: string
    status_bayar: string
    status_kelulusan: string
    status_daftar_ulang: string
    is_resmi: boolean
    komisi_status: string
  }>
}

const rp = (n: number) => `Rp ${Math.round(n).toLocaleString('id-ID')}`

export default function PpdbReferralPortalPage() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [kode, setKode] = useState('')
  const [noHp, setNoHp] = useState('')

  const dashQ = useQuery({
    queryKey: ['public-ppdb-referral-dashboard'],
    queryFn: async () => (await publicApiFetch<AffiliateDashboard>('/public/ppdb/referral/dashboard')).data,
    retry: false,
  })

  const loginMut = useMutation({
    mutationFn: () => publicApiFetch('/public/ppdb/referral/login', {
      method: 'POST',
      body: { website: '', kode: kode.trim().toUpperCase(), no_hp: noHp.trim() },
    }),
    onSuccess: (res) => {
      toast(res.message, 'success')
      void qc.invalidateQueries({ queryKey: ['public-ppdb-referral-dashboard'] })
    },
    onError: (e: Error) => toast(e.message, 'error'),
  })

  const logoutMut = useMutation({
    mutationFn: () => publicApiFetch('/public/ppdb/referral/logout', { method: 'POST', body: {} }),
    onSuccess: () => {
      qc.removeQueries({ queryKey: ['public-ppdb-referral-dashboard'] })
      void qc.invalidateQueries({ queryKey: ['public-ppdb-referral-dashboard'] })
      toast('Anda telah keluar dari portal affiliate.', 'info')
    },
  })

  const handleSubmit = (e: FormEvent) => {
    e.preventDefault()
    if (!kode.trim() || !noHp.trim()) {
      toast('Masukkan Kode Referral dan Nomor HP terdaftar.', 'error')
      return
    }
    loginMut.mutate()
  }

  const copyLink = async (refCode: string) => {
    const url = `${window.location.origin}/ppdb?mode=daftar&ref=${encodeURIComponent(refCode)}`
    try {
      await navigator.clipboard.writeText(url)
      toast(`Link referral ${refCode} disalin ke clipboard.`, 'success')
    } catch {
      toast(url, 'info')
    }
  }

  if (dashQ.isLoading) {
    return <div className="mx-auto max-w-3xl space-y-4"><Skeleton className="h-44" /><Skeleton className="h-64" /></div>
  }

  const data = dashQ.data
  if (!data) {
    return (
      <div className="mx-auto max-w-md space-y-6 py-4">
        <Card className="p-6">
          <div className="mb-4 text-center">
            <div className="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-500/15 text-teal-600">
              <Megaphone size={22} />
            </div>
            <h1 className="text-xl font-black">Portal Marketing &amp; Affiliate PPDB</h1>
            <p className="mt-1 text-xs text-[var(--muted)]">Masuk dengan Kode Referral dan Nomor HP terdaftar untuk memantau prospek &amp; total komisi Anda.</p>
          </div>
          <form onSubmit={handleSubmit} className="space-y-3 text-xs">
            <label className="block space-y-1 font-semibold">
              <span>Kode Referral</span>
              <Input value={kode} onChange={(e) => setKode(e.target.value.toUpperCase())} placeholder="Mis. MKT-BUDI" required />
            </label>
            <label className="block space-y-1 font-semibold">
              <span>Nomor HP / WhatsApp Terdaftar</span>
              <Input type="tel" value={noHp} onChange={(e) => setNoHp(e.target.value)} placeholder="08..." required />
            </label>
            <Button type="submit" className="w-full" disabled={loginMut.isPending}>
              <LogIn size={14} /> {loginMut.isPending ? 'Memeriksa…' : 'Masuk Portal Affiliate'}
            </Button>
          </form>
        </Card>
      </div>
    )
  }

  const { referrer, summary, prospects, school } = data
  const refUrl = `${window.location.origin}/ppdb?mode=daftar&ref=${encodeURIComponent(referrer.kode)}`

  return (
    <div className="space-y-6">
      <section className="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 p-6 text-white sm:p-8">
        <div className="flex flex-wrap items-start justify-between gap-4">
          <div>
            <Badge tone="success" className="bg-white/15 text-white"><Megaphone size={12} className="mr-1" /> Portal Affiliate PPDB • {school.name}</Badge>
            <h1 className="mt-3 text-2xl font-black">{referrer.nama}</h1>
            <p className="mt-1 text-xs text-white/80">Kode Referral: <code className="rounded bg-white/15 px-2 py-0.5 font-mono font-bold">{referrer.kode}</code> • Komisi/Siswa Resmi: <strong>{referrer.komisi_nominal > 0 ? rp(referrer.komisi_nominal) : 'Non-komisi'}</strong></p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button size="sm" variant="outline" className="border-white/30 bg-white/10 text-white hover:bg-white/20" onClick={() => dashQ.refetch()} disabled={dashQ.isFetching}><RefreshCw size={13} /> Muat Ulang</Button>
            <Button size="sm" variant="outline" className="border-white/30 bg-white/10 text-white hover:bg-white/20" onClick={() => logoutMut.mutate()} disabled={logoutMut.isPending}><LogOut size={13} /> Keluar</Button>
          </div>
        </div>
        <div className="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-black/20 px-4 py-3 text-xs">
          <span className="truncate font-mono">{refUrl}</span>
          <Button size="sm" onClick={() => copyLink(referrer.kode)}><Copy size={13} /> Salin Link Pendaftaran</Button>
        </div>
      </section>

      <div className="grid gap-3 sm:grid-cols-4">
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Total Prospek Daftar</div><div className="mt-1 text-2xl font-black text-teal-600">{summary.total_daftar}</div></Card>
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Lulus Seleksi</div><div className="mt-1 text-2xl font-black text-blue-600">{summary.total_lulus}</div></Card>
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Siswa Resmi Diterima</div><div className="mt-1 text-2xl font-black text-emerald-600">{summary.total_resmi}</div></Card>
        <Card className="p-4"><div className="text-xs text-[var(--muted)]">Estimasi Total Komisi</div><div className="mt-1 text-xl font-black text-amber-600">{rp(summary.estimasi_komisi)}</div></Card>
      </div>

      <Card>
        <CardHeader>Prospek Calon Siswa Anda ({prospects.length})</CardHeader>
        <div className="divide-y divide-[var(--border)]">
          {prospects.length === 0 ? (
            <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada calon siswa yang mendaftar melalui link referral Anda. Bagikan link di atas untuk mulai mencatat prospek.</div>
          ) : prospects.map((p) => (
            <div key={p.id} className="flex flex-wrap items-center justify-between gap-3 p-4 text-xs">
              <div>
                <div className="text-sm font-bold">{p.nama_lengkap} <span className="font-mono text-xs font-normal text-[var(--muted)]">({p.no_peserta})</span></div>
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
    </div>
  )
}
