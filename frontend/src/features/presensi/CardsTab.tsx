import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CreditCard, Printer, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { QrCodeView, QueryError, TabEmpty } from './PresensiShared'
import type { CardsData } from './types'

const selectClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

export default function CardsTab({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [classId, setClassId] = useState(0)
  const [search, setSearch] = useState('')
  const [printing, setPrinting] = useState<'students' | 'classes' | null>(null)
  const [regenerate, setRegenerate] = useState(false)
  const query = useQuery({ queryKey: ['presensi-cards', classId, search], queryFn: async () => {
    const qs = new URLSearchParams(); if (classId) qs.set('id_kelas', String(classId)); if (search) qs.set('q', search)
    return (await apiFetch<CardsData>(`/presensi/cards?${qs}`)).data
  } })
  const regenerateMut = useMutation({ mutationFn: () => apiFetch('/presensi/cards/regenerate-token', { method: 'POST', body: classId ? { id_kelas: classId } : {} }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['presensi-cards'] }); setRegenerate(false); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  if (query.isLoading) return <div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" />
  if (!query.data) return <><QueryError error={query.error} /><TabEmpty title="Kartu pelajar belum tersedia" /></>
  const data = query.data
  return <div className="space-y-4">
    <QueryError error={query.error} />
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><CreditCard size={16} /> Kartu Pelajar & QR Kelas</span><div className="flex flex-wrap gap-2"><Button size="sm" variant="outline" onClick={() => setPrinting('students')}><Printer size={13} /> Cetak Kartu</Button><Button size="sm" variant="outline" onClick={() => setPrinting('classes')}><Printer size={13} /> Cetak QR Kelas</Button>{boot.user.permissions.presensi.manage && <Button size="sm" variant="outline" onClick={() => setRegenerate(true)}><RefreshCw size={13} /> Acak Token</Button>}</div></CardHeader>
      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] p-3"><Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Cari nama atau NIS…" className="min-w-[220px] flex-1" /><select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={`${selectClass} w-56`}><option value={0}>Semua Kelas</option>{data.kelas_list.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></div>
      <DataTable rows={data.students} getRowKey={(row) => row.id_siswa} emptyTitle="Belum ada siswa dalam rombel" columns={[
        { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis} / {row.nisn}</div></div> },
        { key: 'kelas', header: 'Kelas', render: (row) => <Badge tone="info">{row.nama_kelas || '-'}</Badge> },
        { key: 'qr', header: 'QR', render: (row) => <QrCodeView text={row.qr_payload} size={64} /> },
        { key: 'barcode', header: 'Barcode', render: (row) => <code className="text-xs">{row.barcode_value}</code> },
      ]} />
    </Card>
    <Card><CardHeader>QR Dinding Kelas</CardHeader><div className="grid gap-3 p-3 sm:grid-cols-2 lg:grid-cols-3">{data.kelas_list.filter((item) => !classId || item.id_kelas === classId).map((item) => <div key={item.id_kelas} className="flex items-center gap-3 rounded-xl border border-[var(--border)] p-3"><QrCodeView text={item.qr_payload} size={88} /><div><strong>{item.nama_kelas}</strong><div className="text-xs text-[var(--muted)]">{item.wali_kelas || 'Wali belum ditetapkan'}</div><code className="text-[10px]">{item.token}</code></div></div>)}</div></Card>
    <ConfirmDialog open={regenerate} onClose={() => setRegenerate(false)} onConfirm={() => regenerateMut.mutate()} title="Acak Ulang Token QR Kelas?" description="Token lama akan tidak valid. Cetak ulang QR yang tampil setelah proses ini." confirmLabel="Acak Token" loading={regenerateMut.isPending} />
    {printing && <div id="presensi-print" className="fixed inset-0 z-[60] overflow-auto bg-white p-6 text-black print:static print:p-0"><div className="print-hidden mb-4 flex justify-between"><strong>Pratinjau Cetak</strong><div className="flex gap-2"><Button variant="outline" onClick={() => setPrinting(null)}>Tutup</Button><Button onClick={() => window.print()}>Cetak</Button></div></div>
      {printing === 'students' ? <div className="grid grid-cols-2 gap-3">{data.students.map((student) => <div key={student.id_siswa} className="flex items-center gap-3 rounded-lg border border-black p-3"><div><strong className="text-sm">{student.nama}</strong><div className="text-xs">{student.nis} / {student.nisn}</div><div className="text-xs">{student.nama_kelas || '-'}</div></div><QrCodeView text={student.qr_payload} size={96} /></div>)}</div> : <div className="grid grid-cols-2 gap-4">{data.kelas_list.filter((item) => !classId || item.id_kelas === classId).map((item) => <div key={item.id_kelas} className="flex flex-col items-center rounded-lg border border-black p-4"><strong>{item.nama_kelas}</strong><QrCodeView text={item.qr_payload} size={180} /><div className="text-xs">Presensi KBM • {item.wali_kelas || '-'}</div></div>)}</div>}
    </div>}
  </div>
}
