import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Download, FileSpreadsheet, Printer } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Card, CardHeader, Skeleton } from '../../components/ui/ui'
import type { RaporBatchReport, RaporLeger, RaporOptions, RaporReport } from './types'
import { LegerPrintView, RaporBulkPrintView, RaporPrintView } from './RaporPrintView'

type PrintRequest =
  | { kind: 'report'; studentId: number; type: 'pts' | 'akhir' }
  | { kind: 'batch'; type: 'pts' | 'akhir' }
  | { kind: 'leger'; type: 'leger' | 'dkn' }
  | null

export function CetakEksporTab({ options, reportLabel }: { options: RaporOptions; reportLabel: string }) {
  const defaultFormat = options.settings?.effective_track === 'madrasah_kemenag' ? 'rdm_pas' : 'erapor_km'
  const [classId, setClassId] = useState(''); const [mapelId, setMapelId] = useState(''); const [studentId, setStudentId] = useState(''); const [source, setSource] = useState('km'); const [format, setFormat] = useState(defaultFormat); const [request, setRequest] = useState<PrintRequest>(null)
  const students = options.students.filter((student) => Number(student.id_kelas) === Number(classId))
  const reportQuery = useQuery({ queryKey: ['rapor-report', request?.kind === 'report' ? request.studentId : '', request?.kind === 'report' ? request.type : ''], queryFn: async () => apiFetch<RaporReport>(`/rapor/print/report?id_siswa=${request?.kind === 'report' ? request.studentId : ''}&type=${request?.kind === 'report' ? request.type : ''}`), enabled: request?.kind === 'report' })
  const batchQuery = useQuery({ queryKey: ['rapor-batch', classId, request?.kind === 'batch' ? request.type : ''], queryFn: async () => apiFetch<RaporBatchReport>(`/rapor/print/report-class?id_kelas=${classId}&type=${request?.kind === 'batch' ? request.type : 'akhir'}`), enabled: request?.kind === 'batch' && Boolean(classId) })
  const legerQuery = useQuery({ queryKey: ['rapor-leger', classId, mapelId, request?.kind === 'leger' ? request.type : ''], queryFn: async () => apiFetch<RaporLeger>(`/rapor/print/leger?id_kelas=${classId}&id_mapel=${mapelId}&type=${request?.kind === 'leger' ? request.type : 'leger'}`), enabled: request?.kind === 'leger' && Boolean(classId) })
  const exportBase = `/rapor/export/rdm?id_kelas=${classId || options.kelas[0]?.id_kelas}&id_mapel=${mapelId || options.mapel[0]?.id_mapel}&source=${source}&format=${format}`
  const activeError = reportQuery.error || batchQuery.error || legerQuery.error
  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex items-center gap-2"><Printer size={16} /> Cetak Rapor, Leger & DKN</CardHeader>
        <div className="grid gap-2 p-3 md:grid-cols-3">
          <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={classId} onChange={(event) => { setClassId(event.target.value); setStudentId(''); setRequest(null) }}><option value="">Pilih kelas</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
          <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={mapelId} onChange={(event) => setMapelId(event.target.value)}><option value="">Semua mapel</option>{options.mapel.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select>
          <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={studentId} onChange={(event) => setStudentId(event.target.value)}><option value="">Pilih siswa</option>{students.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} — {item.nis}</option>)}</select>
        </div>
        <div className="flex flex-wrap gap-2 border-t border-[var(--border)] p-3">
          <Button size="sm" variant="outline" disabled={!studentId} onClick={() => setRequest({ kind: 'report', studentId: Number(studentId), type: 'pts' })}>Rapor PTS</Button>
          <Button size="sm" variant="outline" disabled={!studentId} onClick={() => setRequest({ kind: 'report', studentId: Number(studentId), type: 'akhir' })}>Rapor Akhir</Button>
          <Button size="sm" disabled={!classId} onClick={() => setRequest({ kind: 'batch', type: 'akhir' })}><Printer size={13} /> Cetak 1 Kelas (Akhir)</Button>
          <Button size="sm" variant="outline" disabled={!classId} onClick={() => setRequest({ kind: 'batch', type: 'pts' })}><Printer size={13} /> Cetak 1 Kelas (PTS)</Button>
          <Button size="sm" variant="outline" disabled={!classId} onClick={() => setRequest({ kind: 'leger', type: 'leger' })}>Leger Nilai</Button>
          <Button size="sm" variant="outline" disabled={!classId} onClick={() => setRequest({ kind: 'leger', type: 'dkn' })}>DKN</Button>
        </div>
      </Card>
      <Card>
        <CardHeader className="flex items-center gap-2"><FileSpreadsheet size={16} /> Ekspor {reportLabel}</CardHeader>
        <div className="grid gap-2 p-3 md:grid-cols-2">
          <label className="text-xs font-semibold">Sumber Nilai<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={source} onChange={(event) => setSource(event.target.value)}><option value="km">Kurikulum Merdeka</option><option value="rapor">Rapor K-2013</option><option value="gabungan">Gabungan</option><option value="cbt">CBT</option></select></label>
          <label className="text-xs font-semibold">Format<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={format} onChange={(event) => setFormat(event.target.value)}><option value="erapor_km">e-Rapor Kurikulum Merdeka</option><option value="rdm_pas">RDM PAS / Akhir</option><option value="rdm_harian">RDM Nilai Harian</option><option value="rdm_keterampilan">RDM Keterampilan</option><option value="rdm_master_siswa">Master Siswa RDM</option></select></label>
        </div>
        <div className="flex flex-wrap gap-2 border-t border-[var(--border)] p-3">
          <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold" href={`/api/v1${exportBase}`}><FileSpreadsheet size={14} /> Unduh XLSX</a>
          <a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold" href={`/api/v1${exportBase}&file=csv`}><Download size={14} /> Unduh CSV</a>
        </div>
      </Card>
      {(reportQuery.isLoading || batchQuery.isLoading || legerQuery.isLoading) && <Skeleton className="h-64" />}
      {reportQuery.data && request?.kind === 'report' && <RaporPrintView report={reportQuery.data.data} onClose={() => setRequest(null)} />}
      {batchQuery.data && request?.kind === 'batch' && <RaporBulkPrintView batch={batchQuery.data.data} onClose={() => setRequest(null)} />}
      {legerQuery.data && request?.kind === 'leger' && <LegerPrintView leger={legerQuery.data.data} onClose={() => setRequest(null)} />}
      {activeError && <div className="rounded-xl bg-red-500/10 p-3 text-sm font-semibold text-red-600">{(activeError as Error).message}</div>}
    </div>
  )
}
