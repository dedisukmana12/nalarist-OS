import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Download } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { QueryError, TabEmpty } from './PresensiShared'
import type { RekapData, RekapGuru, RekapSiswa } from './types'

const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

export default function RekapTab() {
  const [month, setMonth] = useState(new Date().toISOString().slice(0, 7))
  const [classId, setClassId] = useState(0)
  const [studentId, setStudentId] = useState(0)
  const [start, setStart] = useState('')
  const [end, setEnd] = useState('')
  const [type, setType] = useState<'siswa' | 'guru'>('siswa')
  const query = useQuery({ queryKey: ['presensi-rekap', month, classId, studentId, start, end], queryFn: async () => {
    const qs = new URLSearchParams({ bulan: month }); if (classId) qs.set('id_kelas', String(classId)); if (studentId) qs.set('id_siswa', String(studentId)); if (start) qs.set('tanggal_mulai', start); if (end) qs.set('tanggal_selesai', end)
    return (await apiFetch<RekapData>(`/presensi/rekap?${qs}`)).data
  } })
  const data = query.data
  const exportUrl = `/api/v1/presensi/rekap/export?bulan=${encodeURIComponent(month)}&jenis=${type}${classId ? `&id_kelas=${classId}` : ''}${studentId ? `&id_siswa=${studentId}` : ''}${start ? `&tanggal_mulai=${start}` : ''}${end ? `&tanggal_selesai=${end}` : ''}`
  return <div className="space-y-4"><QueryError error={query.error} />
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span>Rekap Kehadiran & PKKM</span><div className="flex flex-wrap items-end gap-2"><label className="text-xs font-bold">Bulan<Input type="month" value={month} onChange={(event) => setMonth(event.target.value)} className="mt-1 w-40" /></label><label className="text-xs font-bold">Kelas<select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={`${selectClass} mt-1 w-40`}><option value={0}>Semua Kelas</option>{data?.kelas_list.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></label><label className="text-xs font-bold">Jenis<select value={type} onChange={(event) => setType(event.target.value as 'siswa' | 'guru')} className={`${selectClass} mt-1 w-32`}><option value="siswa">Siswa</option><option value="guru">Guru / PKKM</option></select></label><label className="text-xs font-bold">Siswa ID<Input type="number" value={studentId || ''} onChange={(event) => setStudentId(Number(event.target.value))} placeholder="Semua" className="mt-1 w-28" /></label><label className="text-xs font-bold">Dari<Input type="date" value={start} onChange={(event) => setStart(event.target.value)} className="mt-1 w-40" /></label><label className="text-xs font-bold">Sampai<Input type="date" value={end} onChange={(event) => setEnd(event.target.value)} className="mt-1 w-40" /></label><a href={exportUrl} className="inline-flex items-center gap-1 rounded-lg bg-teal-nos px-3 py-2 text-xs font-semibold text-white"><Download size={13} /> Export CSV</a></div></CardHeader>
      {query.isLoading ? <div className="p-6 text-sm text-[var(--muted)]">Memuat rekap…</div> : type === 'siswa' ? <DataTable<RekapSiswa> rows={data?.rekap_siswa ?? []} getRowKey={(row) => row.id_siswa} emptyTitle="Belum ada data rekap siswa" columns={[
        { key: 'nama', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis} • {row.nama_kelas || '-'}</div></div> },
        { key: 'tepat', header: 'Tepat', render: (row) => row.rekap_tepat }, { key: 'telat', header: 'Terlambat', render: (row) => row.rekap_telat }, { key: 'menit', header: 'Menit Telat', render: (row) => row.rekap_menit_telat }, { key: 'izin', header: 'Izin/Sakit', render: (row) => row.rekap_izin }, { key: 'pulang', header: 'Pulang', render: (row) => row.rekap_pulang }, { key: 'alfa', header: 'Alfa', render: (row) => row.rekap_alfa }, { key: 'bolos', header: 'Bolos KBM', render: (row) => row.rekap_bolos_kbm },
      ]} /> : <DataTable<RekapGuru> rows={data?.rekap_guru ?? []} getRowKey={(row) => row.id_guru} emptyTitle="Belum ada data PKKM" columns={[
        { key: 'guru', header: 'Guru', render: (row) => row.nama_guru }, { key: 'sesi', header: 'Sesi', render: (row) => row.total_sesi }, { key: 'tepat', header: 'Tepat', render: (row) => row.hadir_tepat }, { key: 'telat', header: 'Telat', render: (row) => row.hadir_telat }, { key: 'rata', header: 'Rata Menit', render: (row) => row.rata_menit_telat }, { key: 'kosong', header: 'Kelas Kosong', render: (row) => row.kelas_kosong }, { key: 'persen', header: 'Ketertiban', render: (row) => `${row.persen_ketertiban}%` },
      ]} />}
    </Card>
    {type === 'siswa' && <Card><CardHeader>Rekonsiliasi Sore — Belum Pulang</CardHeader>{data?.lapis2_sore.length === 0 ? <TabEmpty title="Tidak ada siswa yang perlu direkonsiliasi\" /> : <DataTable rows={data?.lapis2_sore ?? []} getRowKey={(row) => row.id} columns={[{ key: 'nama', header: 'Siswa', render: (row) => row.nama }, { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas || '-' }, { key: 'masuk', header: 'Waktu Masuk', render: (row) => row.waktu_masuk }]} />}</Card>}
  </div>
}
