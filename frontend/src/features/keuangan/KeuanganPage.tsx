import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Wallet, RefreshCw, CheckCircle2, AlertCircle, FileSpreadsheet, ExternalLink, Search, Check, X } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'

interface KeuanganOverview {
  buku_kas: { total_masuk?: number; total_transaksi?: number; hari_ini?: number }
  pending_verifikasi: Array<{
    id: number; nama_siswa?: string; nama_kelas?: string; nominal?: number; metode?: string; created_at?: string
  }>
  tagihan: Array<{
    id: number; nama_siswa?: string; nama_kelas?: string; nama_item?: string; periode_label?: string
    nominal_akhir?: number; terbayar?: number; status?: string
  }>
  tunggakan: { rows?: Array<{ nama_siswa?: string; nama_kelas?: string; total_tunggakan?: number; jumlah_tagihan?: number }>; total_tunggakan?: number }
}

export default function KeuanganPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'verifikasi' | 'tagihan' | 'tunggakan'>('verifikasi')
  const [q, setQ] = useState('')
  const [notice, setNotice] = useState<string | null>(null)

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['keuangan-overview'],
    queryFn: async () => (await apiFetch<KeuanganOverview>('/keuangan/overview')).data,
  })

  const verifyMut = useMutation({
    mutationFn: (v: { id: number; approve: boolean }) => apiFetch('/keuangan/verifikasi', { method: 'POST', body: v }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['keuangan-overview'] })
      setNotice(res.message)
    },
  })

  const filteredTagihan = useMemo(() => {
    const list = data?.tagihan ?? []
    if (!q.trim()) return list
    const s = q.toLowerCase()
    return list.filter((t) => `${t.nama_siswa ?? ''} ${t.nama_kelas ?? ''} ${t.nama_item ?? ''}`.toLowerCase().includes(s))
  }, [data, q])

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Akses / Data Keuangan Gagal Dimuat</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const tungRows = data.tunggakan?.rows ?? []
  const totalTunggakan = data.tunggakan?.total_tunggakan ?? tungRows.reduce((a, r) => a + Number(r.total_tunggakan ?? 0), 0)

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <Wallet size={20} className="text-teal-nos" /> Keuangan Siswa & Verifikasi
          </h1>
          <p className="text-sm text-[var(--muted)]">Ringkasan Kas, Tagihan, Tunggakan & Verifikasi Transfer • {boot.school.nama}</p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/keuangan/kasir" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Loket Kasir <ExternalLink size={12} />
          </a>
          <a href="/keuangan/pengaturan" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Master Tarif <ExternalLink size={12} />
          </a>
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
        </div>
      </div>

      {notice && (
        <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-sm text-emerald-700 dark:text-emerald-300">
          {notice}
        </div>
      )}

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Penerimaan Kas</div>
          <div className="mt-1 text-2xl font-extrabold">{formatRupiah(data.buku_kas?.total_masuk ?? 0)}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">{data.buku_kas?.total_transaksi ?? 0} transaksi tercatat</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Verifikasi Transfer Pending</div>
          <div className="mt-1 text-2xl font-extrabold">{data.pending_verifikasi?.length ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Menunggu validasi bendahara</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Tagihan Terpantau</div>
          <div className="mt-1 text-2xl font-extrabold">{data.tagihan?.length ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Periode aktif berjalan</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Tunggakan</div>
          <div className="mt-1 text-2xl font-extrabold">{formatRupiah(totalTunggakan)}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">{tungRows.length} siswa tertunggak</div>
        </Card>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'verifikasi' ? 'primary' : 'outline'} onClick={() => setTab('verifikasi')}>
          <CheckCircle2 size={14} /> Verifikasi Bayar ({data.pending_verifikasi?.length ?? 0})
        </Button>
        <Button size="sm" variant={tab === 'tagihan' ? 'primary' : 'outline'} onClick={() => setTab('tagihan')}>
          <FileSpreadsheet size={14} /> Daftar Tagihan ({data.tagihan?.length ?? 0})
        </Button>
        <Button size="sm" variant={tab === 'tunggakan' ? 'primary' : 'outline'} onClick={() => setTab('tunggakan')}>
          <AlertCircle size={14} /> Tunggakan ({tungRows.length})
        </Button>
      </div>

      {tab === 'verifikasi' && (
        <Card>
          <CardHeader>Antrean Verifikasi Pembayaran Transfer Orang Tua</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {(data.pending_verifikasi ?? []).length === 0 && (
              <div className="p-8 text-center text-sm text-[var(--muted)]">Tidak ada bukti transfer yang menunggu verifikasi.</div>
            )}
            {(data.pending_verifikasi ?? []).map((tx) => (
              <div key={tx.id} className="flex flex-wrap items-center justify-between gap-3 p-3.5">
                <div>
                  <div className="font-bold text-sm">{tx.nama_siswa ?? '-'} <span className="text-xs font-normal text-[var(--muted)]">({tx.nama_kelas ?? '-'})</span></div>
                  <div className="text-xs text-[var(--muted)]">{formatRupiah(tx.nominal ?? 0)} • {tx.metode ?? 'Transfer'} • {tx.created_at ?? ''}</div>
                </div>
                <div className="flex gap-1.5">
                  <Button size="sm" variant="success" disabled={verifyMut.isPending} onClick={() => verifyMut.mutate({ id: tx.id, approve: true })}>
                    <Check size={12} /> Setujui
                  </Button>
                  <Button size="sm" variant="danger" disabled={verifyMut.isPending} onClick={() => verifyMut.mutate({ id: tx.id, approve: false })}>
                    <X size={12} /> Tolak
                  </Button>
                </div>
              </div>
            ))}
          </div>
        </Card>
      )}

      {tab === 'tagihan' && (
        <Card>
          <CardHeader>Tagihan Siswa Periode Aktif</CardHeader>
          <div className="relative p-3">
            <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
            <Input className="pl-8" placeholder="Cari siswa, kelas, atau jenis tagihan…" value={q} onChange={(e) => setQ(e.target.value)} />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Siswa & Kelas</th>
                  <th className="px-4 py-2">Pos Tagihan</th>
                  <th className="px-4 py-2">Nominal</th>
                  <th className="px-4 py-2">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredTagihan.length === 0 ? (
                  <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Belum ada data tagihan.</td></tr>
                ) : filteredTagihan.map((t) => (
                  <tr key={t.id} className="border-t border-[var(--border)]">
                    <td className="px-4 py-2.5"><div className="font-bold">{t.nama_siswa ?? '-'}</div><div className="text-xs text-[var(--muted)]">{t.nama_kelas ?? '-'}</div></td>
                    <td className="px-4 py-2.5 text-xs">{t.nama_item ?? '-'} ({t.periode_label ?? '-'})</td>
                    <td className="px-4 py-2.5 font-semibold">{formatRupiah(t.nominal_akhir ?? 0)}</td>
                    <td className="px-4 py-2.5"><Badge tone={t.status === 'lunas' ? 'success' : 'warning'}>{t.status ?? '-'}</Badge></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'tunggakan' && (
        <Card>
          <CardHeader>Daftar Siswa dengan Tunggakan</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {tungRows.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Tidak ada tunggakan tercatat.</div>}
            {tungRows.map((r, idx) => (
              <div key={idx} className="flex items-center justify-between p-3.5 text-sm">
                <div><div className="font-bold">{r.nama_siswa ?? '-'}</div><div className="text-xs text-[var(--muted)]">{r.nama_kelas ?? '-'} • {r.jumlah_tagihan ?? 0} tagihan</div></div>
                <Badge tone="danger">{formatRupiah(r.total_tunggakan ?? 0)}</Badge>
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}
