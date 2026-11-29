import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { ClipboardCheck, Paperclip } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable, type PaginationState } from '../../components/ui/DataTable'
import { GradeDialog } from './GradeDialog'
import { FormField, QueryError, formatDateTime, selectClass } from './ElearningShared'
import type { DailyGradeRow, ElearningOverview, MaterialRow, SubmissionData, SubmissionRow } from './types'

export default function SubmissionsTab({ options }: { options: ElearningOverview }) {
  const [classId, setClassId] = useState(0)
  const [mapelId, setMapelId] = useState(0)
  const [idKjm, setIdKjm] = useState('')
  const [page, setPage] = useState(1)
  const [grading, setGrading] = useState<SubmissionRow | null>(null)
  const materialsQuery = useQuery({
    queryKey: ['elearning-materials', 'submission-options'],
    queryFn: async () => (await apiFetch<{ items: MaterialRow[] }>('/elearning/materials?per_page=100')).data,
  })
  const schedules = (materialsQuery.data?.items ?? []).flatMap((material) => material.kelas_list.map((schedule) => ({
    ...schedule,
    judul_materi: material.judul_materi,
    id_mapel: material.id_mapel,
    nama_mapel: material.nama_mapel,
    jenis: material.jenis,
  }))).filter((item) => (!classId || item.id_kelas === classId) && (!mapelId || item.id_mapel === mapelId))
  const selected = schedules.find((item) => item.id_kjm === idKjm)
  const submissionsQuery = useQuery({
    queryKey: ['elearning-submissions', idKjm, page],
    queryFn: async () => apiFetch<SubmissionData>(`/elearning/submissions?id_kjm=${encodeURIComponent(idKjm)}&page=${page}&per_page=20`),
    enabled: Boolean(idKjm),
  })
  const gradesQuery = useQuery({
    queryKey: ['elearning-grades', selected?.id_kelas, selected?.id_mapel],
    queryFn: async () => (await apiFetch<{ items: DailyGradeRow[] }>(`/elearning/grades?id_kelas=${selected?.id_kelas || 0}&id_mapel=${selected?.id_mapel || 0}`)).data,
    enabled: Boolean(selected),
  })
  const submissions = submissionsQuery.data?.data.items ?? []
  const activeStudents = new Set(submissionsQuery.data?.data.active_student_ids ?? submissions.map((row) => row.id_siswa))
  const waiting = (submissionsQuery.data?.data.students ?? []).filter((student) => !activeStudents.has(student.id_siswa))
  const meta = submissionsQuery.data?.meta
  const pagination: PaginationState = { page, totalPages: meta?.total_pages ?? 1, total: meta?.total, perPage: meta?.per_page, onPageChange: setPage }
  const pValues = (row: DailyGradeRow) => [row.p1, row.p2, row.p3, row.p4, row.p5, row.p6, row.p7, row.p8].filter(Boolean).join(', ') || '-'
  const kValues = (row: DailyGradeRow) => [row.k1, row.k2, row.k3, row.k4, row.k5, row.k6, row.k7, row.k8].filter(Boolean).join(', ') || '-'

  return <div className="space-y-4">
    <QueryError error={materialsQuery.error} />
    <QueryError error={submissionsQuery.error} />
    <QueryError error={gradesQuery.error} />
    <Card>
      <CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><ClipboardCheck size={16} /> Status Pengumpulan &amp; Nilai Harian</span><span className="text-xs text-[var(--muted)]">Pilih jadwal materi/tugas untuk memantau aktivitas siswa.</span></CardHeader>
      <div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-3">
        <FormField label="Kelas"><select value={classId} onChange={(event) => { setClassId(Number(event.target.value)); setIdKjm(''); setPage(1) }} className={selectClass}><option value={0}>Semua kelas</option>{options.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
        <FormField label="Mapel"><select value={mapelId} onChange={(event) => { setMapelId(Number(event.target.value)); setIdKjm(''); setPage(1) }} className={selectClass}><option value={0}>Semua mapel</option>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
        <FormField label="Materi / Tugas Terjadwal"><select value={idKjm} onChange={(event) => { setIdKjm(event.target.value); setPage(1) }} className={selectClass}><option value="">Pilih jadwal materi</option>{schedules.map((item) => <option key={item.id_kjm} value={item.id_kjm}>{item.judul_materi} • Kelas {item.id_kelas} • {item.jenis === 2 ? 'Tugas' : 'Materi'}</option>)}</select></FormField>
      </div>
      {idKjm ? <>
        <div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-3">
          <div className="rounded-lg bg-black/[0.03] p-3 text-xs dark:bg-white/[0.03]"><div className="text-[var(--muted)]">Siswa Kelas</div><strong className="text-xl">{submissionsQuery.data?.data.students.length ?? 0}</strong></div>
          <div className="rounded-lg bg-black/[0.03] p-3 text-xs dark:bg-white/[0.03]"><div className="text-[var(--muted)]">Aktivitas Tercatat</div><strong className="text-xl">{meta?.total ?? 0}</strong></div>
          <div className="rounded-lg bg-black/[0.03] p-3 text-xs dark:bg-white/[0.03]"><div className="text-[var(--muted)]">Belum Ada Aktivitas</div><strong className="text-xl">{waiting.length}</strong></div>
        </div>
        <DataTable<SubmissionRow> rows={submissions} getRowKey={(row) => row.id_log} loading={submissionsQuery.isLoading} emptyTitle="Belum ada aktivitas siswa" pagination={pagination} columns={[
          { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis}</div></div> },
          { key: 'status', header: 'Status', render: (row) => <Badge tone={row.finish_time ? 'success' : 'info'}>{row.finish_time ? 'Selesai / dikumpulkan' : 'Membaca / beraktivitas'}</Badge> },
          { key: 'waktu', header: 'Waktu', render: (row) => formatDateTime(row.finish_time || row.log_time) },
          { key: 'nilai', header: 'Nilai', render: (row) => row.nilai ?? '-' },
          { key: 'catatan', header: 'Umpan Balik', render: (row) => <span className="text-xs">{row.catatan || '-'}</span> },
          { key: 'jawaban', header: 'Jawaban', render: (row) => row.file ? <a href={`/api/v1/elearning/file?type=submission&id=${encodeURIComponent(row.id_log)}`} className="inline-flex text-teal-nos" aria-label="Unduh jawaban"><Paperclip size={15} /></a> : '-' },
          { key: 'aksi', header: 'Aksi', render: (row) => <Button size="sm" variant="outline" onClick={() => setGrading(row)}>Beri Nilai</Button> },
        ]} />
        {waiting.length > 0 && <div className="border-t border-[var(--border)] p-3 text-xs text-[var(--muted)]"><strong>Belum beraktivitas:</strong> {waiting.slice(0, 20).map((student) => student.nama).join(', ')}{waiting.length > 20 ? `, dan ${waiting.length - 20} lainnya` : ''}</div>}
      </> : <div className="p-8 text-center text-sm text-[var(--muted)]">Pilih materi/tugas terjadwal untuk menampilkan pengumpulan siswa.</div>}
    </Card>

    {selected && <Card><CardHeader>Rekap Nilai Harian • {selected.nama_mapel} • Kelas {selected.id_kelas}</CardHeader><DataTable<DailyGradeRow> rows={gradesQuery.data?.items ?? []} getRowKey={(row) => row.id_nilai_harian} loading={gradesQuery.isLoading} emptyTitle="Belum ada nilai harian" columns={[
      { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis}</div></div> },
      { key: 'p', header: 'Nilai P', render: pValues }, { key: 'pr', header: 'Rata-rata P', render: (row) => row.p_rata_rata ? `${row.p_rata_rata} (${row.p_predikat || '-'})` : '-' },
      { key: 'k', header: 'Nilai K', render: kValues }, { key: 'kr', header: 'Rata-rata K', render: (row) => row.k_rata_rata ? `${row.k_rata_rata} (${row.k_predikat || '-'})` : '-' },
      { key: 'jml', header: 'Jumlah', render: (row) => row.jml },
    ]} /></Card>}
    <GradeDialog open={Boolean(grading)} onClose={() => setGrading(null)} submission={grading} />
  </div>
}
