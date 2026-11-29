import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './ElearningShared'
import type { ElearningOverview, NoteRow, StudentOption } from './types'

const NoteSchema = z.object({
  type: z.enum(['mapel', 'wali']),
  id_kelas: z.number().int().positive('Pilih kelas'),
  id_siswa: z.number().int().nonnegative(),
  id_mapel: z.number().int().nonnegative(),
  id_guru: z.number().int().nonnegative(),
  note_type: z.number().int().min(1).max(2),
  level: z.number().int().min(0).max(4),
  text: z.string().trim().min(3, 'Catatan minimal 3 karakter').max(65535),
}).superRefine((value, context) => {
  if (value.type === 'mapel' && value.id_mapel <= 0) context.addIssue({ code: z.ZodIssueCode.custom, path: ['id_mapel'], message: 'Pilih mapel' })
})
type NoteForm = z.infer<typeof NoteSchema>

export function NoteDialog({ open, onClose, options, record, initialType = 'mapel' }: { open: boolean; onClose: () => void; options: ElearningOverview; record?: NoteRow | null; initialType?: 'mapel' | 'wali' }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const type = record ? (record.id_mapel ? 'mapel' : 'wali') : initialType
  const defaultGuru = options.assignments.find((row) => row.id_kelas === (record?.id_kelas || options.classes[0]?.id_kelas) && row.id_mapel === (record?.id_mapel || options.mapels[0]?.id_mapel))?.id_guru || options.guru_id
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<NoteForm>({
    resolver: zodResolver(NoteSchema),
    defaultValues: { type, id_kelas: record?.id_kelas || options.classes[0]?.id_kelas || 0, id_siswa: record?.id_siswa || 0, id_mapel: record?.id_mapel || options.mapels[0]?.id_mapel || 0, id_guru: record?.id_guru || defaultGuru, note_type: record?.type || 1, level: Number(record?.level || 0), text: record?.text || '' },
  })
  const selectedType = watch('type')
  const classId = watch('id_kelas')
  const mapelId = watch('id_mapel')
  const studentsQuery = useQuery({ queryKey: ['elearning-students', classId], queryFn: async () => (await apiFetch<{ items: StudentOption[] }>(`/elearning/students?id_kelas=${classId}`)).data, enabled: open && classId > 0 })
  const teachers = Array.from(new Map(options.assignments.filter((row) => (!classId || row.id_kelas === classId) && (!mapelId || row.id_mapel === mapelId)).map((row) => [row.id_guru, { id_guru: row.id_guru, nama_guru: row.nama_guru }])).values())
  useEffect(() => {
    if (!open) return
    reset({
      type,
      id_kelas: record?.id_kelas || options.classes[0]?.id_kelas || 0,
      id_siswa: record?.id_siswa || 0,
      id_mapel: record?.id_mapel || options.mapels[0]?.id_mapel || 0,
      id_guru: record?.id_guru || defaultGuru,
      note_type: record?.type || 1,
      level: Number(record?.level || 0),
      text: record?.text || '',
    })
  }, [open, record, reset])
  const save = useMutation({
    mutationFn: (values: NoteForm) => apiFetch('/elearning/notes/save', { method: 'POST', body: { ...values, id_catatan: record?.id_catatan } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['elearning-notes'] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Catatan' : 'Tambah Catatan'}>
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      <FormField label="Jenis Catatan"><select {...register('type')} className={selectClass}><option value="mapel">Catatan Guru / Mapel</option><option value="wali">Catatan Wali Kelas</option></select></FormField>
      <div className="grid gap-3 sm:grid-cols-2">
        <FormField label="Kelas" error={errors.id_kelas?.message}><select {...register('id_kelas', { valueAsNumber: true })} className={selectClass}>{options.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
        <FormField label="Siswa (opsional)"><select {...register('id_siswa', { valueAsNumber: true })} className={selectClass}><option value={0}>Catatan kelas / umum</option>{studentsQuery.data?.items.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nama} • {item.nis}</option>)}</select></FormField>
      </div>
      {selectedType === 'mapel' && <div className="grid gap-3 sm:grid-cols-2"><FormField label="Mapel" error={errors.id_mapel?.message}><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>{options.can_manage && <FormField label="Guru Pengampu" error={errors.id_guru?.message}><select {...register('id_guru', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih guru</option>{teachers.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}</div>}
      <div className="grid gap-3 sm:grid-cols-2"><FormField label="Kategori"><select {...register('note_type', { valueAsNumber: true })} className={selectClass}><option value={1}>Perkembangan / positif</option><option value={2}>Perlu perhatian</option></select></FormField><FormField label="Level"><select {...register('level', { valueAsNumber: true })} className={selectClass}><option value={0}>Normal</option><option value={1}>Ringan</option><option value={2}>Sedang</option><option value={3}>Perhatian</option><option value={4}>Prioritas</option></select></FormField></div>
      <FormField label="Isi Catatan" error={errors.text?.message}><Textarea {...register('text')} rows={5} placeholder="Catatan perkembangan belajar atau perilaku siswa" /></FormField>
      <QueryError error={studentsQuery.error} />
      <QueryError error={save.error} />
      <FormActions pending={save.isPending} onClose={onClose} submitLabel="Simpan Catatan" />
    </form>
  </Dialog>
}
