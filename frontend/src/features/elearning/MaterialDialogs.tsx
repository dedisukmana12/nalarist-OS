import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ExternalLink, FileText, Paperclip } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, formatDate, selectClass } from './ElearningShared'
import { sanitizeHtml } from '../../lib/sanitize'
import type { ElearningOverview, MaterialDetail } from './types'

const datePattern = /^\d{4}-\d{2}-\d{2}$/
const MaterialSchema = z.object({
  judul_materi: z.string().trim().min(3, 'Judul minimal 3 karakter').max(65535),
  isi_materi: z.string().trim().min(3, 'Isi materi minimal 3 karakter'),
  id_mapel: z.number().int().positive('Pilih mapel'),
  jenis: z.number().int().min(1).max(2),
  class_ids: z.array(z.number().int().positive()).min(1, 'Pilih minimal satu kelas'),
  status: z.number().int().min(0).max(1),
  tgl_mulai: z.string().regex(datePattern, 'Tanggal terbit wajib diisi'),
  link_file: z.string().url('Tautan harus URL valid').or(z.literal('')),
  youtube: z.string().url('Tautan YouTube harus URL valid').or(z.literal('')),
  jadwal: z.record(z.string(), z.string().regex(datePattern, 'Tanggal tidak valid')),
  id_guru: z.number().int().nonnegative(),
})
type MaterialForm = z.infer<typeof MaterialSchema>

const allowedExtensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'mp3', 'mp4', 'zip']

export function MaterialDialog({ open, onClose, options, record }: { open: boolean; onClose: () => void; options: ElearningOverview; record?: MaterialDetail | null }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [attachment, setAttachment] = useState<File | null>(null)
  const defaults: MaterialForm = {
    judul_materi: '', isi_materi: '', id_mapel: options.mapels[0]?.id_mapel || 0, jenis: 1, class_ids: [], status: 1,
    tgl_mulai: new Date().toISOString().slice(0, 10), link_file: '', youtube: '', jadwal: {}, id_guru: options.guru_id,
  }
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<MaterialForm>({ resolver: zodResolver(MaterialSchema), defaultValues: defaults })
  const selectedClasses = watch('class_ids') || []
  const teachers = Array.from(new Map(options.assignments.map((row) => [row.id_guru, { id_guru: row.id_guru, nama_guru: row.nama_guru }])).values())
  useEffect(() => {
    if (!open) return
    setAttachment(null)
    reset(record ? {
      judul_materi: record.judul_materi,
      isi_materi: record.isi_materi,
      id_mapel: record.id_mapel,
      jenis: record.jenis,
      class_ids: record.class_ids,
      status: record.status,
      tgl_mulai: (record.tgl_mulai || new Date().toISOString()).slice(0, 10),
      link_file: record.link_file || '',
      youtube: record.youtube || '',
      jadwal: Object.fromEntries(record.schedules.map((row) => [String(row.id_kelas), row.jadwal_materi.slice(0, 10)])),
      id_guru: record.id_guru,
    } : defaults)
  }, [open, record, reset])
  const save = useMutation({
    mutationFn: (values: MaterialForm) => {
      if (attachment) {
        const extension = attachment.name.split('.').pop()?.toLowerCase() || ''
        if (!allowedExtensions.includes(extension)) throw new Error('Ekstensi lampiran tidak diizinkan.')
        if (attachment.size > 20 * 1024 * 1024) throw new Error('Ukuran lampiran maksimal 20 MB.')
      }
      const form = new FormData()
      for (const [key, value] of Object.entries(values)) {
        if (key === 'class_ids') continue
        if (key === 'jadwal') {
          for (const [classId, date] of Object.entries(value)) form.append(`jadwal[${classId}][jadwal_materi]`, date)
          continue
        }
        form.append(key, String(value))
      }
      values.class_ids.forEach((id) => form.append('class_ids[]', String(id)))
      if (record) form.append('id_materi', String(record.id_materi))
      if (attachment) form.append('lampiran', attachment)
      return apiUpload<{ id_materi: number }>('/elearning/materials/save', form)
    },
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['elearning-materials'] })
      qc.invalidateQueries({ queryKey: ['elearning-overview'] })
      toast(response.message, 'success')
      onClose()
    },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Materi / Tugas' : 'Tambah Materi / Tugas'}>
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      <div className="grid gap-3 sm:grid-cols-3">
        <FormField label="Jenis" error={errors.jenis?.message}><select {...register('jenis', { valueAsNumber: true })} className={selectClass}><option value={1}>Materi</option><option value={2}>Tugas</option></select></FormField>
        <FormField label="Mata Pelajaran" error={errors.id_mapel?.message}><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
        <FormField label="Status" error={errors.status?.message}><select {...register('status', { valueAsNumber: true })} className={selectClass}><option value={1}>Terbit</option><option value={0}>Draf / nonaktif</option></select></FormField>
      </div>
      <FormField label="Judul" error={errors.judul_materi?.message}><Input {...register('judul_materi')} placeholder="Judul materi atau tugas" /></FormField>
      <FormField label="Isi / Rich Content" error={errors.isi_materi?.message}><Textarea {...register('isi_materi')} rows={7} placeholder="Tulis materi. HTML formatting aman; script dan event handler akan dibersihkan server." /><span className="block text-[11px] font-normal text-[var(--muted)]">Tag yang diizinkan: paragraf, heading, daftar, tabel, tautan HTTP/HTTPS, dan gambar.</span></FormField>
      <div className="grid gap-3 sm:grid-cols-2">
        <FormField label="Tautan File / Sumber" error={errors.link_file?.message}><Input {...register('link_file')} placeholder="https://…" /></FormField>
        <FormField label="Tautan YouTube" error={errors.youtube?.message}><Input {...register('youtube')} placeholder="https://youtube.com/…" /></FormField>
      </div>
      <FormField label="Lampiran" error={save.error?.message}><Input type="file" accept={allowedExtensions.map((item) => `.${item}`).join(',')} onChange={(event) => setAttachment(event.target.files?.[0] || null)} /><span className="block text-[11px] font-normal text-[var(--muted)]">Maksimal 20 MB. Nama file diacak dan disimpan pada direktori terisolasi.</span>{record?.file && !attachment && <a href={`/api/v1/elearning/file?type=material&id=${record.id_materi}`} className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-teal-nos"><Paperclip size={12} /> Lampiran saat ini</a>}</FormField>
      <div className="space-y-2"><div className="text-xs font-semibold">Kelas & Tanggal Terbit</div><div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">{options.classes.map((item) => <div key={item.id_kelas} className="rounded-lg border border-[var(--border)] p-2"><label className="flex items-center gap-2 text-xs font-bold"><input type="checkbox" value={item.id_kelas} {...register('class_ids', { valueAsNumber: true })} className="accent-teal-nos" />{item.nama_kelas}</label>{selectedClasses.includes(item.id_kelas) && <Input type="date" {...register(`jadwal.${item.id_kelas}`)} defaultValue={record?.schedules.find((row) => row.id_kelas === item.id_kelas)?.jadwal_materi.slice(0, 10)} className="mt-2" />}</div>)}</div>{errors.class_ids && <p className="text-xs text-red-600">{errors.class_ids.message}</p>}</div>
      {options.can_manage && <FormField label="Guru Pengampu (opsional)"><select {...register('id_guru', { valueAsNumber: true })} className={selectClass}><option value={0}>Tentukan dari penugasan</option>{teachers.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}
      <QueryError error={save.error} />
      <FormActions pending={save.isPending} onClose={onClose} submitLabel={record ? 'Simpan Perubahan' : 'Simpan Materi / Tugas'} />
    </form>
  </Dialog>
}

export function MaterialDetailDialog({ open, onClose, id }: { open: boolean; onClose: () => void; id: number }) {
  const query = useQuery({ queryKey: ['elearning-material-detail', id], queryFn: async () => (await apiFetch<MaterialDetail>(`/elearning/materials/detail?id_materi=${id}`)).data, enabled: open && id > 0 })
  return <Dialog open={open} onClose={onClose} wide title="Detail Materi / Tugas">
    <QueryError error={query.error} />
    {query.data && <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2"><Badge tone={query.data.jenis === 2 ? 'warning' : 'info'}>{query.data.jenis === 2 ? 'Tugas' : 'Materi'}</Badge><Badge tone={query.data.status ? 'success' : 'neutral'}>{query.data.status ? 'Terbit' : 'Draf'}</Badge><span className="text-xs text-[var(--muted)]">{query.data.nama_mapel} • {query.data.nama_guru}</span></div>
      <h3 className="text-lg font-extrabold">{query.data.judul_materi}</h3>
      <div className="prose max-w-none text-sm" dangerouslySetInnerHTML={{ __html: sanitizeHtml(query.data.isi_materi) }} />
      <div className="flex flex-wrap gap-3 text-xs">{query.data.file && <a className="inline-flex items-center gap-1 font-semibold text-teal-nos" href={`/api/v1/elearning/file?type=material&id=${query.data.id_materi}`}><FileText size={13} /> Unduh Lampiran</a>}{query.data.link_file && <a className="inline-flex items-center gap-1 font-semibold text-teal-nos" href={query.data.link_file} target="_blank" rel="noopener noreferrer"><ExternalLink size={13} /> Sumber Tautan</a>}</div>
      <div className="rounded-lg border border-[var(--border)] p-3 text-xs"><strong>Jadwal terbit:</strong> {query.data.schedules.map((row) => `Kelas ${row.id_kelas} • ${formatDate(row.jadwal_materi)}`).join(' | ')}</div>
    </div>}
  </Dialog>
}
