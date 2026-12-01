import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarClock, CalendarRange, Plus, Pencil, Printer, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { printTables } from '../../lib/print'
import { Badge, Button, Card, CardHeader, EmptyState } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { AvailabilityDialog, KbmDialog, SlotDialog } from './ScheduleDialogs'
import { dayNames, FormField, QueryError, selectClass } from './ElearningShared'
import type { GuruAvailability, JadwalOverview, KbmConfigRow, ScheduleRow } from './types'

export default function ScheduleTab({ data }: { data: JadwalOverview }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [classId, setClassId] = useState(data.classes[0]?.id_kelas ?? 0)
  const [slotDialog, setSlotDialog] = useState<{ open: boolean; row?: ScheduleRow | null; day: number; slot: number }>({ open: false, day: 1, slot: 1 })
  const [kbmDialog, setKbmDialog] = useState<{ open: boolean; row?: KbmConfigRow | null }>({ open: false })
  const [availabilityOpen, setAvailabilityOpen] = useState(false)
  const [deletingAvailability, setDeletingAvailability] = useState<GuruAvailability | null>(null)
  const [deletingSlot, setDeletingSlot] = useState<ScheduleRow | null>(null)
  const [guruFilter, setGuruFilter] = useState(0)
  const kbmQuery = useQuery({ queryKey: ['jadwal-kbm'], queryFn: async () => (await apiFetch<{ items: KbmConfigRow[] }>('/jadwal/kbm')).data })
  const availabilityQuery = useQuery({
    queryKey: ['jadwal-availability', guruFilter],
    queryFn: async () => (await apiFetch<{ items: GuruAvailability[] }>(`/jadwal/availability${guruFilter ? `?id_guru=${guruFilter}` : ''}`)).data,
  })
  const deleteAvailability = useMutation({
    mutationFn: (id: number) => apiFetch('/jadwal/availability/delete', { method: 'POST', body: { id } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['jadwal-availability'] }); setDeletingAvailability(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const deleteSlot = useMutation({
    mutationFn: (id: number) => apiFetch('/jadwal/schedules/delete', { method: 'POST', body: { id_jadwal: id } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['jadwal-overview'] }); setDeletingSlot(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const activeDays = (data.config.hari_aktif || '1,2,3,4,5,6').split(',').map(Number).filter((day) => day >= 1 && day <= 7)
  const maxSlots = Math.max(data.config.jml_jam_hari || 8, ...data.schedules.filter((row) => row.id_kelas === classId).map((row) => row.jam_ke), 1)
  const rows = data.schedules.filter((row) => row.id_kelas === classId)
  const currentKbm = kbmQuery.data?.items.find((row) => row.id_kelas === classId)
  const classMap = new Map(data.classes.map((item) => [item.id_kelas, item.nama_kelas]))

  async function printInduk() {
    try {
      const { data: result } = await apiFetch<JadwalOverview>('/jadwal/print-induk')
      const days = (result.config.hari_aktif || '1,2,3,4,5,6').split(',').map(Number).filter((day) => day >= 1 && day <= 7)
      const sections = result.classes.map((kelas) => {
        const classRows = result.schedules.filter((row) => row.id_kelas === kelas.id_kelas)
        const max = Math.min(12, Math.max(result.config.jml_jam_hari || 8, ...classRows.map((row) => row.jam_ke), 1))
        return {
          title: kelas.nama_kelas,
          headers: ['Jam', ...days.map((day) => dayNames[day])],
          rows: Array.from({ length: max }, (_, index) => {
            const slot = index + 1
            return [`Jam ${slot}`, ...days.map((day) => {
              const row = classRows.find((item) => item.id_hari === day && item.jam_ke === slot)
              return row ? [row.nama_mapel || 'Mapel', row.nama_guru || ''].filter(Boolean).join(' • ') : '—'
            })]
          }),
        }
      })
      if (!printTables('Jadwal Induk KBM Sekolah', sections, `Tahun Pelajaran ${result.period.tahun || '-'} • Semester ${result.period.semester || '-'}`)) toast('Izinkan pop-up untuk membuka tampilan cetak.', 'error')
    } catch (error) { toast((error as Error).message, 'error') }
  }

  return <div className="space-y-4">
    <QueryError error={kbmQuery.error} />
    <QueryError error={availabilityQuery.error} />
    <Card>
      <CardHeader className="flex flex-wrap items-center justify-between gap-3">
        <span className="flex items-center gap-2"><CalendarClock size={16} /> Matriks Jadwal Pelajaran</span>
        <div className="flex flex-wrap items-center gap-2">
          <FormField label="Kelas" className="min-w-44"><select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={selectClass}>{data.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
          {data.can_manage && <Button size="sm" variant="outline" onClick={printInduk}><Printer size={13} /> Cetak Jadwal Induk</Button>}
          {data.can_manage && <Button size="sm" onClick={() => setSlotDialog({ open: true, day: 1, slot: 1 })}><Plus size={13} /> Tambah Slot</Button>}
        </div>
      </CardHeader>
      <div className="overflow-x-auto p-3">
        {data.classes.length === 0 ? <EmptyState title="Belum ada kelas aktif" description="Buat kelas pada Data Master untuk mulai menyusun jadwal." /> : <table className="min-w-[760px] border-separate border-spacing-1 text-center text-xs">
          <thead><tr><th className="rounded bg-black/5 px-2 py-2 dark:bg-white/5">Jam</th>{activeDays.map((day) => <th key={day} className="rounded bg-black/5 px-2 py-2 dark:bg-white/5">{dayNames[day]}</th>)}</tr></thead>
          <tbody>{Array.from({ length: Math.min(maxSlots, 12) }, (_, index) => index + 1).map((slot) => <tr key={slot}>
            <th className="w-16 rounded bg-black/[0.03] px-2 py-3 dark:bg-white/[0.03]">Jam {slot}</th>
            {activeDays.map((day) => {
              const row = rows.find((item) => item.id_hari === day && item.jam_ke === slot)
              return <td key={`${day}-${slot}`} className="min-h-16 min-w-32 rounded border border-[var(--border)] p-2 align-middle">
                {row ? <div className="space-y-1">
                  <button type="button" className="block w-full cursor-pointer text-left font-bold text-teal-nos hover:underline" onClick={() => data.can_manage && setSlotDialog({ open: true, row, day, slot })}>{row.nama_mapel || 'Mapel'}</button>
                  <div className="text-[11px] text-[var(--muted)]">{row.nama_guru || 'Guru pengampu'}</div>
                  {data.can_manage && <div className="flex justify-center gap-1"><button type="button" aria-label="Edit jadwal" onClick={() => setSlotDialog({ open: true, row, day, slot })} className="cursor-pointer text-teal-nos"><Pencil size={12} /></button><button type="button" aria-label="Hapus jadwal" onClick={() => setDeletingSlot(row)} className="cursor-pointer text-red-600"><Trash2 size={12} /></button></div>}
                </div> : data.can_manage ? <button type="button" aria-label={`Tambah jadwal ${dayNames[day]} jam ${slot}`} onClick={() => setSlotDialog({ open: true, day, slot })} className="cursor-pointer text-[var(--muted)] hover:text-teal-nos"><Plus size={14} /></button> : <span className="text-[var(--muted)]">—</span>}
              </td>
            })}
          </tr>)}</tbody>
        </table>}
      </div>
    </Card>

    <div className="grid gap-4 xl:grid-cols-2">
      <Card>
        <CardHeader className="flex items-center justify-between"><span>Jam KBM per Kelas</span>{data.can_manage && <Button size="sm" variant="outline" onClick={() => setKbmDialog({ open: true, row: currentKbm })}><Pencil size={13} /> {currentKbm ? 'Edit Kelas Ini' : 'Atur Kelas Ini'}</Button>}</CardHeader>
        {kbmQuery.isLoading ? <div className="h-24 animate-pulse" /> : <DataTable<KbmConfigRow> rows={kbmQuery.data?.items ?? []} getRowKey={(row) => row.id_kbm} emptyTitle="Jam KBM belum diatur" columns={[
          { key: 'kelas', header: 'Kelas', render: (row) => classMap.get(row.id_kelas) || `Kelas ${row.id_kelas}` },
          { key: 'mulai', header: 'Mulai', render: (row) => row.kbm_jam_mulai },
          { key: 'durasi', header: 'Durasi', render: (row) => `${row.kbm_jam_pel} menit` },
          { key: 'jumlah', header: 'JP / Hari', render: (row) => row.kbm_jml_mapel_hari },
          { key: 'istirahat', header: 'Istirahat', render: (row) => row.istirahat.map((item) => `Jam ${item.ist} (${item.dur}m)`).join(', ') || '-' },
          ...(data.can_manage ? [{ key: 'aksi', header: 'Aksi', render: (row: KbmConfigRow) => <Button size="sm" variant="outline" onClick={() => setKbmDialog({ open: true, row })}>Edit</Button> }] : []),
        ]} />}
      </Card>

      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><CalendarRange size={16} /> Ketersediaan Guru</span><div className="flex gap-2">{data.can_manage && <select value={guruFilter} onChange={(event) => setGuruFilter(Number(event.target.value))} className={`${selectClass} max-w-40`}><option value={0}>Semua guru</option>{data.guru.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select>}<Button size="sm" variant="outline" onClick={() => setAvailabilityOpen(true)}><Plus size={13} /> Tambah</Button></div></CardHeader>
        <DataTable<GuruAvailability> rows={availabilityQuery.data?.items ?? []} getRowKey={(row) => row.id} loading={availabilityQuery.isLoading} emptyTitle="Belum ada ketersediaan" emptyDescription="Catat hari atau jam ketika guru berhalangan mengajar." columns={[
          { key: 'guru', header: 'Guru', render: (row) => row.nama_guru },
          { key: 'hari', header: 'Hari', render: (row) => dayNames[row.id_hari] },
          { key: 'jam', header: 'Jam', render: (row) => row.jam_ke ? `Jam ${row.jam_ke}` : 'Seharian' },
          { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'bersedia' ? 'success' : 'warning'}>{row.status === 'bersedia' ? 'Bersedia' : 'Tidak bisa'}</Badge> },
          { key: 'alasan', header: 'Alasan', render: (row) => row.alasan || '-' },
          { key: 'aksi', header: 'Aksi', render: (row) => <Button size="sm" variant="ghost" onClick={() => setDeletingAvailability(row)}><Trash2 size={13} className="text-red-600" /></Button> },
        ]} />
      </Card>
    </div>

    {data.conflicts.total_conflicts > 0 && <Card className="border-red-200 p-4 text-sm text-red-700 dark:border-red-900 dark:text-red-300"><strong>{data.conflicts.total_conflicts} bentrok terdeteksi.</strong> Periksa kembali jadwal sebelum generator dijalankan.</Card>}
    <SlotDialog open={slotDialog.open} onClose={() => setSlotDialog({ open: false, day: 1, slot: 1 })} data={data} row={slotDialog.row} initialClassId={classId} initialDay={slotDialog.day} initialSlot={slotDialog.slot} />
    <KbmDialog open={kbmDialog.open} onClose={() => setKbmDialog({ open: false })} data={data} row={kbmDialog.row} />
    <AvailabilityDialog open={availabilityOpen} onClose={() => setAvailabilityOpen(false)} data={data} canManage={data.can_manage} guruId={data.guru_id} />
    <ConfirmDialog open={Boolean(deletingAvailability)} onClose={() => setDeletingAvailability(null)} onConfirm={() => deletingAvailability && deleteAvailability.mutate(deletingAvailability.id)} title="Hapus Ketersediaan?" description="Slot ketersediaan guru akan dihapus." loading={deleteAvailability.isPending} />
    <ConfirmDialog open={Boolean(deletingSlot)} onClose={() => setDeletingSlot(null)} onConfirm={() => deletingSlot && deleteSlot.mutate(deletingSlot.id_jadwal)} title="Hapus Slot Jadwal?" description="Pelajaran pada slot ini akan dihapus dari jadwal kelas." loading={deleteSlot.isPending} />
  </div>
}
