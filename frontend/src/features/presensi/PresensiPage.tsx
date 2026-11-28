import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { QrCode, RefreshCw, Radio, ClipboardCheck, Check, X, ExternalLink, Search } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'

interface PresensiOverview {
  tanggal: string
  jam_ke: number
  gate_stats: Record<string, number>
  recent_logs: Array<{
    id: number; nama_siswa?: string; nama?: string; nama_kelas?: string; status_masuk?: string
    jam_masuk?: string; jam_pulang?: string; keterangan?: string
  }>
  radar: { cards?: Array<{ nama_kelas?: string; mapel?: string; guru?: string; status?: string; jam_ke?: number }> } | Array<Record<string, unknown>>
  izin_ortu: Array<{
    id: number; nama_siswa?: string; nama?: string; nama_kelas?: string; jenis?: string
    tgl_mulai?: string; tgl_selesai?: string; keterangan?: string; status?: string
  }>
  wa_stats: Record<string, number>
  kelas_list: Array<{ id_kelas: number; nama_kelas: string }>
}

export default function PresensiPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<'radar' | 'logs' | 'izin'>('radar')
  const [q, setQ] = useState('')
  const [notice, setNotice] = useState<string | null>(null)

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['presensi-overview'],
    queryFn: async () => (await apiFetch<PresensiOverview>('/presensi/overview')).data,
  })

  const reviewMut = useMutation({
    mutationFn: (v: { id: number; keputusan: 'disetujui' | 'ditolak' }) =>
      apiFetch('/presensi/izin/review', { method: 'POST', body: v }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['presensi-overview'] })
      setNotice(res.message)
    },
  })

  const radarCards = useMemo(() => {
    if (!data?.radar) return []
    if (Array.isArray(data.radar)) return data.radar as Array<Record<string, string | number>>
    return (data.radar.cards ?? []) as Array<Record<string, string | number>>
  }, [data])

  const filteredLogs = useMemo(() => {
    const list = data?.recent_logs ?? []
    if (!q.trim()) return list
    const s = q.toLowerCase()
    return list.filter((l) => `${l.nama_siswa ?? l.nama ?? ''} ${l.nama_kelas ?? ''}`.toLowerCase().includes(s))
  }, [data, q])

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat Presensi</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const gs = data.gate_stats || {}
  const pendingIzin = (data.izin_ortu ?? []).filter((i) => i.status === 'menunggu' || i.status === 'pending').length

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <h1 className="text-xl font-extrabold flex items-center gap-2">
            <QrCode size={20} className="text-teal-nos" /> Presensi & Radar KBM Live
          </h1>
          <p className="text-sm text-[var(--muted)]">Tanggal {data.tanggal} • Jam ke-{data.jam_ke} • {boot.school.nama}</p>
        </div>
        <div className="ml-auto flex flex-wrap gap-2">
          <a href="/presensi/gerbang" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Scanner Gerbang <ExternalLink size={12} />
          </a>
          <a href="/presensi/whatsapp" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            WhatsApp Center <ExternalLink size={12} />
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
          <div className="text-xs font-semibold text-[var(--muted)]">Hadir Gerbang Hari Ini</div>
          <div className="mt-1 text-2xl font-extrabold">{gs.hadir ?? gs.total_hadir ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Terlambat: {gs.terlambat ?? 0}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Izin / Sakit Hari Ini</div>
          <div className="mt-1 text-2xl font-extrabold">{(gs.izin ?? 0) + (gs.sakit ?? 0)}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Menunggu review: {pendingIzin}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Kelas Aktif Terpantau</div>
          <div className="mt-1 text-2xl font-extrabold">{data.kelas_list?.length ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Radar KBM Jam ke-{data.jam_ke}</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Notifikasi WA Terkirim</div>
          <div className="mt-1 text-2xl font-extrabold">{data.wa_stats?.sent ?? data.wa_stats?.terkirim ?? 0}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Antrean: {data.wa_stats?.pending ?? 0}</div>
        </Card>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        <Button size="sm" variant={tab === 'radar' ? 'primary' : 'outline'} onClick={() => setTab('radar')}>
          <Radio size={14} /> Radar KBM Live ({radarCards.length})
        </Button>
        <Button size="sm" variant={tab === 'logs' ? 'primary' : 'outline'} onClick={() => setTab('logs')}>
          <QrCode size={14} /> Log Gerbang ({data.recent_logs?.length ?? 0})
        </Button>
        <Button size="sm" variant={tab === 'izin' ? 'primary' : 'outline'} onClick={() => setTab('izin')}>
          <ClipboardCheck size={14} /> Izin Orang Tua ({data.izin_ortu?.length ?? 0})
        </Button>
      </div>

      {tab === 'radar' && (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {radarCards.length === 0 ? (
            <Card className="col-span-full p-8 text-center text-sm text-[var(--muted)]">
              Tidak ada sesi KBM aktif terjadwal pada jam ke-{data.jam_ke} hari ini.
            </Card>
          ) : radarCards.map((c, idx) => (
            <Card key={idx} className="p-4 space-y-1.5">
              <div className="flex items-center justify-between">
                <span className="font-bold">{String(c.nama_kelas ?? `Kelas #${idx + 1}`)}</span>
                <Badge tone={String(c.status) === 'berlangsung' ? 'success' : 'warning'}>{String(c.status ?? 'terjadwal')}</Badge>
              </div>
              <div className="text-xs text-[var(--muted)]">{String(c.mapel ?? '-')} • {String(c.guru ?? '-')}</div>
            </Card>
          ))}
        </div>
      )}

      {tab === 'logs' && (
        <Card>
          <CardHeader>Log Pemindaian Gerbang ({data.tanggal})</CardHeader>
          <div className="relative p-3">
            <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
            <Input className="pl-8" placeholder="Cari siswa atau kelas…" value={q} onChange={(e) => setQ(e.target.value)} />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2">Siswa</th>
                  <th className="px-4 py-2">Kelas</th>
                  <th className="px-4 py-2">Masuk / Pulang</th>
                  <th className="px-4 py-2">Status</th>
                </tr>
              </thead>
              <tbody>
                {filteredLogs.length === 0 ? (
                  <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Belum ada log pemindaian hari ini.</td></tr>
                ) : filteredLogs.map((l) => (
                  <tr key={l.id} className="border-t border-[var(--border)]">
                    <td className="px-4 py-2.5 font-bold">{l.nama_siswa ?? l.nama ?? '-'}</td>
                    <td className="px-4 py-2.5 text-xs">{l.nama_kelas ?? '-'}</td>
                    <td className="px-4 py-2.5 text-xs">{l.jam_masuk ?? '-'} / {l.jam_pulang ?? '-'}</td>
                    <td className="px-4 py-2.5"><Badge tone={l.status_masuk === 'terlambat' ? 'warning' : 'success'}>{l.status_masuk ?? 'hadir'}</Badge></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'izin' && (
        <Card>
          <CardHeader>Daftar Pengajuan Izin / Sakit Orang Tua</CardHeader>
          <div className="divide-y divide-[var(--border)]">
            {(data.izin_ortu ?? []).length === 0 && (
              <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada pengajuan izin dari orang tua.</div>
            )}
            {(data.izin_ortu ?? []).map((iz) => (
              <div key={iz.id} className="flex flex-wrap items-center justify-between gap-3 p-3.5">
                <div>
                  <div className="font-bold text-sm">{iz.nama_siswa ?? iz.nama ?? '-'} <span className="text-xs font-normal text-[var(--muted)]">({iz.nama_kelas ?? '-'})</span></div>
                  <div className="text-xs text-[var(--muted)]">{iz.jenis?.toUpperCase()} • {iz.tgl_mulai} s/d {iz.tgl_selesai} • {iz.keterangan}</div>
                </div>
                <div className="flex items-center gap-1.5">
                  {iz.status === 'menunggu' || iz.status === 'pending' ? (
                    <>
                      <Button size="sm" variant="success" disabled={reviewMut.isPending} onClick={() => reviewMut.mutate({ id: iz.id, keputusan: 'disetujui' })}>
                        <Check size={12} /> Setujui
                      </Button>
                      <Button size="sm" variant="danger" disabled={reviewMut.isPending} onClick={() => reviewMut.mutate({ id: iz.id, keputusan: 'ditolak' })}>
                        <X size={12} /> Tolak
                      </Button>
                    </>
                  ) : (
                    <Badge tone={iz.status === 'disetujui' ? 'success' : 'danger'}>{iz.status}</Badge>
                  )}
                </div>
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}
