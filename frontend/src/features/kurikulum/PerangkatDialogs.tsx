import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, ExternalLink, Paperclip } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, download, selectClass } from './KurikulumShared'
import type { KurikulumOptions, PerangkatAjar } from './types'

const PerangkatSchema = z.object({
  judul: z.string().trim().min(3, 'Judul minimal 3 karakter').max(255),
  ringkasan: z.string().trim().max(65535),
  id_mapel: z.number().int().positive('Pilih mapel'),
  id_guru: z.number().int().nonnegative(),
  fase: z.enum(['E', 'F']),
  tingkat: z.string().trim().min(1).max(10),
  jenis: z.enum(['atp', 'prota', 'promes', 'modul_ajar', 'kktp']),
  status_verifikasi: z.enum(['draft', 'diajukan']),
  pendekatan_dl: z.boolean(),
  insersi_kbc: z.boolean(),
})
type PerangkatForm = z.infer<typeof PerangkatSchema>
const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx']

export function PerangkatDialog({ open, onClose, options, record, canManage, guruId }: {
  open: boolean; onClose: () => void; options: KurikulumOptions; record?: PerangkatAjar | null; canManage: boolean; guruId: number
}) {
  const qc = useQueryClient(); const { toast } = useToast(); const [file, setFile] = useState<File | null>(null)
  const defaults: PerangkatForm = {
    judul: '', ringkasan: '', id_mapel: options.mapels[0]?.id_mapel || 0,
    id_guru: canManage ? options.gurus[0]?.id_guru || 0 : guruId, fase: 'E', tingkat: 'X', jenis: 'modul_ajar',
    status_verifikasi: 'diajukan', pendekatan_dl: true, insersi_kbc: true,
  }
  const { register, handleSubmit, reset, formState: { errors } } = useForm<PerangkatForm>({ resolver: zodResolver(PerangkatSchema), defaultValues: defaults })
  useEffect(() => {
    if (!open) return
    setFile(null)
    reset(record ? {
      judul: record.judul, ringkasan: record.ringkasan || '', id_mapel: record.id_mapel, id_guru: record.id_guru,
      fase: record.fase, tingkat: record.tingkat, jenis: record.jenis,
      status_verifikasi: record.status_verifikasi === 'draft' ? 'draft' : 'diajukan',
      pendekatan_dl: Boolean(record.pendekatan_dl), insersi_kbc: Boolean(record.insersi_kbc),
    } : defaults)
  }, [open, record, reset])
  const save = useMutation({
    mutationFn: (values: PerangkatForm) => {
      if (file) {
        const extension = file.name.split('.').pop()?.toLowerCase() || ''
        if (!allowedExtensions.includes(extension)) throw new Error('Ekstensi berkas tidak diizinkan.')
        if (file.size > 10 * 1024 * 1024) throw new Error('Ukuran berkas maksimal 10 MB.')
      }
      const form = new FormData()
      Object.entries(values).forEach(([key, value]) => form.append(key, typeof value === 'boolean' ? (value ? '1' : '0') : String(value)))
      if (record) form.append('id', String(record.id))
      if (file) form.append('berkas', file)
      return apiUpload<{ id: number }>('/kurikulum/perangkat/save', form)
    },
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-perangkat'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Perangkat Ajar' : 'Tambah Perangkat Ajar'}>
    <form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
      <div className="grid gap-3 sm:grid-cols-3">
        <FormField label="Jenis" error={errors.jenis?.message}><select {...register('jenis')} className={selectClass}><option value="atp">ATP</option><option value="prota">Prota</option><option value="promes">Promes</option><option value="modul_ajar">Modul Ajar</option><option value="kktp">KKTP</option></select></FormField>
        <FormField label="Fase"><select {...register('fase')} className={selectClass}><option value="E">E</option><option value="F">F</option></select></FormField>
        <FormField label="Tingkat" error={errors.tingkat?.message}><Input {...register('tingkat')} maxLength={10} /></FormField>
      </div>
      <FormField label="Judul" error={errors.judul?.message}><Input {...register('judul')} /></FormField>
      <FormField label="Mapel" error={errors.id_mapel?.message}><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
      {canManage && <FormField label="Guru Pengampu"><select {...register('id_guru', { valueAsNumber: true })} className={selectClass}>{options.gurus.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}
      <FormField label="Ringkasan" error={errors.ringkasan?.message}><Textarea {...register('ringkasan')} rows={5} placeholder="Ringkasan tujuan dan isi perangkat ajar" /></FormField>
      <div className="grid gap-3 sm:grid-cols-3">
        <FormField label="Status"><select {...register('status_verifikasi')} className={selectClass}><option value="draft">Draf</option><option value="diajukan">Diajukan</option></select></FormField>
        <label className="flex items-end gap-2 pb-2 text-xs font-semibold"><input type="checkbox" {...register('pendekatan_dl')} className="accent-teal-nos" /> Deep Learning</label>
        <label className="flex items-end gap-2 pb-2 text-xs font-semibold"><input type="checkbox" {...register('insersi_kbc')} className="accent-teal-nos" /> Insersi KBC</label>
      </div>
      <FormField label="Berkas Pendamping" error={save.error?.message}><Input type="file" accept={allowedExtensions.map((item) => `.${item}`).join(',')} onChange={(event) => setFile(event.target.files?.[0] || null)} /><span className="block text-[11px] font-normal text-[var(--muted)]">Maksimal 10 MB. Nama berkas diacak dan disimpan pada direktori terisolasi.</span>{record?.file_path && !file && <a href={`/api/v1/kurikulum/perangkat/file?id=${record.id}`} className="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-teal-nos"><Paperclip size={12} /> Berkas saat ini</a>}</FormField>
      {record?.status_verifikasi === 'disahkan' && <p className="rounded-lg bg-amber-50 p-2 text-xs text-amber-700 dark:bg-amber-950/30 dark:text-amber-300">Perangkat yang sudah disahkan akan diajukan ulang setelah perubahan disimpan.</p>}
      <QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} submitLabel={record ? 'Simpan Perubahan' : 'Simpan Perangkat Ajar'} />
    </form>
  </Dialog>
}

export function PerangkatDetailDialog({ open, onClose, id }: { open: boolean; onClose: () => void; id: number }) {
  const query = useQuery({ queryKey: ['kurikulum-perangkat-detail', id], queryFn: async () => (await apiFetch<PerangkatAjar>(`/kurikulum/perangkat/detail?id=${id}`)).data, enabled: open && id > 0 })
  return <Dialog open={open} onClose={onClose} wide title="Detail Perangkat Ajar"><QueryError error={query.error} />{query.data && <div className="space-y-3">
    <div className="flex flex-wrap gap-2"><Badge tone="info">{query.data.jenis.toUpperCase()}</Badge><Badge tone={query.data.status_verifikasi === 'disahkan' ? 'success' : query.data.status_verifikasi === 'revisi' ? 'danger' : 'warning'}>{query.data.status_verifikasi}</Badge><span className="text-xs text-[var(--muted)]">Fase {query.data.fase} • {query.data.nama_mapel} • {query.data.nama_guru}</span></div>
    <h3 className="text-lg font-extrabold">{query.data.judul}</h3>
    <div className="prose max-w-none text-sm" dangerouslySetInnerHTML={{ __html: query.data.ringkasan || '<p>Belum ada ringkasan.</p>' }} />
    {query.data.catatan_wakamad && <div className="rounded-lg border border-[var(--border)] p-3 text-sm"><strong>Catatan verifikator:</strong> {query.data.catatan_wakamad}</div>}
    <div className="flex flex-wrap gap-3 text-xs">{query.data.file_path && <a href={`/api/v1/kurikulum/perangkat/file?id=${query.data.id}`} className="inline-flex items-center gap-1 font-semibold text-teal-nos"><ExternalLink size={13} /> Unduh Berkas</a>}<button type="button" onClick={() => download(`/kurikulum/perangkat/export-docx?id=${query.data.id}`)} className="inline-flex cursor-pointer items-center gap-1 font-semibold text-teal-nos"><Download size={13} /> Ekspor DOCX</button></div>
  </div>}</Dialog>
}

const VerifySchema = z.object({ status_verifikasi: z.enum(['disahkan', 'revisi']), catatan_wakamad: z.string().trim().max(65535) }).superRefine((value, context) => {
  if (value.status_verifikasi === 'revisi' && value.catatan_wakamad.length < 3) context.addIssue({ code: z.ZodIssueCode.custom, path: ['catatan_wakamad'], message: 'Catatan revisi wajib diisi' })
})
type VerifyForm = z.infer<typeof VerifySchema>

export function VerifyDialog({ open, onClose, id }: { open: boolean; onClose: () => void; id: number }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<VerifyForm>({ resolver: zodResolver(VerifySchema), defaultValues: { status_verifikasi: 'disahkan', catatan_wakamad: '' } })
  useEffect(() => { if (open) reset({ status_verifikasi: 'disahkan', catatan_wakamad: '' }) }, [open, reset])
  const save = useMutation({
    mutationFn: (values: VerifyForm) => apiFetch('/kurikulum/perangkat/verify', { method: 'POST', body: { ...values, id } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-perangkat'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title="Verifikasi Perangkat Ajar"><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
    <FormField label="Keputusan"><select {...register('status_verifikasi')} className={selectClass}><option value="disahkan">Disahkan</option><option value="revisi">Minta revisi</option></select></FormField>
    <FormField label="Catatan Verifikator" error={errors.catatan_wakamad?.message}><Textarea {...register('catatan_wakamad')} rows={4} /></FormField>
    <QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} submitLabel="Simpan Verifikasi" />
  </form></Dialog>
}
