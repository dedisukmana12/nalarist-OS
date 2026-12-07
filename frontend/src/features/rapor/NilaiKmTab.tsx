import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Pencil, Plus, Save, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import type { RaporNilaiGrid, RaporOptions, RaporTp } from './types'

const tpSchema = z.object({
  id_mapel: z.coerce.number().int().positive(), tingkat: z.string().min(1), fase: z.string().min(1),
  kode_tp: z.string().min(1), deskripsi_tp: z.string().min(3), kktp_nilai: z.coerce.number().min(0).max(100), urutan: z.coerce.number().min(1),
  id_perangkat_atp: z.coerce.number().int().optional().nullable(),
})
type TpForm = z.infer<typeof tpSchema>

interface AtpOption {
  id: number
  judul: string
  tingkat: string
  fase: string
  nama_mapel: string
}

function TpDialog({ tp, options, onClose, onSaved }: { tp: RaporTp | null; options: RaporOptions; onClose: () => void; onSaved: () => void }) {
  const { register, handleSubmit, watch, formState: { errors } } = useForm<TpForm>({ resolver: zodResolver(tpSchema), defaultValues: tp ? { ...tp, id_perangkat_atp: (tp as any).id_perangkat_atp || null } : { id_mapel: options.mapel[0]?.id_mapel ?? 0, tingkat: options.kelas[0]?.level_id.toString() ?? '1', fase: 'D', kode_tp: '', deskripsi_tp: '', kktp_nilai: 75, urutan: 1, id_perangkat_atp: null } })
  const qc = useQueryClient(); const { toast } = useToast()
  
  const idMapel = watch('id_mapel')
  const tingkat = watch('tingkat')
  
  // Fetch ATP options when mapel or tingkat changes
  const atpQuery = useQuery({ 
    queryKey: ['atp-options', idMapel, tingkat], 
    queryFn: async () => {
      if (!idMapel) return { atp_options: [] }
      return apiFetch<{ atp_options: AtpOption[] }>(`/rapor/atp-options?id_mapel=${idMapel}&level_id=${tingkat}`)
    },
    enabled: Boolean(idMapel)
  })
  
  const save = useMutation({ mutationFn: (values: TpForm) => apiFetch('/rapor/tp/save', { method: 'POST', body: { ...values, id: tp?.id, id_perangkat_atp: values.id_perangkat_atp || null } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-grid'] }); onSaved(); onClose(); toast('TP/KKTP disimpan.', 'success') } })
  
  return <Dialog open onClose={onClose} title={`${tp ? 'Edit' : 'Tambah'} TP / KKTP`}><form className="space-y-3" onSubmit={handleSubmit((values) => save.mutate(values))}><label className="block text-xs font-semibold">Mapel<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" {...register('id_mapel')}>{options.mapel.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></label><div className="grid grid-cols-3 gap-2"><label className="text-xs font-semibold">Tingkat<Input className="mt-1" {...register('tingkat')} /></label><label className="text-xs font-semibold">Fase<Input className="mt-1" {...register('fase')} /></label><label className="text-xs font-semibold">Urutan<Input className="mt-1" type="number" {...register('urutan')} /></label></div><label className="block text-xs font-semibold">Sumber ATP (Opsional)<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" {...register('id_perangkat_atp')} disabled={atpQuery.isLoading}><option value="">-- Tidak terkait ATP / Input Manual --</option>{(atpQuery.data && 'data' in atpQuery.data ? atpQuery.data.data.atp_options : atpQuery.data?.atp_options ?? []).map((atp: AtpOption) => <option key={atp.id} value={atp.id}>{atp.judul} (Tingkat {atp.tingkat}, Fase {atp.fase})</option>)}</select>{atpQuery.isLoading && <span className="text-xs text-[var(--muted)]">Memuat daftar ATP...</span>}</label><label className="block text-xs font-semibold">Kode TP<Input className="mt-1" {...register('kode_tp')} />{errors.kode_tp && <span className="text-red-600">{errors.kode_tp.message}</span>}</label><label className="block text-xs font-semibold">Deskripsi TP<Textarea className="mt-1" {...register('deskripsi_tp')} />{errors.deskripsi_tp && <span className="text-red-600">{errors.deskripsi_tp.message}</span>}</label><label className="block text-xs font-semibold">KKTP<Input className="mt-1" type="number" min={0} max={100} {...register('kktp_nilai')} /></label><div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={onClose}>Batal</Button><Button type="submit" disabled={save.isPending}><Save size={14} /> Simpan</Button></div>{save.error && <div className="text-sm font-semibold text-red-600">{(save.error as Error).message}</div>}</form></Dialog>
}

type Draft = Record<string, { sumatif: Record<number, string>; formatif: Record<number, string>; sas: string }>
function NilaiGridEditor({ grid, onSaved }: { grid: RaporNilaiGrid; onSaved: () => void }) {
  const [draft, setDraft] = useState<Draft>(() => {
    const next: Draft = {}
    for (const student of grid.siswa) {
      const sumatif: Record<number, string> = {}; const formatif: Record<number, string> = {}
      for (const tp of grid.tp) { const row = grid.nilai_tp[student.id_siswa]?.[tp.id]; sumatif[tp.id] = row?.nilai_sumatif?.toString() ?? ''; formatif[tp.id] = row?.nilai_formatif?.toString() ?? '' }
      next[student.id_siswa] = { sumatif, formatif, sas: grid.nilai_akhir[student.id_siswa]?.nilai_sas?.toString() ?? '' }
    }
    return next
  })
  const qc = useQueryClient(); const { toast } = useToast(); const locked = Boolean(grid.nilai_dikunci)
  const save = useMutation({ mutationFn: () => apiFetch('/rapor/nilai/save', { method: 'POST', body: { id_kelas: grid.kelas.id_kelas, id_mapel: grid.tp[0]?.id_mapel, items: grid.siswa.map((student) => ({ id_siswa: student.id_siswa, sumatif: draft[student.id_siswa].sumatif, formatif: draft[student.id_siswa].formatif, sas: draft[student.id_siswa].sas })) } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-grid'] }); onSaved(); toast('Nilai KM berhasil disimpan.', 'success') } })
  const setCell = (sid: number, field: 'sumatif' | 'formatif', tpId: number, value: string) => setDraft((current) => ({ ...current, [sid]: { ...current[sid], [field]: { ...current[sid][field], [tpId]: value } } }))
  if (!grid.tp.length) return <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada TP untuk mapel/tingkat ini. Tambahkan TP terlebih dahulu.</div>
  return <div className="space-y-3"><div className="overflow-x-auto"><table className="w-full text-sm"><thead><tr><th className="p-3">Siswa</th>{grid.tp.map((tp) => <th key={tp.id} className="p-3 text-center">{tp.kode_tp}<div className="text-[10px] font-normal text-[var(--muted)]">KKTP {tp.kktp_nilai}</div></th>)}<th className="p-3">SAS</th><th className="p-3">Akhir</th><th className="p-3">Deskripsi</th></tr></thead><tbody>{grid.siswa.map((student) => <tr key={student.id_siswa} className="border-t border-[var(--border)] align-top"><td className="p-3"><div className="font-bold">{student.nama}</div><div className="text-xs text-[var(--muted)]">{student.nis}</div></td>{grid.tp.map((tp) => <td key={tp.id} className="p-2"><div className="space-y-1"><Input aria-label={`Formatif ${student.nama} ${tp.kode_tp}`} className="min-w-20" type="number" min={0} max={100} step="0.01" value={draft[student.id_siswa].formatif[tp.id] ?? ''} disabled={locked} onChange={(event) => setCell(student.id_siswa, 'formatif', tp.id, event.target.value)} /><Input aria-label={`Sumatif ${student.nama} ${tp.kode_tp}`} className="min-w-20" type="number" min={0} max={100} step="0.01" value={draft[student.id_siswa].sumatif[tp.id] ?? ''} disabled={locked} onChange={(event) => setCell(student.id_siswa, 'sumatif', tp.id, event.target.value)} /></div></td>)}<td className="p-2"><Input className="min-w-20" type="number" min={0} max={100} step="0.01" value={draft[student.id_siswa].sas} disabled={locked} onChange={(event) => setDraft({ ...draft, [student.id_siswa]: { ...draft[student.id_siswa], sas: event.target.value } })} /></td><td className="p-3 font-extrabold text-teal-nos">{grid.nilai_akhir[student.id_siswa]?.nilai_akhir ?? '-'}</td><td className="max-w-xs p-3 text-xs"><div>{grid.nilai_akhir[student.id_siswa]?.deskripsi_tertinggi}</div><div className="mt-1 text-amber-700">{grid.nilai_akhir[student.id_siswa]?.deskripsi_bimbingan}</div></td></tr>)}</tbody></table></div><div className="flex items-center justify-between gap-2"><span className="text-xs text-[var(--muted)]">F = formatif, S = sumatif. Nilai akhir dihitung ulang oleh server.</span><Button onClick={() => save.mutate()} disabled={save.isPending || locked}><Save size={14} /> Simpan Nilai</Button></div>{save.error && <div className="text-sm font-semibold text-red-600">{(save.error as Error).message}</div>}</div>
}

export function NilaiKmTab({ boot, options }: { boot: BootstrapData; options: RaporOptions }) {
  const qc = useQueryClient(); const { toast } = useToast(); const canInput = boot.user.permissions.rapor.teach
  const [classId, setClassId] = useState(''); const [mapelId, setMapelId] = useState(''); const [tpDialog, setTpDialog] = useState<{ tp: RaporTp | null } | null>(null); const [deleteTp, setDeleteTp] = useState<RaporTp | null>(null)
  const gridQuery = useQuery({ queryKey: ['rapor-grid', classId, mapelId], queryFn: async () => apiFetch<RaporNilaiGrid>(`/rapor/nilai/grid?id_kelas=${classId}&id_mapel=${mapelId}`), enabled: Boolean(classId && mapelId) })
  const removeTp = useMutation({ mutationFn: () => apiFetch('/rapor/tp/delete', { method: 'POST', body: { id: deleteTp?.id } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['rapor-grid'] }); setDeleteTp(null); toast('TP dihapus.', 'success') } })
  return <div className="space-y-4"><Card><CardHeader>Input Nilai Kurikulum Merdeka</CardHeader><div className="grid gap-2 p-3 md:grid-cols-3"><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={classId} onChange={(event) => setClassId(event.target.value)}><option value="">Pilih kelas</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={mapelId} onChange={(event) => setMapelId(event.target.value)}><option value="">Pilih mapel</option>{options.mapel.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select>{canInput && <Button onClick={() => setTpDialog({ tp: null })}><Plus size={14} /> Tambah TP</Button>}</div></Card>{gridQuery.isLoading ? <Skeleton className="h-64" /> : gridQuery.error ? <div className="rounded-xl bg-red-500/10 p-3 text-sm font-semibold text-red-600">{(gridQuery.error as Error).message}</div> : gridQuery.data ? <><Card><CardHeader className="flex items-center justify-between"><span>TP & KKTP</span><Badge tone={gridQuery.data.data.nilai_dikunci ? 'warning' : 'success'}>{gridQuery.data.data.nilai_dikunci ? 'Dikunci' : 'Terbuka'}</Badge></CardHeader><div className="divide-y divide-[var(--border)]">{gridQuery.data.data.tp.map((tp) => <div key={tp.id} className="flex items-center justify-between gap-3 p-3 text-sm"><div><div className="font-bold">{tp.kode_tp} — {tp.deskripsi_tp}</div><div className="text-xs text-[var(--muted)]">Tingkat {tp.tingkat} • Fase {tp.fase} • KKTP {tp.kktp_nilai}</div></div>{canInput && <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => setTpDialog({ tp })}><Pencil size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleteTp(tp)}><Trash2 size={13} /></Button></div>}</div>)}</div></Card><Card><CardHeader>Grid Nilai Siswa</CardHeader><NilaiGridEditor key={`${classId}-${mapelId}-${gridQuery.dataUpdatedAt}`} grid={gridQuery.data.data} onSaved={() => gridQuery.refetch()} /></Card></> : null}{tpDialog && <TpDialog tp={tpDialog.tp} options={options} onClose={() => setTpDialog(null)} onSaved={() => gridQuery.refetch()} />}<ConfirmDialog open={Boolean(deleteTp)} onClose={() => setDeleteTp(null)} onConfirm={() => removeTp.mutate()} title="Hapus TP?" description="Nilai TP yang terkait juga akan dihapus." loading={removeTp.isPending} confirmLabel="Hapus" /></div>
}
