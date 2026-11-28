import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { MonitorCheck, KeyRound, Calendar, FolderKanban, RefreshCw, Search, ChevronLeft, ChevronRight, ExternalLink } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'

interface CbtOverview {
  stats: { total_bank: number; total_soal: number; jadwal_aktif: number; token_aktif: string; token_updated: string | null }
  bank_list: Array<{
    id_bank: number; bank_kode: string; bank_nama: string | null; bank_level: string
    jml_soal: number; jml_esai: number; status: number; nama_mapel: string | null; nama_guru: string | null
  }>
  jadwal_list: Array<{
    id_jadwal: number; tgl_mulai: string; tgl_selesai: string; durasi_ujian: number
    status: number; token: number; bank_kode: string | null; bank_nama: string | null; nama_mapel: string | null
  }>
}

export default function CbtPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'bank' | 'jadwal'>('bank')
  const [page, setPage] = useState(1)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [notice, setNotice] = useState<string | null>(null)

  useEffect(() => {
    const t = window.setTimeout(() => { setSearch(searchInput); setPage(1) }, 300)
    return () => window.clearTimeout(t)
  }, [searchInput])

  const q = useQuery({
    queryKey: ['cbt-overview', page, search],
    queryFn: async () => apiFetch<CbtOverview>(`/cbt/overview?page=${page}&per_page=20&search=${encodeURIComponent(search)}`),
  })

  const tokenMut = useMutation({
    mutationFn: () => apiFetch<{ token: string }>('/cbt/token/refresh', { method: 'POST', body: {} }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['cbt-overview'] })
      setNotice(`Token ujian CBT diperbarui: ${res.data.token}`)
    },
  })

  if (q.isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (q.error || !q.data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat CBT Command Center</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(q.error as Error | null)?.message}</p>
        <Button onClick={() => q.refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const data = q.data.data
  const meta = q.data.meta
  const totalPages = meta.total_pages ?? 1
  const isAdmin = boot.user.role === 'admin'

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <MonitorCheck size={20} className="text-teal-nos" /> CBT Command Center
          </h1>
          <p className="text-sm text-[var(--muted)]">Pantauan Bank Soal, Jadwal Ujian & Token Aktif • {boot.school.nama}</p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/cbtbanksoal" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Editor Soal KaTeX <ExternalLink size={12} />
          </a>
          <a href="/cbtstatus" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Status Peserta Live <ExternalLink size={12} />
          </a>
          <Button size="sm" variant="outline" onClick={() => q.refetch()} disabled={q.isFetching}>
            <RefreshCw size={13} className={q.isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
        </div>
      </div>

      {notice && (
        <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
          {notice}
        </div>
      )}

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Bank Soal</div>
          <div className="mt-1 text-2xl font-extrabold">{data.stats.total_bank}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Total Butir Soal</div>
          <div className="mt-1 text-2xl font-extrabold">{data.stats.total_soal.toLocaleString('id-ID')}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Jadwal Ujian Aktif</div>
          <div className="mt-1 text-2xl font-extrabold">{data.stats.jadwal_aktif}</div>
        </Card>
        <Card className="p-4 flex items-center justify-between gap-2">
          <div>
            <div className="text-xs font-semibold text-[var(--muted)]">Token Ujian Aktif</div>
            <div className="mt-1 text-2xl font-extrabold tracking-widest text-teal-nos">{data.stats.token_aktif}</div>
          </div>
          {isAdmin && (
            <Button size="sm" variant="outline" disabled={tokenMut.isPending} onClick={() => tokenMut.mutate()} aria-label="Perbarui Token">
              <KeyRound size={14} /> Baru
            </Button>
          )}
        </Card>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'bank' ? 'primary' : 'outline'} onClick={() => setTab('bank')}>
          <FolderKanban size={14} /> Bank Soal ({meta.total ?? data.bank_list.length})
        </Button>
        <Button size="sm" variant={tab === 'jadwal' ? 'primary' : 'outline'} onClick={() => setTab('jadwal')}>
          <Calendar size={14} /> Jadwal Ujian ({data.jadwal_list.length})
        </Button>
      </div>

      {tab === 'bank' && (
        <Card>
          <CardHeader>Daftar Bank Soal CBT (Server-Side Pagination)</CardHeader>
          <div className="relative p-3">
            <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
            <Input className="pl-8" placeholder="Cari kode bank atau mata pelajaran…" value={searchInput} onChange={(e) => setSearchInput(e.target.value)} />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Kode & Mapel</th>
                  <th className="px-4 py-2">Tingkat</th>
                  <th className="px-4 py-2">Jumlah Soal</th>
                  <th className="px-4 py-2">Status</th>
                </tr>
              </thead>
              <tbody>
                {data.bank_list.length === 0 ? (
                  <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Belum ada bank soal.</td></tr>
                ) : data.bank_list.map((b) => (
                  <tr key={b.id_bank} className="border-t border-[var(--border)]">
                    <td className="px-4 py-2.5"><div className="font-bold">{b.bank_kode}</div><div className="text-xs text-[var(--muted)]">{b.nama_mapel || b.bank_nama || '-'} • {b.nama_guru || '-'}</div></td>
                    <td className="px-4 py-2.5 text-xs">Kelas {b.bank_level}</td>
                    <td className="px-4 py-2.5 text-xs">{b.jml_soal} PG • {b.jml_esai} Esai</td>
                    <td className="px-4 py-2.5"><Badge tone={Number(b.status) === 1 ? 'success' : 'neutral'}>{Number(b.status) === 1 ? 'Aktif' : 'Draft'}</Badge></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <div className="flex items-center justify-between border-t border-[var(--border)] px-4 py-3 text-xs text-[var(--muted)]">
            <span>Halaman <strong>{page}</strong> dari <strong>{totalPages}</strong></span>
            <div className="flex gap-1.5">
              <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => p - 1)}><ChevronLeft size={14} /> Sebelumnya</Button>
              <Button size="sm" variant="outline" disabled={page >= totalPages} onClick={() => setPage((p) => p + 1)}>Berikutnya <ChevronRight size={14} /></Button>
            </div>
          </div>
        </Card>
      )}

      {tab === 'jadwal' && (
        <Card>
          <CardHeader>Jadwal Pelaksanaan Ujian CBT</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {data.jadwal_list.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada jadwal ujian CBT.</div>}
            {data.jadwal_list.map((j) => (
              <div key={j.id_jadwal} className="flex flex-wrap items-center justify-between gap-2 p-3.5 text-sm">
                <div>
                  <div className="font-bold">{j.bank_kode || `#${j.id_jadwal}`} — {j.nama_mapel || j.bank_nama || 'Ujian'}</div>
                  <div className="text-xs text-[var(--muted)]">{j.tgl_mulai} s/d {j.tgl_selesai} • {j.durasi_ujian} menit</div>
                </div>
                <Badge tone={Number(j.status) === 1 ? 'success' : 'neutral'}>{Number(j.status) === 1 ? 'Aktif' : 'Nonaktif'}</Badge>
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}
