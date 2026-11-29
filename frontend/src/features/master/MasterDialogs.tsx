import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { apiFetch } from '../../lib/api-client'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, FormActions, FormField, invalidateMaster, selectClass } from './MasterShared'
import type { EkstraRow, JurusanRow, MapelRow, PeriodSmt, PeriodTp } from './types'

const textRequired = (label: string) => z.string().trim().min(2, `${label} minimal 2 karakter`)
const TpSchema = z.object({ tahun: z.string().regex(/^\d{4}\/\d{4}$/, 'Format tahun YYYY/YYYY') })
const SmtSchema = z.object({ smt: z.enum(['Ganjil', 'Genap']), nama_smt: z.string().trim().min(1, 'Nama semester wajib diisi').max(10, 'Maksimal 10 karakter') })
const JurusanSchema = z.object({ nama_jurusan: textRequired('Nama jurusan'), kode_jurusan: z.string().trim().max(10, 'Maksimal 10 karakter'), mapel_peminatan: z.string(), status: z.number() })
const MapelSchema = z.object({ nama_mapel: textRequired('Nama mapel'), kode: textRequired('Kode mapel').max(20, 'Maksimal 20 karakter'), kelompok: z.string().min(1), bobot_p: z.number().min(0), bobot_k: z.number().min(0), jenjang: z.number().min(0), urutan_tampil: z.number().min(0), status: z.number() })
const EkstraSchema = z.object({ nama_ekstra: textRequired('Nama ekstrakurikuler'), kode_ekstra: textRequired('Kode ekstrakurikuler').max(20, 'Maksimal 20 karakter') })

type TpForm = z.infer<typeof TpSchema>
type SmtForm = z.infer<typeof SmtSchema>
type JurusanForm = z.infer<typeof JurusanSchema>
type MapelForm = z.infer<typeof MapelSchema>
type EkstraForm = z.infer<typeof EkstraSchema>

function useRecordSave<T>(endpoint: string, idKey: string, id: number, onSaved: () => void) {
  const qc = useQueryClient()
  const { toast } = useToast()
  return useMutation({
    mutationFn: (values: T) => apiFetch(endpoint, { method: 'POST', body: { ...values, [idKey]: id || undefined } }),
    onSuccess: (response) => { invalidateMaster(qc); toast(response.message, 'success'); onSaved() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
}

export function PeriodDialog({ open, onClose, resource, record }: { open: boolean; onClose: () => void; resource: 'tp' | 'smt'; record: PeriodTp | PeriodSmt | null }) {
  return resource === 'tp'
    ? <TpDialog open={open} onClose={onClose} record={record as PeriodTp | null} />
    : <SmtDialog open={open} onClose={onClose} record={record as PeriodSmt | null} />
}

function TpDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record: PeriodTp | null }) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<TpForm>({ resolver: zodResolver(TpSchema), defaultValues: { tahun: '' } })
  useEffect(() => { if (open) reset({ tahun: record?.tahun ?? '' }) }, [open, record, reset])
  const mutation = useRecordSave<TpForm>('/master/tp/save', 'id_tp', record?.id_tp ?? 0, onClose)
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Tahun Pelajaran' : 'Tambah Tahun Pelajaran'}>
    <form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
      <FormField label="Tahun Pelajaran" error={errors.tahun?.message}><Input {...register('tahun')} placeholder="2026/2027" /></FormField>
      <p className="text-xs text-[var(--muted)]">Gunakan tombol “Jadikan Aktif” setelah data tersimpan agar seluruh modul membaca periode ini.</p>
      <ApiRowError error={mutation.error} /><FormActions pending={mutation.isPending} onClose={onClose} />
    </form>
  </Dialog>
}

function SmtDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record: PeriodSmt | null }) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<SmtForm>({ resolver: zodResolver(SmtSchema), defaultValues: { smt: 'Ganjil', nama_smt: '' } })
  useEffect(() => { if (open) reset({ smt: (record?.smt as 'Ganjil' | 'Genap') ?? 'Ganjil', nama_smt: record?.nama_smt ?? '' }) }, [open, record, reset])
  const mutation = useRecordSave<SmtForm>('/master/smt/save', 'id_smt', record?.id_smt ?? 0, onClose)
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Semester' : 'Tambah Semester'}>
    <form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
      <FormField label="Semester" error={errors.smt?.message}><select {...register('smt')} className={selectClass}><option value="Ganjil">Ganjil</option><option value="Genap">Genap</option></select></FormField>
      <FormField label="Nama Semester" error={errors.nama_smt?.message}><Input {...register('nama_smt')} maxLength={10} placeholder="I (satu)" /></FormField>
      <ApiRowError error={mutation.error} /><FormActions pending={mutation.isPending} onClose={onClose} />
    </form>
  </Dialog>
}

export function ReferenceDialog({ open, onClose, resource, record }: {
  open: boolean; onClose: () => void; resource: 'jurusan' | 'mapel' | 'ekstra'; record: JurusanRow | MapelRow | EkstraRow | null
}) {
  if (resource === 'jurusan') return <JurusanDialog open={open} onClose={onClose} record={record as JurusanRow | null} />
  if (resource === 'mapel') return <MapelDialog open={open} onClose={onClose} record={record as MapelRow | null} />
  return <EkstraDialog open={open} onClose={onClose} record={record as EkstraRow | null} />
}

function JurusanDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record: JurusanRow | null }) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<JurusanForm>({ resolver: zodResolver(JurusanSchema), defaultValues: { nama_jurusan: '', kode_jurusan: '', mapel_peminatan: '', status: 1 } })
  useEffect(() => { if (open) reset({ nama_jurusan: record?.nama_jurusan ?? '', kode_jurusan: record?.kode_jurusan ?? '', mapel_peminatan: record?.mapel_peminatan ?? '', status: record?.status ?? 1 }) }, [open, record, reset])
  const mutation = useRecordSave<JurusanForm>('/master/jurusan/save', 'id_jurusan', record?.id_jurusan ?? 0, onClose)
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Jurusan' : 'Tambah Jurusan'}><form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Nama Jurusan" error={errors.nama_jurusan?.message}><Input {...register('nama_jurusan')} /></FormField><FormField label="Kode Jurusan" error={errors.kode_jurusan?.message}><Input {...register('kode_jurusan')} maxLength={10} /></FormField></div>
    <FormField label="Mata Pelajaran Peminatan" error={errors.mapel_peminatan?.message}><Textarea {...register('mapel_peminatan')} rows={3} placeholder="Pisahkan dengan koma" /></FormField>
    <FormField label="Status"><select {...register('status', { valueAsNumber: true })} className={selectClass}><option value={1}>Aktif</option><option value={0}>Nonaktif</option></select></FormField>
    <ApiRowError error={mutation.error} /><FormActions pending={mutation.isPending} onClose={onClose} />
  </form></Dialog>
}

function MapelDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record: MapelRow | null }) {
  const defaults: MapelForm = { nama_mapel: '', kode: '', kelompok: 'A', bobot_p: 0, bobot_k: 0, jenjang: 0, urutan_tampil: 99, status: 1 }
  const { register, handleSubmit, reset, formState: { errors } } = useForm<MapelForm>({ resolver: zodResolver(MapelSchema), defaultValues: defaults })
  useEffect(() => { if (open) reset(record ? { nama_mapel: record.nama_mapel, kode: record.kode ?? '', kelompok: record.kelompok, bobot_p: record.bobot_p, bobot_k: record.bobot_k, jenjang: record.jenjang, urutan_tampil: record.urutan_tampil ?? 99, status: record.status } : defaults) }, [open, record, reset])
  const mutation = useRecordSave<MapelForm>('/master/mapel/save', 'id_mapel', record?.id_mapel ?? 0, onClose)
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran'}><form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Nama Mata Pelajaran" error={errors.nama_mapel?.message}><Input {...register('nama_mapel')} /></FormField><FormField label="Kode" error={errors.kode?.message}><Input {...register('kode')} maxLength={20} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-4">
      <FormField label="Kelompok"><select {...register('kelompok')} className={selectClass}>{['A', 'B', 'C', 'MULOK'].map((value) => <option key={value}>{value}</option>)}</select></FormField>
      <FormField label="Bobot P" error={errors.bobot_p?.message}><Input type="number" min={0} {...register('bobot_p', { valueAsNumber: true })} /></FormField>
      <FormField label="Bobot K" error={errors.bobot_k?.message}><Input type="number" min={0} {...register('bobot_k', { valueAsNumber: true })} /></FormField>
      <FormField label="Jenjang"><Input type="number" min={0} {...register('jenjang', { valueAsNumber: true })} /></FormField>
    </div>
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Urutan Tampil"><Input type="number" min={0} {...register('urutan_tampil', { valueAsNumber: true })} /></FormField><FormField label="Status"><select {...register('status', { valueAsNumber: true })} className={selectClass}><option value={1}>Aktif</option><option value={0}>Nonaktif</option></select></FormField></div>
    <ApiRowError error={mutation.error} /><FormActions pending={mutation.isPending} onClose={onClose} />
  </form></Dialog>
}

function EkstraDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record: EkstraRow | null }) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<EkstraForm>({ resolver: zodResolver(EkstraSchema), defaultValues: { nama_ekstra: '', kode_ekstra: '' } })
  useEffect(() => { if (open) reset({ nama_ekstra: record?.nama_ekstra ?? '', kode_ekstra: record?.kode_ekstra ?? '' }) }, [open, record, reset])
  const mutation = useRecordSave<EkstraForm>('/master/ekstra/save', 'id_ekstra', record?.id_ekstra ?? 0, onClose)
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler'}><form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
    <FormField label="Nama Ekstrakurikuler" error={errors.nama_ekstra?.message}><Input {...register('nama_ekstra')} /></FormField>
    <FormField label="Kode Ekstrakurikuler" error={errors.kode_ekstra?.message}><Input {...register('kode_ekstra')} maxLength={20} /></FormField>
    <ApiRowError error={mutation.error} /><FormActions pending={mutation.isPending} onClose={onClose} />
  </form></Dialog>
}
