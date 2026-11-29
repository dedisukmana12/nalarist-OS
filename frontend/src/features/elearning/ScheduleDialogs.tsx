import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { apiFetch } from '../../lib/api-client'
import { FormActions, FormField, QueryError, selectClass } from './ElearningShared'
import type { JadwalOverview, KbmConfigRow, ScheduleRow } from './types'

const SlotSchema = z.object({
  id_kelas: z.number().int().positive('Pilih kelas'),
  id_mapel: z.number().int().positive('Pilih mapel'),
  id_hari: z.number().int().min(1).max(7),
  jam_ke: z.number().int().min(1).max(12),
})
type SlotForm = z.infer<typeof SlotSchema>

export function SlotDialog({ open, onClose, data, row, initialClassId = 0, initialDay = 1, initialSlot = 1 }: {
  open: boolean
  onClose: () => void
  data: JadwalOverview
  row?: ScheduleRow | null
  initialClassId?: number
  initialDay?: number
  initialSlot?: number
}) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<SlotForm>({
    resolver: zodResolver(SlotSchema),
    defaultValues: { id_kelas: initialClassId || data.classes[0]?.id_kelas || 0, id_mapel: data.bobot[0]?.id_mapel || 0, id_hari: initialDay, jam_ke: initialSlot },
  })
  useEffect(() => {
    if (!open) return
    reset({
      id_kelas: row?.id_kelas || initialClassId || data.classes[0]?.id_kelas || 0,
      id_mapel: row?.id_mapel || data.bobot[0]?.id_mapel || 0,
      id_hari: row?.id_hari || initialDay,
      jam_ke: row?.jam_ke || initialSlot,
    })
  }, [open, row, initialClassId, initialDay, initialSlot, data.classes, data.bobot, reset])
  const save = useMutation({
    mutationFn: (values: SlotForm) => apiFetch('/jadwal/schedules/save', { method: 'POST', body: { ...values, id_jadwal: row?.id_jadwal } }),
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['jadwal-overview'] })
      qc.invalidateQueries({ queryKey: ['jadwal-schedules'] })
      toast(response.message, 'success')
      onClose()
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={row ? 'Edit Slot Jadwal' : 'Tambah Slot Jadwal'}>
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      <div className="grid gap-3 sm:grid-cols-2">
        <FormField label="Kelas" error={errors.id_kelas?.message}><select {...register('id_kelas', { valueAsNumber: true })} className={selectClass}>{data.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
        <FormField label="Mata Pelajaran" error={errors.id_mapel?.message}><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}>{data.bobot.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
        <FormField label="Hari" error={errors.id_hari?.message}><select {...register('id_hari', { valueAsNumber: true })} className={selectClass}>{[1, 2, 3, 4, 5, 6, 7].map((day) => <option key={day} value={day}>{['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][day]}</option>)}</select></FormField>
        <FormField label="Jam Ke" error={errors.jam_ke?.message}><Input type="number" min={1} max={12} {...register('jam_ke', { valueAsNumber: true })} /></FormField>
      </div>
      <p className="text-xs text-[var(--muted)]">Sistem menolak penyimpanan bila kelas atau guru pengampu sudah memiliki pelajaran pada slot yang sama.</p>
      <QueryError error={save.error} />
      <FormActions pending={save.isPending} onClose={onClose} />
    </form>
  </Dialog>
}

const KbmSchema = z.object({
  id_kelas: z.number().int().positive('Pilih kelas'),
  kbm_jam_pel: z.number().int().min(20).max(90),
  kbm_jam_mulai: z.string().regex(/^\d{2}:\d{2}$/, 'Format jam HH:MM'),
  kbm_jml_mapel_hari: z.number().int().min(1).max(12),
  istirahat: z.string().regex(/^(\d{1,2}:\d{1,2})(,\d{1,2}:\d{1,2})*$/, 'Format istirahat: 4:20,7:30').or(z.literal('')),
})
type KbmForm = z.infer<typeof KbmSchema>

export function KbmDialog({ open, onClose, data, row }: { open: boolean; onClose: () => void; data: JadwalOverview; row?: KbmConfigRow | null }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<KbmForm>({
    resolver: zodResolver(KbmSchema),
    defaultValues: { id_kelas: row?.id_kelas || data.classes[0]?.id_kelas || 0, kbm_jam_pel: row?.kbm_jam_pel || 45, kbm_jam_mulai: row?.kbm_jam_mulai || '07:15', kbm_jml_mapel_hari: row?.kbm_jml_mapel_hari || 8, istirahat: '' },
  })
  useEffect(() => {
    if (!open) return
    reset({
      id_kelas: row?.id_kelas || data.classes[0]?.id_kelas || 0,
      kbm_jam_pel: row?.kbm_jam_pel || 45,
      kbm_jam_mulai: row?.kbm_jam_mulai || '07:15',
      kbm_jml_mapel_hari: row?.kbm_jml_mapel_hari || 8,
      istirahat: row?.istirahat?.map((item) => `${item.ist}:${item.dur}`).join(',') || '',
    })
  }, [open, row, data.classes, reset])
  const save = useMutation({
    mutationFn: (values: KbmForm) => {
      const istirahat = values.istirahat ? values.istirahat.split(',').map((part) => { const [ist, dur] = part.split(':').map(Number); return { ist, dur } }) : []
      return apiFetch('/jadwal/kbm/save', { method: 'POST', body: { ...values, istirahat } })
    },
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['jadwal-kbm'] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={row ? 'Edit Jam KBM' : 'Atur Jam KBM'}>
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      <FormField label="Kelas" error={errors.id_kelas?.message}><select {...register('id_kelas', { valueAsNumber: true })} className={selectClass}>{data.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
      <div className="grid gap-3 sm:grid-cols-3">
        <FormField label="Jam Mulai" error={errors.kbm_jam_mulai?.message}><Input type="time" {...register('kbm_jam_mulai')} /></FormField>
        <FormField label="Durasi / JP" error={errors.kbm_jam_pel?.message}><Input type="number" min={20} max={90} {...register('kbm_jam_pel', { valueAsNumber: true })} /></FormField>
        <FormField label="Jumlah JP / Hari" error={errors.kbm_jml_mapel_hari?.message}><Input type="number" min={1} max={12} {...register('kbm_jml_mapel_hari', { valueAsNumber: true })} /></FormField>
      </div>
      <FormField label="Istirahat" error={errors.istirahat?.message}><Input {...register('istirahat')} placeholder="4:20,7:30" /><span className="block text-[11px] font-normal text-[var(--muted)]">Nomor jam:durasi menit, dipisahkan koma.</span></FormField>
      <QueryError error={save.error} />
      <FormActions pending={save.isPending} onClose={onClose} />
    </form>
  </Dialog>
}

const AvailabilitySchema = z.object({
  id_guru: z.number().int().positive('Pilih guru'),
  id_hari: z.number().int().min(1).max(7),
  jam_ke: z.number().int().min(0).max(12),
  status: z.enum(['bersedia', 'tidak_bisa']),
  alasan: z.string().trim().max(255),
})
type AvailabilityForm = z.infer<typeof AvailabilitySchema>

export function AvailabilityDialog({ open, onClose, data, canManage, guruId }: { open: boolean; onClose: () => void; data: JadwalOverview; canManage: boolean; guruId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<AvailabilityForm>({
    resolver: zodResolver(AvailabilitySchema),
    defaultValues: { id_guru: canManage ? data.guru[0]?.id_guru || 0 : guruId, id_hari: 1, jam_ke: 0, status: 'tidak_bisa', alasan: '' },
  })
  useEffect(() => { if (open) reset({ id_guru: canManage ? data.guru[0]?.id_guru || 0 : guruId, id_hari: 1, jam_ke: 0, status: 'tidak_bisa', alasan: '' }) }, [open, canManage, data.guru, guruId, reset])
  const save = useMutation({
    mutationFn: (values: AvailabilityForm) => apiFetch('/jadwal/availability/save', { method: 'POST', body: { ...values, jam_ke: values.jam_ke || null } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['jadwal-availability'] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title="Tambah Ketersediaan Guru">
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      {canManage && <FormField label="Guru" error={errors.id_guru?.message}><select {...register('id_guru', { valueAsNumber: true })} className={selectClass}>{data.guru.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}
      <div className="grid gap-3 sm:grid-cols-2">
        <FormField label="Hari" error={errors.id_hari?.message}><select {...register('id_hari', { valueAsNumber: true })} className={selectClass}>{[1, 2, 3, 4, 5, 6, 7].map((day) => <option key={day} value={day}>{['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][day]}</option>)}</select></FormField>
        <FormField label="Jam Ke (0 = seharian)" error={errors.jam_ke?.message}><Input type="number" min={0} max={12} {...register('jam_ke', { valueAsNumber: true })} /></FormField>
      </div>
      <FormField label="Status"><select {...register('status')} className={selectClass}><option value="tidak_bisa">Tidak bisa mengajar</option><option value="bersedia">Bersedia</option></select></FormField>
      <FormField label="Alasan"><Textarea {...register('alasan')} rows={2} /></FormField>
      <QueryError error={save.error} />
      <FormActions pending={save.isPending} onClose={onClose} submitLabel="Simpan Ketersediaan" />
    </form>
  </Dialog>
}
