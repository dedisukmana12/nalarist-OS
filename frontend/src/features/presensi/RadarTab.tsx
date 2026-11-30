import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, ClipboardCheck, QrCode, Radio, Search, ShieldAlert, X } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { QueryError, TabEmpty } from './PresensiShared'
import type { GateLog, IzinRow, PresensiOverview } from './types'

export default function RadarTab({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const [decision, setDecision] = useState<{ row: IzinRow; value: 'disetujui' | 'ditolak' } | null>(null)
  const query = useQuery({ queryKey: ['presensi-overview'], queryFn: async () => (await apiFetch<PresensiOverview>('/presensi/overview')).data })
  const review = useMutation({
    mutationFn: (value: { row: IzinRow; value: 'disetujui' | 'ditolak' }) => apiFetch('/presensi/izin/review', { method: 'POST', body: { id: value.row.id, keputusan: value.value } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['presensi-overview'] }); setDecision(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const data = query.data
  const logs = useMemo(() => {
    const rows = data?.recent_logs ?? []
    const term = search.toLowerCase()
    return term ? rows.filter((row) => `${row.nama} ${row.nis} ${row.nama_kelas ?? ''}`.toLowerCase().includes(term)) : rows
  }, [data, search])
  if (query.isLoading) return <div className="space-y-3"><div className="h-24 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" /><div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" /></div>
  if (!data) return <><QueryError error={query.error} /><TabEmpty title="Data presensi belum tersedia" /></>
  const stats = data.gate_stats
  return <div className="space-y-4">
    <QueryError error={query.error} />
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {[
        ['Hadir Gerbang', (stats.hadir_tepat ?? 0) + (stats.hadir_telat ?? 0), `Terlambat: ${stats.hadir_telat ?? 0}`],
        ['Izin / Sakit', (stats.izin_sakit ?? 0) + (stats.izin_pulang ?? 0), `Tanpa keterangan: ${stats.tanpa_keterangan ?? 0}`],
        ['Belum Scan', stats.belum_scan ?? 0, `Sudah pulang: ${stats.sudah_pulang ?? 0}`],
        ['Antrean WA', data.wa_stats.antri ?? 0, `Terkirim: ${data.wa_stats.terkirim ?? 0}`],
      ].map(([label, value, hint]) => <Card key={String(label)} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div><div className="text-xs text-[var(--muted)]">{hint}</div></Card>)}
    </div>
    <Card>
      <CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><Radio size={15} /> Radar KBM Jam ke-{data.jam_ke}</span><Button size="sm" variant="outline" onClick={() => query.refetch()}>Muat ulang</Button></CardHeader>
      <div className="grid gap-3 p-3 sm:grid-cols-2 lg:grid-cols-3">
        {data.radar.cards.length === 0 ? <TabEmpty title="Tidak ada sesi KBM terjadwal" description="Radar akan menampilkan kelas saat jadwal dan check-in tersedia." /> : data.radar.cards.map((card) => <div key={card.id_kelas} className="rounded-xl border border-[var(--border)] p-3"><div className="flex items-center justify-between gap-2"><strong>{card.nama_kelas}</strong><Badge tone={card.state.includes('hadir') ? 'success' : card.state.includes('telat') ? 'warning' : 'danger'}>{card.label}</Badge></div><div className="mt-1 text-xs text-[var(--muted)]">{card.nama_mapel} • {card.nama_guru}</div><div className="text-xs text-[var(--muted)]">{card.jadwal_mulai}–{card.jadwal_selesai}</div></div>)}
      </div>
    </Card>
    {(data.safety_truancy?.length ?? 0) > 0 && <Card className="border-amber-300 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/30"><CardHeader className="flex items-center gap-2 text-amber-800 dark:text-amber-300"><ShieldAlert size={16} /> Peringatan Radar Bolos ({data.safety_truancy?.length})</CardHeader><div className="divide-y divide-amber-300/40">{data.safety_truancy?.map((row) => <div key={row.id} className="py-2 text-xs"><b>{row.nama}</b> • {row.nama_kelas || '-'} • Jam {row.jam_ke} • {row.nama_mapel || 'KBM'} • <Badge tone="warning">{row.status_kbm}</Badge><div className="mt-1 text-[var(--muted)]">{row.detected_at}</div></div>)}</div></Card>}
    {boot.user.permissions.presensi.manage && <>
      <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><QrCode size={15} /> Log Gerbang</span><div className="relative w-56"><Search size={13} className="absolute left-2.5 top-1/2 -translate-y-1/2 text-[var(--muted)]" /><Input className="pl-7" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Cari siswa…" /></div></CardHeader>
        <DataTable<GateLog> rows={logs} getRowKey={(row) => row.id} emptyTitle="Belum ada log gerbang" columns={[
          { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis}</div></div> },
          { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas || '-' },
          { key: 'waktu', header: 'Waktu', render: (row) => row.waktu },
          { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'terlambat' ? 'warning' : 'success'}>{row.status.replace(/_/g, ' ')}</Badge> },
          { key: 'wa', header: 'WA', render: (row) => row.wa_queued ? <Badge tone="info">Antrean</Badge> : '-' },
        ]} />
      </Card>
      <Card><CardHeader className="flex items-center gap-2"><ClipboardCheck size={15} /> Izin Orang Tua</CardHeader><div className="divide-y divide-[var(--border)]">
        {data.izin_ortu.length === 0 ? <TabEmpty title="Belum ada pengajuan izin" /> : data.izin_ortu.map((row) => <div key={row.id} className="flex flex-wrap items-center justify-between gap-3 p-3"><div><strong>{row.nama}</strong><span className="text-xs text-[var(--muted)]"> • {row.nama_kelas || '-'}</span><div className="text-xs text-[var(--muted)]">{row.jenis_izin} • {row.tanggal_mulai} s/d {row.tanggal_selesai} • {row.keterangan || '-'}</div></div><div className="flex gap-1.5">{row.status_persetujuan === 'menunggu' ? <><Button size="sm" variant="success" onClick={() => setDecision({ row, value: 'disetujui' })}><Check size={12} /> Setujui</Button><Button size="sm" variant="danger" onClick={() => setDecision({ row, value: 'ditolak' })}><X size={12} /> Tolak</Button></> : <Badge tone={row.status_persetujuan === 'disetujui' ? 'success' : 'danger'}>{row.status_persetujuan}</Badge>}</div></div>)}
      </div></Card>
    </>}
    <ConfirmDialog open={Boolean(decision)} onClose={() => setDecision(null)} onConfirm={() => decision && review.mutate(decision)} title={decision?.value === 'disetujui' ? 'Setujui Izin?' : 'Tolak Izin?'} description={decision ? `${decision.row.nama}: ${decision.row.jenis_izin}, ${decision.row.tanggal_mulai} s/d ${decision.row.tanggal_selesai}` : ''} confirmLabel={decision?.value === 'disetujui' ? 'Setujui' : 'Tolak'} loading={review.isPending} />
  </div>
}
