import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { apiFetch } from '../../lib/api-client'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './KurikulumShared'
import type { CpBankItem, MapelOption } from './types'

const Schema = z.object({ sumber_regulasi: z.enum(['BSKAP_046_2025', 'PENDIS_9941_2025']), id_mapel: z.number().int().positive(), fase: z.enum(['A', 'B', 'C', 'D', 'E', 'F']), tingkat_kelas: z.string().trim().max(20), kode_cp: z.string().trim().max(40), elemen: z.string().trim().min(3).max(150), narasi_cp: z.string().trim().min(3), insersi_kbc: z.string().trim().max(255) })
type Form = z.infer<typeof Schema>

export function CpBankDialog({ open, onClose, record, mapels }: { open: boolean; onClose: () => void; record?: CpBankItem | null; mapels: MapelOption[] }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: { sumber_regulasi: 'BSKAP_046_2025', id_mapel: mapels[0]?.id_mapel || 0, fase: 'E', tingkat_kelas: '10', kode_cp: '', elemen: '', narasi_cp: '', insersi_kbc: '' } })
  useEffect(() => { if (open) reset(record ? { sumber_regulasi: record.sumber_regulasi, id_mapel: record.id_mapel, fase: record.fase, tingkat_kelas: record.tingkat_kelas || '', kode_cp: record.kode_cp || '', elemen: record.elemen, narasi_cp: record.narasi_cp, insersi_kbc: record.insersi_kbc || '' } : { sumber_regulasi: 'BSKAP_046_2025', id_mapel: mapels[0]?.id_mapel || 0, fase: 'E', tingkat_kelas: '10', kode_cp: '', elemen: '', narasi_cp: '', insersi_kbc: '' }) }, [open, record, mapels, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/kurikulum/cp-bank/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-cp-bank'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Edit Bank CP' : 'Tambah Bank CP'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-4"><FormField label="Sumber Regulasi"><select {...register('sumber_regulasi')} className={selectClass}><option value="BSKAP_046_2025">BSKAP 046/2025</option><option value="PENDIS_9941_2025">Pendis 9941/2025</option></select></FormField><FormField label="Mapel"><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}>{mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField><FormField label="Fase"><select {...register('fase')} className={selectClass}>{['A', 'B', 'C', 'D', 'E', 'F'].map((item) => <option key={item}>{item}</option>)}</select></FormField><FormField label="Tingkat / Kelas"><Input {...register('tingkat_kelas')} placeholder="10 atau 11-12" /></FormField></div><FormField label="Kode CP"><Input {...register('kode_cp')} /></FormField><FormField label="Elemen" error={errors.elemen?.message}><Input {...register('elemen')} /></FormField><FormField label="Narasi CP" error={errors.narasi_cp?.message}><Textarea {...register('narasi_cp')} rows={5} /></FormField><FormField label="Insersi KBC"><Input {...register('insersi_kbc')} /></FormField><QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
