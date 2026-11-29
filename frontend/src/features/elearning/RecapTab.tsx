import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { BarChart3, Download, Printer } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { FormField, QueryError, formatDateTime, selectClass } from './ElearningShared'
import type { DailyGradeRow, ElearningOverview, RecapData } from './types'

export default function RecapTab({ options }: { options: ElearningOverview }) {
  const today = new Date().toISOString().slice(0, 10)
  const [start, setStart] = useState(`${today.slice(0, 8)}01`)
  const [end, setEnd] = useState(today)
  const [classId, setClassId] = useState(0)
  const [mapelId, setMapelId] = useState(0)
  const params = new URLSearchParams({ tanggal_mulai: start, tanggal_selesai: end, id_kelas: String(classId), id_mapel: String(mapelId) })
  const query = useQuery({ queryKey: ['elearning-recap', start, end, classId, mapelId], queryFn: async () => (await apiFetch<RecapData>(`/elearning/recap?${params.toString()}`)).data })
  const data = query.data
  const totalActivities = data?.attendance.reduce((sum, row) => sum + Number(row.total_aktivitas || 0), 0) ?? 0
  const completed = data?.attendance.reduce((sum, row) => sum + Number(row.tugas_selesai || 0), 0) ?? 0
  const scored = data?.attendance.filter((row) => row.rata_nilai !== null) ?? []
  const average = scored.length ? scored.reduce((sum, row) => sum + Number(row.rata_nilai || 0), 0) / scored.length : 0
  const pValues = (row: DailyGradeRow) => [row.p1, row.p2, row.p3, row.p4, row.p5, row.p6, row.p7, row.p8].filter(Boolean).join(', ') || '-'
  const kValues = (row: DailyGradeRow) => [row.k1, row.k2, row.k3, row.k4, row.k5, row.k6, row.k7, row.k8].filter(Boolean).join(', ') || '-'

  return <div className="space-y-4">
    <QueryError error={query.error} />
    <Card className="print-hidden">
      <CardHeader className="flex items-center gap-2"><BarChart3 size={16} /> Filter Rekap E-Learning</CardHeader>
      <div className="grid gap-3 p-3 sm:grid-cols-2 lg:grid-cols-5">
        <FormField label="Tanggal Mulai"><Input type="date" value={start} max={end} onChange={(event) => setStart(event.target.value)} /></FormField>
        <FormField label="Tanggal Selesai"><Input type="date" value={end} min={start} onChange={(event) => setEnd(event.target.value)} /></FormField>
        <FormField label="Kelas"><select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={selectClass}><option value={0}>Semua kelas</option>{options.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
        <FormField label="Mapel"><select value={mapelId} onChange={(event) => setMapelId(Number(event.target.value))} className={selectClass}><option value={0}>Semua mapel</option>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
        <div className="flex items-end gap-2"><Button variant="outline" onClick={() => window.location.assign(`/api/v1/elearning/recap/export?${params.toString()}`)}><Download size={14} /> CSV</Button><Button variant="outline" onClick={() => window.print()}><Printer size={14} /> Cetak</Button></div>
      </div>
    </Card>

    <div id="elearning-print" className="space-y-4">
      <div className="hidden print:block"><h1 className="text-xl font-extrabold">Rekap E-Learning</h1><p>{start} s.d. {end}</p></div>
      <div className="grid gap-3 sm:grid-cols-3">
        {[{ label: 'Total Aktivitas', value: totalActivities }, { label: 'Tugas Selesai', value: completed }, { label: 'Rata-rata Nilai', value: average.toFixed(1) }].map((item) => <Card key={item.label} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{item.label}</div><div className="mt-1 text-2xl font-extrabold">{item.value}</div></Card>)}
      </div>
      <Card><CardHeader>Kehadiran &amp; Aktivitas E-Learning</CardHeader><DataTable rows={data?.attendance ?? []} getRowKey={(row) => `${row.id_siswa}-${row.nama_kelas}`} loading={query.isLoading} emptyTitle="Belum ada aktivitas pada rentang ini" columns={[
        { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis}</div></div> },
        { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas },
        { key: 'aktivitas', header: 'Total Aktivitas', render: (row) => row.total_aktivitas },
        { key: 'selesai', header: 'Tugas Selesai', render: (row) => row.tugas_selesai },
        { key: 'nilai', header: 'Rata-rata Nilai', render: (row) => row.rata_nilai ?? '-' },
        { key: 'terakhir', header: 'Aktivitas Terakhir', render: (row) => formatDateTime(row.aktivitas_terakhir) },
      ]} /></Card>
      <Card><CardHeader>Nilai Tugas / Harian</CardHeader><DataTable<DailyGradeRow> rows={data?.grades ?? []} getRowKey={(row) => row.id_nilai_harian} loading={query.isLoading} emptyTitle="Belum ada nilai harian" columns={[
        { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis}</div></div> },
        { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas },
        { key: 'mapel', header: 'Mapel', render: (row) => row.nama_mapel },
        { key: 'p', header: 'P', render: pValues }, { key: 'pr', header: 'Rata-rata P', render: (row) => row.p_rata_rata || '-' },
        { key: 'k', header: 'K', render: kValues }, { key: 'kr', header: 'Rata-rata K', render: (row) => row.k_rata_rata || '-' },
      ]} /></Card>
    </div>
  </div>
}
