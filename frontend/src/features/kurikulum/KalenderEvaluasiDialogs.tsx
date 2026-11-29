import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './KurikulumShared'
import type { EvaluasiItem, KalenderItem } from './types'

const KalenderSchema = z.object({ semester: z.enum(['1', '2']), tanggal_mulai: z.string().regex(/^\d{4}-\d{2}-\d{2}$/), tanggal_selesai: z.string(), kategori: z.enum(['kbm_efektif', 'asesmen', 'kokurikuler', 'libur', 'hari_besar', 'rapor']), uraian: z.string().trim().min(3).max(255) })
type KalenderForm = z.infer<typeof KalenderSchema>

export function KalenderDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record?: KalenderItem | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<KalenderForm>({ resolver: zodResolver(KalenderSchema), defaultValues: { semester: '1', tanggal_mulai: '', tanggal_selesai: '', kategori: 'kbm_efektif', uraian: '' } })
  useEffect(() => { if (open) reset(record ? { semester: record.semester, tanggal_mulai: record.tanggal_mulai, tanggal_selesai: record.tanggal_selesai || '', kategori: record.kategori, uraian: record.uraian } : { semester: '1', tanggal_mulai: '', tanggal_selesai: '', kategori: 'kbm_efektif', uraian: '' }) }, [open, record, reset])
  const save = useMutation({ mutationFn: (values: KalenderForm) => apiFetch('/kurikulum/kalender/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-kalender'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Agenda' : 'Tambah Agenda'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-2"><FormField label="Semester"><select {...register('semester')} className={selectClass}><option value="1">1</option><option value="2">2</option></select></FormField><FormField label="Kategori"><select {...register('kategori')} className={selectClass}>{['kbm_efektif', 'asesmen', 'kokurikuler', 'libur', 'hari_besar', 'rapor'].map((item) => <option key={item} value={item}>{item.replace(/_/g, ' ')}</option>)}</select></FormField><FormField label="Tanggal Mulai" error={errors.tanggal_mulai?.message}><Input type="date" {...register('tanggal_mulai')} /></FormField><FormField label="Tanggal Selesai"><Input type="date" {...register('tanggal_selesai')} /></FormField></div><FormField label="Uraian" error={errors.uraian?.message}><Textarea {...register('uraian')} rows={3} /></FormField><QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}

const EvaluasiSchema = z.object({ tanggal_rapat: z.string().regex(/^\d{4}-\d{2}-\d{2}$/), pimpinan_rapat: z.string().trim().max(120), komponen_terdampak: z.string().trim().max(80), jenis_tindakan: z.enum(['dipertahankan', 'disempurnakan', 'ditambahkan', 'dihapus']), uraian_evaluasi: z.string().trim().min(3), tindak_lanjut: z.string().trim() })
type EvaluasiForm = z.infer<typeof EvaluasiSchema>

export function EvaluasiDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record?: EvaluasiItem | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<EvaluasiForm>({ resolver: zodResolver(EvaluasiSchema), defaultValues: { tanggal_rapat: '', pimpinan_rapat: '', komponen_terdampak: 'Umum', jenis_tindakan: 'disempurnakan', uraian_evaluasi: '', tindak_lanjut: '' } })
  useEffect(() => { if (open) reset(record ? { tanggal_rapat: record.tanggal_rapat, pimpinan_rapat: record.pimpinan_rapat, komponen_terdampak: record.komponen_terdampak, jenis_tindakan: record.jenis_tindakan, uraian_evaluasi: record.uraian_evaluasi, tindak_lanjut: record.tindak_lanjut || '' } : { tanggal_rapat: new Date().toISOString().slice(0, 10), pimpinan_rapat: '', komponen_terdampak: 'Umum', jenis_tindakan: 'disempurnakan', uraian_evaluasi: '', tindak_lanjut: '' }) }, [open, record, reset])
  const save = useMutation({ mutationFn: (values: EvaluasiForm) => apiFetch('/kurikulum/evaluasi/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-evaluasi'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Evaluasi KSP' : 'Tambah Evaluasi KSP'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-2"><FormField label="Tanggal Rapat"><Input type="date" {...register('tanggal_rapat')} /></FormField><FormField label="Pimpinan Rapat"><Input {...register('pimpinan_rapat')} /></FormField><FormField label="Komponen"><Input {...register('komponen_terdampak')} /></FormField><FormField label="Jenis Tindakan"><select {...register('jenis_tindakan')} className={selectClass}>{['dipertahankan', 'disempurnakan', 'ditambahkan', 'dihapus'].map((item) => <option key={item}>{item}</option>)}</select></FormField></div><FormField label="Uraian Evaluasi" error={errors.uraian_evaluasi?.message}><Textarea {...register('uraian_evaluasi')} rows={4} /></FormField><FormField label="Tindak Lanjut"><Textarea {...register('tindak_lanjut')} rows={3} /></FormField><QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
