import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './KurikulumShared'
import type { ProkerItem } from './types'

const Schema = z.object({ nama_program: z.string().trim().min(3).max(255), siklus: z.enum(['tahunan', 'semester', 'bulanan', 'mingguan', 'harian']), bidang: z.string().trim().max(80), tujuan: z.string().trim(), indikator_mutu: z.string().trim().max(255), regulasi_acuan: z.string().trim().max(180), target_waktu: z.string().trim().max(100), pic_nama: z.string().trim().max(120), status: z.enum(['belum', 'berjalan', 'selesai', 'tertunda']), realisasi_persen: z.number().int().min(0).max(100), catatan: z.string().trim(), urutan: z.number().int().min(1) })
type Form = z.infer<typeof Schema>

export function ProkerDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record?: ProkerItem | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const defaults: Form = { nama_program: '', siklus: 'semester', bidang: 'Perencanaan & Kurikulum', tujuan: '', indikator_mutu: '', regulasi_acuan: '', target_waktu: '', pic_nama: 'Wakil Kepala Kurikulum', status: 'belum', realisasi_persen: 0, catatan: '', urutan: 1 }
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  useEffect(() => { if (open) reset(record ? { nama_program: record.nama_program, siklus: record.siklus, bidang: record.bidang, tujuan: record.tujuan || '', indikator_mutu: record.indikator_mutu || '', regulasi_acuan: record.regulasi_acuan || '', target_waktu: record.target_waktu || '', pic_nama: record.pic_nama || '', status: record.status, realisasi_persen: record.realisasi_persen, catatan: record.catatan || '', urutan: record.urutan } : defaults) }, [open, record, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/kurikulum/proker/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-proker'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Program Kerja' : 'Tambah Program Kerja'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-3"><FormField label="Nama Program" error={errors.nama_program?.message}><Input {...register('nama_program')} /></FormField><FormField label="Siklus"><select {...register('siklus')} className={selectClass}>{['tahunan', 'semester', 'bulanan', 'mingguan', 'harian'].map((item) => <option key={item}>{item}</option>)}</select></FormField><FormField label="Bidang"><Input {...register('bidang')} /></FormField><FormField label="Target Waktu"><Input {...register('target_waktu')} /></FormField><FormField label="PIC"><Input {...register('pic_nama')} /></FormField><FormField label="Status"><select {...register('status')} className={selectClass}>{['belum', 'berjalan', 'selesai', 'tertunda'].map((item) => <option key={item}>{item}</option>)}</select></FormField><FormField label="Realisasi %"><Input type="number" min={0} max={100} {...register('realisasi_persen', { valueAsNumber: true })} /></FormField><FormField label="Urutan"><Input type="number" min={1} {...register('urutan', { valueAsNumber: true })} /></FormField></div><FormField label="Tujuan"><Textarea {...register('tujuan')} rows={3} /></FormField><FormField label="Indikator Mutu"><Textarea {...register('indikator_mutu')} rows={2} /></FormField><FormField label="Regulasi Acuan"><Input {...register('regulasi_acuan')} /></FormField><FormField label="Catatan"><Textarea {...register('catatan')} rows={2} /></FormField><QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
