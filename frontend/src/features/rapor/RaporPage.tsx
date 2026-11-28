import { useEffect, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Award, Layers, RefreshCw, Search, ChevronLeft, ChevronRight, ExternalLink } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'

interface RaporOverview {
  stats: { rata_nilai: number; tp_tercapai: number; tp_bimbingan: number; total_projek: number }
  nilai_list: Array<{
    id: number; nama_siswa: string | null; nis: string | null; nama_kelas: string | null
    nama_mapel: string | null; nilai_sumatif_lingkup: number; nilai_sas: number; nilai_akhir: number
  }>
  projek_list: Array<{
    id: number; fase: string; tingkat: string; tema: string; judul_projek: string; status: string
  }>
}

export default function RaporPage({ boot }: { boot: BootstrapData }) {
  const [tab, setTab] = useState<'nilai' | 'projek'>('nilai')
  const [page, setPage] = useState(1)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')

  useEffect(() => {
    const t = window.setTimeout(() => { setSearch(searchInput); setPage(1) }, 300)
    return () => window.clearTimeout(t)
  }, [searchInput])

  const q = useQuery({
    queryKey: ['rapor-overview', page, search],
    queryFn: async () => apiFetch<RaporOverview>(`/rapor/overview?page=${page}&per_page=20&search=${encodeURIComponent(search)}`),
  })

  if (q.isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (q.error || !q.data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat Rapor Merdeka</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(q.error as Error | null)?.message}</p>
        <Button onClick={() => q.refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const data = q.data.data
  const meta = q.data.meta
  const totalPages = meta.total_pages ?? 1

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <Award size={20} className="text-teal-nos" /> Rapor Merdeka & 8DPL
          </h1>
          <p className="text-sm text-[var(--muted)]">Pemantauan Nilai Akhir, KKTP & Projek Kokurikuler 8DPL • {boot.school.nama}</p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/rapormerdeka" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Cetak Rapor (Print-Safe) <ExternalLink size={12} />
          </a>
          <a href="/rdmexport" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Export RDM / e-Rapor <ExternalLink size={12} />
          </a>
          <Button size="sm" variant="outline" onClick={() => q.refetch()} disabled={q.isFetching}>
            <RefreshCw size={13} className={q.isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
        </div>
      </div>

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Rata-Rata Nilai Merdeka</div>
          <div className="mt-1 text-2xl font-extrabold">{Number(data.stats.rata_nilai).toFixed(1)}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">TP Tercapai (KKTP)</div>
          <div className="mt-1 text-2xl font-extrabold text-emerald-600">{data.stats.tp_tercapai}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">TP Perlu Bimbingan</div>
          <div className="mt-1 text-2xl font-extrabold text-amber-600">{data.stats.tp_bimbingan}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Projek 8DPL / Kokurikuler</div>
          <div className="mt-1 text-2xl font-extrabold">{data.stats.total_projek}</div>
        </Card>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'nilai' ? 'primary' : 'outline'} onClick={() => setTab('nilai')}>
          <Award size={14} /> Nilai Akhir ({meta.total ?? data.nilai_list.length})
        </Button>
        <Button size="sm" variant={tab === 'projek' ? 'primary' : 'outline'} onClick={() => setTab('projek')}>
          <Layers size={14} /> Projek 8DPL ({data.projek_list.length})
        </Button>
      </div>

      {tab === 'nilai' && (
        <Card>
          <CardHeader>Rekap Nilai Akhir Kurikulum Merdeka (Server-Side Pagination)</CardHeader>
          <div className="relative p-3">
            <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
            <Input className="pl-8" placeholder="Cari siswa, kelas, atau mata pelajaran…" value={searchInput} onChange={(e) => setSearchInput(e.target.value)} />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Siswa & Kelas</th>
                  <th className="px-4 py-2">Mata Pelajaran</th>
                  <th className="px-4 py-2">Sumatif / SAS</th>
                  <th className="px-4 py-2 text-right">Nilai Akhir</th>
                </tr>
              </thead>
              <tbody>
                {data.nilai_list.length === 0 ? (
                  <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Belum ada nilai akhir Rapor Merdeka pada periode ini.</td></tr>
                ) : data.nilai_list.map((n) => (
                  <tr key={n.id} className="border-t border-[var(--border)]">
                    <td className="px-4 py-2.5"><div className="font-bold">{n.nama_siswa || '-'}</div><div className="text-xs text-[var(--muted)]">{n.nama_kelas || '-'} • {n.nis || '-'}</div></td>
                    <td className="px-4 py-2.5 text-xs">{n.nama_mapel || '-'}</td>
                    <td className="px-4 py-2.5 text-xs">{n.nilai_sumatif_lingkup} / {n.nilai_sas}</td>
                    <td className="px-4 py-2.5 text-right"><Badge tone={Number(n.nilai_akhir) >= 75 ? 'success' : 'warning'}>{Number(n.nilai_akhir).toFixed(1)}</Badge></td>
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

      {tab === 'projek' && (
        <Card>
          <CardHeader>Daftar Projek Penguatan 8 Dimensi Profil Lulusan (8DPL)</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {data.projek_list.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada projek 8DPL pada semester aktif.</div>}
            {data.projek_list.map((p) => (
              <div key={p.id} className="flex flex-wrap items-center justify-between gap-2 p-3.5 text-sm">
                <div>
                  <div className="font-bold">{p.judul_projek}</div>
                  <div className="text-xs text-[var(--muted)]">{p.tema} • Fase {p.fase} (Kelas {p.tingkat})</div>
                </div>
                <Badge tone={p.status === 'selesai' ? 'success' : 'info'}>{p.status}</Badge>
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}
