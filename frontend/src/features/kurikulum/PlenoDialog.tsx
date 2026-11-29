import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './KurikulumShared'
import type { PlenoItem } from './types'

const Schema = z.object({ jenis: z.enum(['tka', 'asesmen_madrasah', 'mapel_pilihan', 'kenaikan_kelas', 'kelulusan']), nomor_ba: z.string().trim().max(80), tanggal: z.string().regex(/^\d{4}-\d{2}-\d{2}$/), judul: z.string().trim().min(3).max(255), pimpinan_rapat: z.string().trim().max(120), jumlah_hadir: z.number().int().min(0), total_peserta_siswa: z.number().int().min(0), ringkasan_keputusan: z.string().trim(), tindak_lanjut: z.string().trim(), status: z.enum(['draft', 'disahkan']) })
type Form = z.infer<typeof Schema>

export function PlenoDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record?: PlenoItem | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const defaults: Form = { jenis: 'asesmen_madrasah', nomor_ba: '', tanggal: new Date().toISOString().slice(0, 10), judul: '', pimpinan_rapat: 'Kepala Madrasah', jumlah_hadir: 0, total_peserta_siswa: 0, ringkasan_keputusan: '', tindak_lanjut: '', status: 'draft' }
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  useEffect(() => { if (open) reset(record ? { jenis: record.jenis, nomor_ba: record.nomor_ba || '', tanggal: record.tanggal, judul: record.judul, pimpinan_rapat: record.pimpinan_rapat || '', jumlah_hadir: record.jumlah_hadir, total_peserta_siswa: record.total_peserta_siswa, ringkasan_keputusan: record.ringkasan_keputusan || '', tindak_lanjut: record.tindak_lanjut || '', status: record.status } : defaults) }, [open, record, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/kurikulum/pleno/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-pleno'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Berita Acara Pleno' : 'Tambah Berita Acara Pleno'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-3"><FormField label="Jenis"><select {...register('jenis')} className={selectClass}>{['tka', 'asesmen_madrasah', 'mapel_pilihan', 'kenaikan_kelas', 'kelulusan'].map((item) => <option key={item}>{item}</option>)}</select></FormField><FormField label="Nomor BA"><Input {...register('nomor_ba')} /></FormField><FormField label="Tanggal"><Input type="date" {...register('tanggal')} /></FormField><FormField label="Pimpinan Rapat"><Input {...register('pimpinan_rapat')} /></FormField><FormField label="Jumlah Hadir"><Input type="number" min={0} {...register('jumlah_hadir', { valueAsNumber: true })} /></FormField><FormField label="Peserta Siswa"><Input type="number" min={0} {...register('total_peserta_siswa', { valueAsNumber: true })} /></FormField></div><FormField label="Judul" error={errors.judul?.message}><Input {...register('judul')} /></FormField><FormField label="Ringkasan Keputusan"><Textarea {...register('ringkasan_keputusan')} rows={4} /></FormField><FormField label="Tindak Lanjut"><Textarea {...register('tindak_lanjut')} rows={3} /></FormField><FormField label="Status"><select {...register('status')} className={selectClass}><option value="draft">Draf</option><option value="disahkan">Disahkan</option></select></FormField><QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
