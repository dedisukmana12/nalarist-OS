import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { WandSparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, selectClass } from './KurikulumShared'
import type { BabNarasi, DokumenData } from './types'

const MetaSchema = z.object({
  mode_naungan: z.enum(['kemenag', 'dinas']), jenjang_label: z.string().trim().min(1).max(30),
  judul_dokumen: z.string().trim().min(3).max(255), nomor_sk: z.string().trim().max(120),
  nama_kepala: z.string().trim().max(120), nip_kepala: z.string().trim().max(50), nama_komite: z.string().trim().max(120),
  jabatan_pengesah: z.string().trim().max(180), nama_pengesah: z.string().trim().max(120), nip_pengesah: z.string().trim().max(50),
  tanggal_pengesahan: z.string(), kota_pengesahan: z.string().trim().max(80),
})
type MetaForm = z.infer<typeof MetaSchema>

export function MetaDialog({ open, onClose, data }: { open: boolean; onClose: () => void; data: DokumenData }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<MetaForm>({ resolver: zodResolver(MetaSchema), defaultValues: {} as MetaForm })
  useEffect(() => { if (open) reset({
    mode_naungan: data.dokumen.mode_naungan, jenjang_label: data.dokumen.jenjang_label, judul_dokumen: data.dokumen.judul_dokumen,
    nomor_sk: data.dokumen.nomor_sk, nama_kepala: data.dokumen.nama_kepala, nip_kepala: data.dokumen.nip_kepala,
    nama_komite: data.dokumen.nama_komite, jabatan_pengesah: data.dokumen.jabatan_pengesah, nama_pengesah: data.dokumen.nama_pengesah,
    nip_pengesah: data.dokumen.nip_pengesah, tanggal_pengesahan: data.dokumen.tanggal_pengesahan || '', kota_pengesahan: data.dokumen.kota_pengesahan,
  }) }, [open, data.dokumen, reset])
  const save = useMutation({ mutationFn: (values: MetaForm) => apiFetch('/kurikulum/dokumen/meta', { method: 'POST', body: values }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-dokumen'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title="Metadata Dokumen KURMA/KSP"><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
    <div className="grid gap-3 sm:grid-cols-3"><FormField label="Mode Naungan"><select {...register('mode_naungan')} className={selectClass}><option value="kemenag">KURMA Kemenag</option><option value="dinas">KSP Dinas</option></select></FormField><FormField label="Jenjang"><Input {...register('jenjang_label')} /></FormField><FormField label="Nomor SK"><Input {...register('nomor_sk')} /></FormField></div>
    <FormField label="Judul Dokumen" error={errors.judul_dokumen?.message}><Input {...register('judul_dokumen')} /></FormField>
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Kepala Lembaga"><Input {...register('nama_kepala')} /></FormField><FormField label="NIP Kepala"><Input {...register('nip_kepala')} /></FormField><FormField label="Ketua Komite"><Input {...register('nama_komite')} /></FormField><FormField label="Kota Pengesahan"><Input {...register('kota_pengesahan')} /></FormField><FormField label="Jabatan Pengesah"><Input {...register('jabatan_pengesah')} /></FormField><FormField label="Nama Pengesah"><Input {...register('nama_pengesah')} /></FormField><FormField label="NIP Pengesah"><Input {...register('nip_pengesah')} /></FormField><FormField label="Tanggal Pengesahan"><Input type="date" {...register('tanggal_pengesahan')} /></FormField></div>
    <QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
}

const DiscoverySchema = z.record(z.string())
type DiscoveryForm = z.infer<typeof DiscoverySchema>

export function DiscoveryDialog({ open, onClose, data }: { open: boolean; onClose: () => void; data: DokumenData }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<DiscoveryForm>({ resolver: zodResolver(DiscoverySchema), defaultValues: data.discovery })
  useEffect(() => { if (open) reset(data.discovery) }, [open, data.discovery, reset])
  const save = useMutation({ mutationFn: (values: DiscoveryForm) => apiFetch('/kurikulum/dokumen/discovery', { method: 'POST', body: values }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-dokumen'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title="Guided Discovery Konteks Lembaga"><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
    <FormField label="Konteks Wilayah"><select {...register('konteks_wilayah')} className={selectClass}><option value="pedesaan">Pedesaan</option><option value="perkotaan">Perkotaan</option><option value="pesantren">Pesantren</option></select></FormField>
    <div className="grid gap-3 sm:grid-cols-2">{Object.entries(data.discovery_template).filter(([key]) => key !== 'konteks_wilayah').map(([key]) => <FormField key={key} label={key.replace(/_/g, ' ')} error={errors[key]?.message}><Textarea {...register(key)} rows={2} /></FormField>)}</div>
    <QueryError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} submitLabel="Simpan Discovery" />
  </form></Dialog>
}

const BabSchema = z.object({
  bab_utama: z.number().int().min(1).max(5), kode_subbab: z.string().trim().min(1).max(30),
  judul_subbab: z.string().trim().min(3).max(200), urutan: z.number().int().min(1),
  konten_html: z.string().trim(), sumber_penulisan: z.enum(['manual', 'ai_assisted']),
})
type BabForm = z.infer<typeof BabSchema>

export function BabDialog({ open, onClose, record }: { open: boolean; onClose: () => void; record?: BabNarasi | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, setValue, formState: { errors } } = useForm<BabForm>({ resolver: zodResolver(BabSchema), defaultValues: { bab_utama: 1, kode_subbab: '', judul_subbab: '', urutan: 99, konten_html: '', sumber_penulisan: 'manual' } })
  useEffect(() => { if (open) reset(record ? { bab_utama: record.bab_utama, kode_subbab: record.kode_subbab, judul_subbab: record.judul_subbab, urutan: record.urutan, konten_html: record.konten_html || '', sumber_penulisan: record.sumber_penulisan === 'ai_assisted' ? 'ai_assisted' : 'manual' } : { bab_utama: 1, kode_subbab: '', judul_subbab: '', urutan: 99, konten_html: '', sumber_penulisan: 'manual' }) }, [open, record, reset])
  const save = useMutation({ mutationFn: (values: BabForm) => apiFetch('/kurikulum/bab/save', { method: 'POST', body: { ...values, id: record?.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-dokumen'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  const ai = useMutation({ mutationFn: () => apiFetch<{ html: string }>('/kurikulum/bab/generate-ai', { method: 'POST', body: { id: record?.id, extra_instruction: '' } }), onSuccess: (response) => { setValue('konten_html', response.data.html); setValue('sumber_penulisan', 'ai_assisted'); toast('Draf AI dimasukkan ke editor.', 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={record ? 'Editor Bab Narasi' : 'Tambah Sub-bab'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
    <div className="grid gap-3 sm:grid-cols-3"><FormField label="Bab Utama"><Input type="number" min={1} max={5} {...register('bab_utama', { valueAsNumber: true })} /></FormField><FormField label="Kode Sub-bab" error={errors.kode_subbab?.message}><Input {...register('kode_subbab')} placeholder="1.1" /></FormField><FormField label="Urutan"><Input type="number" min={1} {...register('urutan', { valueAsNumber: true })} /></FormField></div>
    <FormField label="Judul Sub-bab" error={errors.judul_subbab?.message}><Input {...register('judul_subbab')} /></FormField>
    <FormField label="Narasi HTML" error={errors.konten_html?.message}><Textarea {...register('konten_html')} rows={12} placeholder="<p>Narasi…</p>" /></FormField>
    <div className="flex flex-wrap items-center justify-between gap-2"><p className="text-xs text-[var(--muted)]">Script, event handler, iframe, dan URL tidak aman dibersihkan server.</p>{record && <Button type="button" size="sm" variant="outline" disabled={ai.isPending} onClick={() => ai.mutate()}><WandSparkles size={13} /> {ai.isPending ? 'Membuat Draf…' : 'Bantu dengan AI'}</Button>}</div>
    <QueryError error={save.error} /><QueryError error={ai.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
}
