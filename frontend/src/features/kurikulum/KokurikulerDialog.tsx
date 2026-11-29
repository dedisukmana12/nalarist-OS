import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, parseStringArray, selectClass } from './KurikulumShared'
import type { Kokurikuler } from './types'

const dplOptions = ['Keimanan & Ketakwaan', 'Kewargaan', 'Penalaran Kritis', 'Kreativitas', 'Kolaborasi', 'Kemandirian', 'Kesehatan', 'Komunikasi']
const kbcOptions = ['Cinta Allah & Rasul-Nya', 'Cinta Ilmu', 'Cinta Lingkungan', 'Cinta Diri & Sesama', 'Cinta Tanah Air']
const Schema = z.object({
  nama_program: z.string().trim().min(3).max(200), tema: z.string().trim().max(150), mapel_terkait: z.string().trim().max(255),
  tingkat_sasaran: z.string().trim().max(50), semester: z.enum(['1', '2', '1 & 2']), alokasi_jp: z.number().int().min(1).max(500),
  dimensi_dpl: z.array(z.string()), panca_cinta: z.array(z.string()), bentuk_kegiatan: z.string().trim(), asesmen_ringkas: z.string().trim(), urutan: z.number().int().min(1),
})
type Form = z.infer<typeof Schema>

export function KokurikulerDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record?: Kokurikuler | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const defaults: Form = { nama_program: '', tema: '', mapel_terkait: '', tingkat_sasaran: 'Semua Tingkat', semester: '1 & 2', alokasi_jp: 36, dimensi_dpl: [], panca_cinta: [], bentuk_kegiatan: '', asesmen_ringkas: '', urutan: 1 }
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  useEffect(() => { if (open) reset(record ? {
    nama_program: record.nama_program, tema: record.tema, mapel_terkait: record.mapel_terkait, tingkat_sasaran: record.tingkat_sasaran,
    semester: record.semester, alokasi_jp: record.alokasi_jp, dimensi_dpl: parseStringArray(record.dimensi_dpl_json), panca_cinta: parseStringArray(record.panca_cinta_json),
    bentuk_kegiatan: record.bentuk_kegiatan || '', asesmen_ringkas: record.asesmen_ringkas || '', urutan: record.urutan,
  } : defaults) }, [open, record, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/kurikulum/kokurikuler/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-kokurikuler'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Kokurikuler' : 'Tambah Kokurikuler'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Nama Program" error={errors.nama_program?.message}><Input {...register('nama_program')} /></FormField><FormField label="Tema"><Input {...register('tema')} /></FormField><FormField label="Mapel Terkait"><Input {...register('mapel_terkait')} /></FormField><FormField label="Tingkat Sasaran"><Input {...register('tingkat_sasaran')} /></FormField><FormField label="Semester"><select {...register('semester')} className={selectClass}><option value="1 & 2">1 & 2</option><option value="1">1</option><option value="2">2</option></select></FormField><FormField label="Alokasi JP"><Input type="number" min={1} max={500} {...register('alokasi_jp', { valueAsNumber: true })} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-2"><div className="space-y-1 text-xs font-semibold"><span>8 Dimensi Profil Lulusan</span><div className="grid grid-cols-2 gap-1 font-normal">{dplOptions.map((item) => <label key={item} className="flex items-center gap-1"><input type="checkbox" value={item} {...register('dimensi_dpl')} className="accent-teal-nos" />{item}</label>)}</div></div><div className="space-y-1 text-xs font-semibold"><span>Panca Cinta KBC</span><div className="space-y-1 font-normal">{kbcOptions.map((item) => <label key={item} className="flex items-center gap-1"><input type="checkbox" value={item} {...register('panca_cinta')} className="accent-teal-nos" />{item}</label>)}</div></div></div>
    <FormField label="Bentuk Kegiatan"><Textarea {...register('bentuk_kegiatan')} rows={3} /></FormField><FormField label="Asesmen Ringkas"><Textarea {...register('asesmen_ringkas')} rows={3} /></FormField>
    <QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
}
