import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookOpenCheck, ClipboardList } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import { FormField, inputClass, selectClass } from '../master/MasterShared'
import { QueryError, TabEmpty } from './PresensiShared'
import type { KbmContext, KbmDetail, KbmJournal } from './types'

const CheckinSchema = z.object({
  id_jadwal: z.number().int().positive('Pilih jadwal KBM'),
  qr_kelas: z.string().trim(),
  qr_pengurus: z.string().trim(),
  metode_validasi: z.enum(['double_lock', 'qr_kelas', 'piket_tugas']),
  topik: z.string().trim().max(255),
}).superRefine((value, context) => {
  if (value.metode_validasi !== 'piket_tugas' && value.qr_kelas === '') context.addIssue({ code: z.ZodIssueCode.custom, path: ['qr_kelas'], message: 'QR kelas wajib dipindai' })
})
type CheckinForm = z.infer<typeof CheckinSchema>

export default function KbmTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [journalId, setJournalId] = useState(0)
  const query = useQuery({ queryKey: ['presensi-kbm-context'], queryFn: async () => (await apiFetch<KbmContext>('/presensi/kbm/context')).data })
  const { register, handleSubmit, reset, formState: { errors } } = useForm<CheckinForm>({ resolver: zodResolver(CheckinSchema), defaultValues: { id_jadwal: 0, qr_kelas: '', qr_pengurus: '', metode_validasi: 'double_lock', topik: '' } })
  const checkin = useMutation({
    mutationFn: (values: CheckinForm) => {
      const schedule = query.data?.schedules.find((item) => item.id_jadwal === values.id_jadwal)
      return apiFetch('/presensi/kbm/checkin', { method: 'POST', body: { ...values, id_kelas: schedule?.id_kelas ?? 0, id_mapel: schedule?.id_mapel ?? 0, jam_ke: schedule?.jam_ke ?? 1 } })
    },
    onSuccess: (response) => { reset(); qc.invalidateQueries({ queryKey: ['presensi-kbm-context'] }); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  if (query.isLoading) return <div className="h-64 animate-pulse rounded-xl bg-black/5 dark:bg-white/5" />
  if (!query.data) return <><QueryError error={query.error} /><TabEmpty title="Jadwal KBM belum tersedia" /></>
  const data = query.data
  return <div className="space-y-4">
    <QueryError error={query.error} />
    <Card><CardHeader className="flex items-center gap-2"><BookOpenCheck size={16} /> Check-in Mengajar</CardHeader><form onSubmit={handleSubmit((values) => checkin.mutate(values))} className="space-y-3 p-4">
      <div className="grid gap-3 sm:grid-cols-2"><FormField label="Jadwal / Kelas" error={errors.id_jadwal?.message}><select {...register('id_jadwal', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih jadwal</option>{data.schedules.map((item) => <option key={item.id_jadwal} value={item.id_jadwal}>{item.nama_kelas} • {item.nama_mapel} • Jam {item.jam_ke}</option>)}</select></FormField><FormField label="Metode Validasi"><select {...register('metode_validasi')} className={selectClass}><option value="double_lock">Double Lock (QR Kelas + Pengurus)</option><option value="qr_kelas">QR Kelas</option>{data.can_override && <option value="piket_tugas">Piket Tugas</option>}</select></FormField></div>
      <div className="grid gap-3 sm:grid-cols-2"><FormField label="QR Dinding Kelas" error={errors.qr_kelas?.message}><Input {...register('qr_kelas')} placeholder="NOS-K|…" /></FormField><FormField label="QR Kartu Pengurus" error={errors.qr_pengurus?.message}><Input {...register('qr_pengurus')} placeholder="NOS-S|…" /></FormField></div>
      <FormField label="Topik Awal" error={errors.topik?.message}><Input {...register('topik')} /></FormField>
      <div className="flex justify-end"><Button type="submit" disabled={checkin.isPending}>Check-in & Buka Jurnal</Button></div>
    </form></Card>
    <Card><CardHeader className="flex items-center gap-2"><ClipboardList size={16} /> Jurnal KBM Hari Ini</CardHeader><DataTable<KbmJournal> rows={data.today_jurnals} getRowKey={(row) => row.id} emptyTitle="Belum ada jurnal KBM hari ini" columns={[
      { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas }, { key: 'mapel', header: 'Mapel', render: (row) => row.nama_mapel || '-' }, { key: 'guru', header: 'Guru', render: (row) => row.nama_guru }, { key: 'jam', header: 'Jam', render: (row) => row.jam_ke }, { key: 'topik', header: 'Topik', render: (row) => row.topik || '-' }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'hadir' ? 'success' : 'warning'}>{row.status}</Badge> }, { key: 'aksi', header: 'Aksi', render: (row) => <Button size="sm" variant="outline" onClick={() => setJournalId(row.id)}>Buka Jurnal</Button> },
    ]} /></Card>
    {journalId > 0 && <JournalDialog open onClose={() => setJournalId(0)} journalId={journalId} />}
  </div>
}

function JournalDialog({ open, onClose, journalId }: { open: boolean; onClose: () => void; journalId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [topic, setTopic] = useState('')
  const [note, setNote] = useState('')
  const [idPerangkatModul, setIdPerangkatModul] = useState<number | null>(null)
  const [statuses, setStatuses] = useState<Record<number, string>>({})
  const query = useQuery({ queryKey: ['presensi-kbm-detail', journalId], queryFn: async () => (await apiFetch<KbmDetail>(`/presensi/kbm/detail?id_jurnal=${journalId}`)).data, enabled: open })
  
  // Fetch Modul Ajar options when journal detail is loaded
  const modulQuery = useQuery({
    queryKey: ['modul-ajar-options', query.data?.id_mapel, query.data?.id_kelas],
    queryFn: async () => {
      if (!query.data?.id_mapel) return { modul_ajar_options: [] }
      return apiFetch<{ modul_ajar_options: Array<{ id: number; judul: string; tingkat: string; fase: string; nama_mapel: string }> }>(
        `/presensi/modul-ajar-options?id_mapel=${query.data.id_mapel}`
      )
    },
    enabled: Boolean(query.data?.id_mapel)
  })
  
  useEffect(() => { 
    if (query.data) { 
      setTopic(query.data.topik ?? ''); 
      setNote(query.data.catatan_kbm ?? ''); 
      setIdPerangkatModul((query.data as any).id_perangkat_modul || null);
      setStatuses(Object.fromEntries(query.data.siswa_list.map((row) => [row.id_siswa, row.status]))) 
    } 
  }, [query.data])
  
  const save = useMutation({
    mutationFn: () => apiFetch('/presensi/kbm/save', { method: 'POST', body: { id_jurnal: journalId, topik: topic, catatan_kbm: note, status_siswa: statuses, id_perangkat_modul: idPerangkatModul } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['presensi-kbm-context'] }); qc.invalidateQueries({ queryKey: ['presensi-kbm-detail', journalId] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} wide title={`Jurnal KBM #${journalId}`}><div className="space-y-3">
    <QueryError error={query.error} />
    {query.data && <><div className="text-xs text-[var(--muted)]">{query.data.nama_kelas} • {query.data.nama_mapel} • {query.data.nama_guru} • Jam {query.data.jam_ke}</div><FormField label="Modul Ajar Terkait (Opsional)"><select value={idPerangkatModul ?? ''} onChange={(event) => setIdPerangkatModul(event.target.value ? Number(event.target.value) : null)} className={selectClass} disabled={modulQuery.isLoading}><option value="">-- Tidak terkait Modul Ajar / Ad-hoc --</option>{(modulQuery.data && 'data' in modulQuery.data ? modulQuery.data.data.modul_ajar_options : modulQuery.data?.modul_ajar_options ?? []).map((modul: { id: number; judul: string; tingkat: string; fase: string }) => <option key={modul.id} value={modul.id}>{modul.judul} (Tingkat {modul.tingkat}, Fase {modul.fase})</option>)}</select>{modulQuery.isLoading && <span className="text-xs text-[var(--muted)]">Memuat daftar Modul Ajar...</span>}</FormField><FormField label="Topik / Materi"><Input value={topic} onChange={(event) => setTopic(event.target.value)} /></FormField><FormField label="Catatan KBM"><Textarea value={note} onChange={(event) => setNote(event.target.value)} rows={3} /></FormField><DataTable rows={query.data.siswa_list} getRowKey={(row) => row.id_siswa} emptyTitle="Belum ada siswa" columns={[
      { key: 'nama', header: 'Siswa', render: (row) => <div><strong>{row.nama}</strong><div className="text-xs text-[var(--muted)]">{row.nis}</div></div> },
      { key: 'status', header: 'Kehadiran', render: (row) => <select value={statuses[row.id_siswa] ?? row.status} onChange={(event) => setStatuses((current) => ({ ...current, [row.id_siswa]: event.target.value }))} className={inputClass}><option value="hadir">Hadir</option><option value="sakit">Sakit</option><option value="izin">Izin</option><option value="alfa">Alfa</option><option value="bolos">Bolos</option><option value="dispen">Dispen</option></select> },
    ]} /><div className="flex justify-end"><Button onClick={() => save.mutate()} disabled={save.isPending}>Simpan Jurnal</Button></div></>}
  </div></Dialog>
}
