import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { AlertTriangle, BookOpen, Play, RotateCcw, Save, Settings2, Trash2, WandSparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { dayNames, FormField, QueryError, selectClass } from './ElearningShared'
import type { BobotRow, GeneratorPreview, JadwalOverview, JadwalRule } from './types'

const ConfigSchema = z.object({
  hari_aktif: z.array(z.number().int().min(1).max(7)).min(1, 'Pilih minimal satu hari'),
  jam_masuk: z.string().regex(/^\d{2}:\d{2}$/, 'Format jam HH:MM'),
  durasi_mapel_menit: z.number().int().min(20).max(90),
  jml_jam_hari: z.number().int().min(4).max(12),
  jml_jam_jumat: z.number().int().min(3).max(8),
  istirahat_slots: z.string().max(100),
})
type ConfigForm = z.infer<typeof ConfigSchema>

const RuleSchema = z.object({
  id_guru: z.number().int().nonnegative(),
  rule_type: z.enum(['guru_hari_off', 'guru_max_jam_hari', 'mapel_jam_pagi', 'locked_slot', 'khusus_ruang']),
  target_value: z.string().trim().min(1, 'Nilai aturan wajib diisi').max(100),
  keterangan: z.string().trim().max(255),
})
type RuleForm = z.infer<typeof RuleSchema>

export default function GeneratorTab({ data }: { data: JadwalOverview }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [classIds, setClassIds] = useState<number[]>([])
  const [bobot, setBobot] = useState<BobotRow[]>(data.bobot)
  const [preview, setPreview] = useState<GeneratorPreview | null>(null)
  const [previewPayload, setPreviewPayload] = useState<Record<string, unknown> | null>(null)
  const [allowPartial, setAllowPartial] = useState(false)
  const [applyConfirm, setApplyConfirm] = useState(false)
  const [clearConfirm, setClearConfirm] = useState(false)
  const [resetBobotConfirm, setResetBobotConfirm] = useState(false)
  const defaults: ConfigForm = {
    hari_aktif: (data.config.hari_aktif || '1,2,3,4,5,6').split(',').map(Number).filter(Boolean),
    jam_masuk: data.config.jam_masuk || '07:15',
    durasi_mapel_menit: data.config.durasi_mapel_menit || 45,
    jml_jam_hari: data.config.jml_jam_hari || 8,
    jml_jam_jumat: data.config.jml_jam_jumat || 5,
    istirahat_slots: data.config.istirahat_slots || '',
  }
  const configForm = useForm<ConfigForm>({ resolver: zodResolver(ConfigSchema), defaultValues: defaults })
  const ruleForm = useForm<RuleForm>({ resolver: zodResolver(RuleSchema), defaultValues: { id_guru: 0, rule_type: 'guru_hari_off', target_value: '5', keterangan: '' } })
  useEffect(() => { setBobot(data.bobot) }, [data.bobot])
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['jadwal-overview'] }); qc.invalidateQueries({ queryKey: ['jadwal-schedules'] }); qc.invalidateQueries({ queryKey: ['jadwal-kbm'] }) }
  const saveConfig = useMutation({
    mutationFn: (values: ConfigForm) => apiFetch('/jadwal/config/save', { method: 'POST', body: { ...values, hari_aktif: values.hari_aktif } }),
    onSuccess: (response) => { invalidate(); setPreview(null); setPreviewPayload(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const saveBobot = useMutation({
    mutationFn: () => apiFetch('/jadwal/bobot/save', { method: 'POST', body: { bobot } }),
    onSuccess: (response) => { invalidate(); setPreview(null); setPreviewPayload(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const resetBobot = useMutation({
    mutationFn: () => apiFetch('/jadwal/bobot/reset', { method: 'POST', body: { reset: 1 } }),
    onSuccess: (response) => { invalidate(); setResetBobotConfirm(false); setPreview(null); setPreviewPayload(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const saveRule = useMutation({
    mutationFn: (values: RuleForm) => apiFetch('/jadwal/rules/save', { method: 'POST', body: values }),
    onSuccess: (response) => { invalidate(); ruleForm.reset({ id_guru: 0, rule_type: 'guru_hari_off', target_value: '5', keterangan: '' }); setPreview(null); setPreviewPayload(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const deleteRule = useMutation({
    mutationFn: (id: number) => apiFetch('/jadwal/rules/delete', { method: 'POST', body: { id } }),
    onSuccess: (response) => { invalidate(); setPreview(null); setPreviewPayload(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const generatorOptions = () => ({
    ...configForm.watch(),
    class_ids: classIds,
    allow_partial: allowPartial,
  })
  const generatePreview = useMutation({
    mutationFn: async () => {
      const options = generatorOptions()
      const response = await apiFetch<GeneratorPreview>('/jadwal/preview', { method: 'POST', body: options })
      return { response, options }
    },
    onSuccess: ({ response, options }) => { setPreview(response.data); setPreviewPayload(options); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const apply = useMutation({
    mutationFn: () => apiFetch('/jadwal/generate', { method: 'POST', body: previewPayload ?? generatorOptions() }),
    onSuccess: (response) => { invalidate(); setApplyConfirm(false); setPreview(null); setPreviewPayload(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const clear = useMutation({
    mutationFn: () => apiFetch('/jadwal/clear', { method: 'POST', body: { clear: 1 } }),
    onSuccess: (response) => { invalidate(); setClearConfirm(false); setPreview(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const ruleType = ruleForm.watch('rule_type')
  const targetPlaceholder = ruleType === 'guru_hari_off' ? 'Nomor hari 1–7' : ruleType === 'locked_slot' ? 'hari:jam, mis. 1:1' : ruleType === 'khusus_ruang' ? 'id_mapel:nama_ruang, mis. 12:Lab IPA' : 'Batas jam 1–12'

  return <div className="space-y-4">
    <QueryError error={saveConfig.error} />
    <QueryError error={saveBobot.error} />
    <QueryError error={saveRule.error} />
    <QueryError error={generatePreview.error} />
    <QueryError error={apply.error} />
    <Card>
      <CardHeader className="flex items-center gap-2"><Settings2 size={16} /> Konfigurasi Jam & Hari Efektif</CardHeader>
      <form onSubmit={configForm.handleSubmit((values) => saveConfig.mutate(values))} className="space-y-3 p-4">
        <div className="flex flex-wrap gap-3">{[1, 2, 3, 4, 5, 6, 7].map((day) => <label key={day} className="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" value={day} {...configForm.register('hari_aktif', { valueAsNumber: true })} className="accent-teal-nos" /> {dayNames[day]}</label>)}</div>
        {configForm.formState.errors.hari_aktif && <p className="text-xs text-red-600">{configForm.formState.errors.hari_aktif.message}</p>}
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
          <FormField label="Jam Masuk" error={configForm.formState.errors.jam_masuk?.message}><Input type="time" {...configForm.register('jam_masuk')} /></FormField>
          <FormField label="Durasi / JP" error={configForm.formState.errors.durasi_mapel_menit?.message}><Input type="number" min={20} max={90} {...configForm.register('durasi_mapel_menit', { valueAsNumber: true })} /></FormField>
          <FormField label="JP / Hari" error={configForm.formState.errors.jml_jam_hari?.message}><Input type="number" min={4} max={12} {...configForm.register('jml_jam_hari', { valueAsNumber: true })} /></FormField>
          <FormField label="JP Jumat" error={configForm.formState.errors.jml_jam_jumat?.message}><Input type="number" min={3} max={8} {...configForm.register('jml_jam_jumat', { valueAsNumber: true })} /></FormField>
          <FormField label="Slot Istirahat" error={configForm.formState.errors.istirahat_slots?.message}><Input {...configForm.register('istirahat_slots')} placeholder="4:20,7:30" /></FormField>
        </div>
        <div className="flex justify-end"><Button type="submit" size="sm" disabled={saveConfig.isPending}><Save size={13} /> Simpan Konfigurasi</Button></div>
      </form>
    </Card>

    <Card>
      <CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><BookOpen size={16} /> Beban JP Kurikulum</span><div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => setResetBobotConfirm(true)}><RotateCcw size={13} /> Reset Standar</Button><Button size="sm" onClick={() => saveBobot.mutate()} disabled={saveBobot.isPending}><Save size={13} /> Simpan Beban</Button></div></CardHeader>
      <div className="max-h-[420px] overflow-auto p-3"><table className="text-sm"><thead><tr><th>Mapel</th><th>Beban JP</th><th>Alokasi Blok</th></tr></thead><tbody>{bobot.map((row) => <tr key={row.id_mapel}><td className="font-semibold">{row.nama_mapel}<div className="text-xs font-normal text-[var(--muted)]">{row.kode || '-'}</div></td><td><Input type="number" min={1} max={8} value={row.beban_jp} onChange={(event) => setBobot((current) => current.map((item) => item.id_mapel === row.id_mapel ? { ...item, beban_jp: Number(event.target.value) } : item))} className="max-w-24" /></td><td><select value={row.alokasi_blok} onChange={(event) => setBobot((current) => current.map((item) => item.id_mapel === row.id_mapel ? { ...item, alokasi_blok: event.target.value } : item))} className={`${selectClass} max-w-48`}><option value="1">1 JP • 1 hari</option><option value="2">2 JP • 1 hari</option><option value="3">3 JP • 1 hari</option><option value="4">4 JP • 1 hari</option><option value="2+1">3 JP • 2+1</option><option value="2+2">4 JP • 2+2</option></select></td></tr>)}</tbody></table></div>
    </Card>

    <Card>
      <CardHeader className="flex items-center gap-2"><WandSparkles size={16} /> Generator Anti-Bentrok</CardHeader>
      <div className="space-y-4 p-4">
        <div><div className="mb-2 text-xs font-semibold">Cakupan kelas (kosong = seluruh sekolah)</div><div className="flex max-h-32 flex-wrap gap-2 overflow-auto rounded-lg border border-[var(--border)] p-3">{data.classes.map((item) => <label key={item.id_kelas} className="flex items-center gap-1.5 text-xs"><input type="checkbox" checked={classIds.includes(item.id_kelas)} onChange={(event) => { setClassIds((current) => event.target.checked ? [...current, item.id_kelas] : current.filter((id) => id !== item.id_kelas)); setPreview(null); setPreviewPayload(null) }} className="accent-teal-nos" />{item.nama_kelas}</label>)}</div></div>
        <label className="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" checked={allowPartial} onChange={(event) => setAllowPartial(event.target.checked)} className="accent-teal-nos" /> Izinkan penerapan parsial jika sebagian mapel belum dapat ditempatkan</label>
        <div className="flex flex-wrap gap-2"><Button onClick={() => generatePreview.mutate()} disabled={generatePreview.isPending}><Play size={14} /> {generatePreview.isPending ? 'Menyusun…' : 'Pratinjau Tanpa Menyimpan'}</Button><Button variant="success" disabled={!preview || apply.isPending} onClick={() => setApplyConfirm(true)}><Save size={14} /> Terapkan Jadwal</Button><Button variant="danger" onClick={() => setClearConfirm(true)}><Trash2 size={14} /> Kosongkan Jadwal</Button></div>
        {preview && <div className="space-y-3 rounded-xl border border-teal-200 bg-teal-50/40 p-3 dark:border-teal-900 dark:bg-teal-950/20">
          <div className="flex flex-wrap items-center gap-2 text-sm"><strong>Hasil pratinjau:</strong><Badge tone="success">{preview.total_generated} slot</Badge><Badge tone="info">{preview.total_classes} kelas</Badge>{preview.unassigned.length > 0 && <Badge tone="warning">{preview.unassigned.length} belum terpasang</Badge>}</div>
          {preview.unassigned.length > 0 && <div className="flex items-start gap-2 text-xs text-amber-700 dark:text-amber-300"><AlertTriangle size={14} className="mt-0.5 shrink-0" /> Sebagian mapel belum mendapatkan slot. Tinjau aturan/ketersediaan atau aktifkan penerapan parsial.</div>}
          <DataTable<GeneratorPreview['rows'][number]> rows={preview.rows} getRowKey={(row) => String(row.id_kelas) + '-' + String(row.id_hari) + '-' + String(row.jam_ke)} emptyTitle="Generator tidak menghasilkan slot" columns={[
            { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas }, { key: 'hari', header: 'Hari', render: (row) => dayNames[row.id_hari] }, { key: 'jam', header: 'Jam', render: (row) => row.jam_ke }, { key: 'mapel', header: 'Mapel', render: (row) => row.nama_mapel }, { key: 'guru', header: 'Guru', render: (row) => row.nama_guru }, { key: 'ruang', header: 'Ruang', render: (row) => row.ruang || '-' },
          ]} />
        </div>}
      </div>
    </Card>

    <Card>
      <CardHeader className="flex items-center gap-2"><Settings2 size={16} /> Aturan Generator</CardHeader>
      <form onSubmit={ruleForm.handleSubmit((values) => saveRule.mutate(values))} className="grid gap-3 border-b border-[var(--border)] p-4 sm:grid-cols-2 lg:grid-cols-5">
        <FormField label="Guru (jika relevan)"><select {...ruleForm.register('id_guru', { valueAsNumber: true })} className={selectClass}><option value={0}>Semua / tidak ada</option>{data.guru.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>
        <FormField label="Jenis Aturan"><select {...ruleForm.register('rule_type')} className={selectClass}><option value="guru_hari_off">Hari libur guru</option><option value="guru_max_jam_hari">Maks jam / hari</option><option value="mapel_jam_pagi">Prioritas jam pagi</option><option value="locked_slot">Slot terkunci</option><option value="khusus_ruang">Khusus ruang</option></select></FormField>
        <FormField label="Nilai Target" error={ruleForm.formState.errors.target_value?.message}><Input {...ruleForm.register('target_value')} placeholder={targetPlaceholder} /></FormField>
        <FormField label="Keterangan"><Input {...ruleForm.register('keterangan')} /></FormField>
        <div className="flex items-end"><Button type="submit" disabled={saveRule.isPending}>Tambah Aturan</Button></div>
      </form>
      <DataTable<JadwalRule> rows={data.rules} getRowKey={(row) => row.id} emptyTitle="Belum ada aturan khusus" columns={[
        { key: 'guru', header: 'Guru', render: (row) => row.nama_guru || 'Semua' }, { key: 'type', header: 'Aturan', render: (row) => row.rule_type.replace(/_/g, ' ') }, { key: 'target', header: 'Target', render: (row) => row.target_value }, { key: 'ket', header: 'Keterangan', render: (row) => row.keterangan || '-' }, { key: 'aksi', header: 'Aksi', render: (row) => <Button size="sm" variant="ghost" onClick={() => deleteRule.mutate(row.id)}><Trash2 size={13} className="text-red-600" /></Button> },
      ]} />
    </Card>

    <ConfirmDialog open={applyConfirm} onClose={() => setApplyConfirm(false)} onConfirm={() => apply.mutate()} title="Terapkan Jadwal?" description={classIds.length ? 'Jadwal kelas yang dipilih akan diganti dengan hasil generator.' : 'Seluruh jadwal periode aktif akan diganti dengan hasil generator.'} confirmLabel="Terapkan Jadwal" variant="primary" loading={apply.isPending} />
    <ConfirmDialog open={clearConfirm} onClose={() => setClearConfirm(false)} onConfirm={() => clear.mutate()} title="Kosongkan Seluruh Jadwal?" description="Tindakan ini menghapus jadwal untuk semua kelas pada TP/semester aktif." confirmLabel="Kosongkan" loading={clear.isPending} />
    <ConfirmDialog open={resetBobotConfirm} onClose={() => setResetBobotConfirm(false)} onConfirm={() => resetBobot.mutate()} title="Reset Beban JP?" description="Beban JP akan dikembalikan ke standar kurikulum." confirmLabel="Reset" variant="primary" loading={resetBobot.isPending} />
  </div>
}
