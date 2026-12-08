import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, ExternalLink, Paperclip, Sparkles } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryError, download, selectClass } from './KurikulumShared'
import { sanitizeHtml } from '../../lib/sanitize'
import type { CpBankItem, KurikulumOptions, PerangkatAjar } from './types'

interface PackHelperData {
  kko_levels: Array<{ code: string; name: string; verbs: string[] }>
  panca_cinta_pillars: Array<{ id: string; name: string; transformation?: string }>
  deep_learning_principles: Array<{ name: string; operational?: string }>
}

const PerangkatSchema = z.object({
  judul: z.string().trim().min(3, 'Judul minimal 3 karakter').max(255),
  ringkasan: z.string().trim().max(65535),
  id_mapel: z.number().int().positive('Pilih mapel'),
  id_guru: z.number().int().nonnegative(),
  fase: z.enum(['A', 'B', 'C', 'D', 'E', 'F']),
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
  const { register, handleSubmit, reset, watch, getValues, setValue, formState: { errors } } = useForm<PerangkatForm>({ resolver: zodResolver(PerangkatSchema), defaultValues: defaults })
  const activeFase = watch('fase')
  const activeJenis = watch('jenis')
  const activeMapelId = watch('id_mapel')
  const [cpSearch, setCpSearch] = useState('')
  const [selectedCpId, setSelectedCpId] = useState(0)
  const [activeKkoCode, setActiveKkoCode] = useState('C4')

  const cpQuery = useQuery({
    queryKey: ['kurikulum-cp-inline', activeMapelId, activeFase, cpSearch],
    queryFn: async () => (await apiFetch<{ items: CpBankItem[] }>(`/kurikulum/cp-bank?id_mapel=${activeMapelId}&fase=${activeFase}&search=${encodeURIComponent(cpSearch)}`)).data.items,
    enabled: open && activeMapelId > 0,
  })
  const tpQuery = useQuery({
    queryKey: ['kurikulum-tp-inline', activeMapelId, activeFase],
    queryFn: async () => (await apiFetch<{ items: Array<{ id: number; kode_tp: string; deskripsi_tp: string }> }>(`/kurikulum/tp-list?id_mapel=${activeMapelId}&fase=${activeFase}`)).data.items,
    enabled: open && activeMapelId > 0,
  })
  const deriveTpMut = useMutation({
    mutationFn: (cp_id: number) => apiFetch('/kurikulum/cp-bank/to-tp', { method: 'POST', body: { cp_id } }),
    onSuccess: (res) => { qc.invalidateQueries({ queryKey: ['kurikulum-tp-inline'] }); toast(res.message, 'success') },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  const packQuery = useQuery({
    queryKey: ['kurikulum-knowledge-pack'],
    queryFn: async () => (await apiFetch<PackHelperData>('/kurikulum/knowledge-pack')).data,
    enabled: open,
  })

  const appendToRingkasan = (snippet: string) => {
    const cur = (getValues('ringkasan') || '').trim()
    setValue('ringkasan', cur ? `${cur}\n${snippet}` : snippet, { shouldDirty: true })
  }

  const insertSelectedCp = () => {
    const cp = (cpQuery.data ?? []).find((c) => c.id === selectedCpId)
    if (!cp) return
    appendToRingkasan(`[CP Acuan ${cp.kode_cp || ''} — ${cp.elemen}]\n${cp.narasi_cp}`)
    if (!getValues('judul').trim()) {
      setValue('judul', `${activeJenis.toUpperCase()} Fase ${activeFase}: ${cp.elemen.slice(0, 80)}`, { shouldDirty: true })
    }
    toast('CP disisipkan ke isi perangkat ajar.', 'success')
  }

  const generateOutline = () => {
    const cp = (cpQuery.data ?? []).find((c) => c.id === selectedCpId)
    const mapelName = options.mapels.find((m) => m.id_mapel === getValues('id_mapel'))?.nama_mapel || 'Mata Pelajaran'
    const dlText = (packQuery.data?.deep_learning_principles ?? []).map((p) => p.name).join(', ') || 'Berkesadaran, Bermakna, Menggembirakan'
    const outline = [
      `1. IDENTITAS: ${activeJenis.toUpperCase()} ${mapelName} — Fase ${activeFase} (Tingkat ${getValues('tingkat')})`,
      cp ? `2. CP ACUAN (${cp.kode_cp || cp.elemen}): ${cp.narasi_cp}` : `2. CP ACUAN: (Pilih CP dari daftar di atas)`,
      `3. TUJUAN PEMBELAJARAN (KKO Bloom): Peserta didik mampu ...`,
      `4. LANGKAH DEEP LEARNING (3B: ${dlText}):\n   - Memahami:\n   - Mengaplikasi:\n   - Merefleksi:`,
      getValues('insersi_kbc') ? `5. INSERSI PANCA CINTA (KBC): (Klik chip Panca Cinta di atas)` : '',
      `6. ASESMEN & RUBRIK: Diagnostik / Formatif / Sumatif`,
    ].filter(Boolean).join('\n\n')
    setValue('ringkasan', outline, { shouldDirty: true })
    toast('Kerangka perangkat ajar otomatis diisi. Silakan lengkapi langsung.', 'success')
  }

  const activeKko = (packQuery.data?.kko_levels ?? []).find((l) => l.code === activeKkoCode) ?? packQuery.data?.kko_levels?.[0]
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
        <FormField label="Fase"><select {...register('fase')} className={selectClass}>{['A', 'B', 'C', 'D', 'E', 'F'].map((f) => <option key={f} value={f}>Fase {f}</option>)}</select></FormField>
        <FormField label="Tingkat" error={errors.tingkat?.message}><Input {...register('tingkat')} maxLength={10} /></FormField>
      </div>
      <FormField label="Judul" error={errors.judul?.message}><Input {...register('judul')} /></FormField>
      <FormField label="Mapel" error={errors.id_mapel?.message}><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
      {canManage && <FormField label="Guru Pengampu"><select {...register('id_guru', { valueAsNumber: true })} className={selectClass}>{options.gurus.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}

      {/* Asisten Isi Cepat: CP + KKO Bloom + Panca Cinta langsung di form mengetik */}
      <div className="space-y-2.5 rounded-xl border border-teal-500/30 bg-teal-500/5 p-3 text-xs">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <span className="flex items-center gap-1.5 font-bold text-teal-800 dark:text-teal-300"><Sparkles size={14} /> Bantu Isi Cepat (CP, KKO Bloom & Panca Cinta — langsung di sini)</span>
          <Button type="button" size="sm" variant="outline" onClick={generateOutline}>Susun Kerangka Otomatis</Button>
        </div>
        <div className="grid gap-2 sm:grid-cols-12">
          <Input className="sm:col-span-3" value={cpSearch} onChange={(e) => setCpSearch(e.target.value)} placeholder={`Cari CP mapel ini…`} />
          <select className={`${selectClass} sm:col-span-5`} value={selectedCpId} onChange={(e) => setSelectedCpId(Number(e.target.value))}>
            <option value={0}>Pilih CP Mapel ini — Fase {activeFase} ({(cpQuery.data ?? []).length})</option>
            {(cpQuery.data ?? []).map((c) => <option key={c.id} value={c.id}>{c.elemen} ({c.kode_cp || 'CP'})</option>)}
          </select>
          <Button type="button" size="sm" className="sm:col-span-2" disabled={!selectedCpId} onClick={insertSelectedCp}>+ Sisipkan</Button>
          <Button type="button" size="sm" variant="outline" className="sm:col-span-2" disabled={!selectedCpId || deriveTpMut.isPending} onClick={() => selectedCpId && deriveTpMut.mutate(selectedCpId)}>→ Jadi TP</Button>
        </div>
        {(tpQuery.data ?? []).length > 0 && (
          <div className="flex flex-wrap items-center gap-1">
            <span className="font-semibold text-[var(--muted)]">TP Aktif (CBT & Rapor):</span>
            {(tpQuery.data ?? []).slice(0, 8).map((tp) => (
              <button key={tp.id} type="button" onClick={() => appendToRingkasan(`- [${tp.kode_tp}] ${tp.deskripsi_tp}`)} className="rounded-full border border-indigo-500/30 bg-[var(--surface)] px-2 py-0.5 text-[11px] hover:bg-indigo-500/15">
                + {tp.kode_tp}
              </button>
            ))}
          </div>
        )}
        {packQuery.data && packQuery.data.kko_levels.length > 0 && (
          <div className="space-y-1">
            <div className="flex flex-wrap items-center gap-1">
              <span className="font-semibold text-[var(--muted)]">KKO Bloom:</span>
              {packQuery.data.kko_levels.map((l) => (
                <button key={l.code} type="button" onClick={() => setActiveKkoCode(l.code)} className={`rounded-md px-2 py-0.5 font-semibold ${activeKko?.code === l.code ? 'bg-teal-nos text-white' : 'border border-[var(--border)] bg-[var(--surface)]'}`}>
                  {l.code} {l.name}
                </button>
              ))}
            </div>
            {activeKko && (
              <div className="flex flex-wrap gap-1">
                {activeKko.verbs.slice(0, 14).map((verb) => (
                  <button key={verb} type="button" onClick={() => appendToRingkasan(`- [${activeKko.code}] Peserta didik mampu ${verb} ...`)} className="rounded-full border border-teal-500/30 bg-[var(--surface)] px-2 py-0.5 text-[11px] hover:bg-teal-500/15">
                    + {verb}
                  </button>
                ))}
              </div>
            )}
          </div>
        )}
        {packQuery.data && packQuery.data.panca_cinta_pillars.length > 0 && (
          <div className="flex flex-wrap items-center gap-1">
            <span className="font-semibold text-[var(--muted)]">Panca Cinta:</span>
            {packQuery.data.panca_cinta_pillars.map((p) => (
              <button key={p.id} type="button" onClick={() => appendToRingkasan(`- [Panca Cinta — ${p.name}]: ${p.transformation || ''}`)} className="rounded-full border border-emerald-500/30 bg-[var(--surface)] px-2 py-0.5 text-[11px] hover:bg-emerald-500/15">
                + {p.name}
              </button>
            ))}
          </div>
        )}
      </div>

      <FormField label="Ringkasan / Isi Perangkat Ajar" error={errors.ringkasan?.message}><Textarea {...register('ringkasan')} rows={8} placeholder="Ketik langsung atau klik + Sisipkan CP / KKO Bloom / Panca Cinta / Susun Kerangka Otomatis di atas" /></FormField>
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
    <div className="prose max-w-none text-sm" dangerouslySetInnerHTML={{ __html: sanitizeHtml(query.data.ringkasan || '<p>Belum ada ringkasan.</p>') }} />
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
