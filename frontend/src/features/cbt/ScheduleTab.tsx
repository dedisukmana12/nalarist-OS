import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarClock, CheckCircle2, Pencil, Play, Plus, Save, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import type { CbtBank, CbtOptions, CbtPackageProgress, CbtSchedule } from './types'

type ScheduleForm = {
  id?: number; id_bank: string; id_jenis: string; tgl_mulai: string; tgl_selesai: string; durasi_ujian: number; jam_ke: number; jarak: number
  acak_soal: boolean; acak_opsi: boolean; hasil_tampil: boolean; token: boolean; ulang: boolean; reset_login: boolean; status: boolean; exam_browser_required: boolean
}
const emptySchedule: ScheduleForm = { id_bank: '', id_jenis: '', tgl_mulai: '', tgl_selesai: '', durasi_ujian: 90, jam_ke: 0, jarak: 0, acak_soal: true, acak_opsi: true, hasil_tampil: false, token: true, ulang: false, reset_login: true, status: true, exam_browser_required: false }
const localInput = (value: string) => value.includes('T') ? value.slice(0, 16) : value.replace(' ', 'T').slice(0, 16)
const apiDate = (value: string) => value.replace('T', ' ')

export function ScheduleTab({ boot, options, banks, onNotice }: { boot: BootstrapData; options: CbtOptions; banks: CbtBank[]; onNotice: (message: string) => void }) {
  const qc = useQueryClient()
  const canManage = boot.user.permissions.cbt.manage
  const canProktor = boot.user.permissions.cbt.proktor
  const [dialog, setDialog] = useState(false)
  const [form, setForm] = useState<ScheduleForm>(emptySchedule)
  const [selectedId, setSelectedId] = useState<number | null>(null)
  const [deleteTarget, setDeleteTarget] = useState<CbtSchedule | null>(null)
  const [generating, setGenerating] = useState(false)
  const [progress, setProgress] = useState<CbtPackageProgress | null>(null)
  const schedulesQuery = useQuery({ queryKey: ['cbt-schedules'], queryFn: async () => apiFetch<CbtSchedule[]>('/cbt/schedules') })
  const schedules = schedulesQuery.data?.data ?? []
  const selected = schedules.find((item) => item.id_jadwal === selectedId) ?? schedules[0] ?? null
  useEffect(() => { setProgress(null) }, [selected?.id_jadwal])
  const progressQuery = useQuery({
    queryKey: ['cbt-package-progress', selected?.id_jadwal],
    queryFn: async () => apiFetch<CbtPackageProgress>(`/cbt/packages/progress?id_jadwal=${selected?.id_jadwal}`),
    enabled: Boolean(selected),
    refetchInterval: generating ? 3000 : false,
  })
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['cbt-schedules'] }); qc.invalidateQueries({ queryKey: ['cbt-overview'] }); qc.invalidateQueries({ queryKey: ['cbt-package-progress'] }) }
  const save = useMutation({
    mutationFn: () => apiFetch<{ id: number }>('/cbt/schedules/save', { method: 'POST', body: {
      ...form, id_bank: Number(form.id_bank), id_jenis: Number(form.id_jenis), tgl_mulai: apiDate(form.tgl_mulai), tgl_selesai: apiDate(form.tgl_selesai),
      acak_soal: form.acak_soal ? 1 : 0, acak_opsi: form.acak_opsi ? 1 : 0, hasil_tampil: form.hasil_tampil ? 1 : 0, token: form.token ? 1 : 0,
      ulang: form.ulang ? 1 : 0, reset_login: form.reset_login ? 1 : 0, status: form.status ? 1 : 0, exam_browser_required: form.exam_browser_required ? 1 : 0,
    } }),
    onSuccess: (response) => { invalidate(); setSelectedId(response.data.id); setDialog(false); onNotice('Jadwal ujian berhasil disimpan.') },
  })
  const setStatus = useMutation({
    mutationFn: ({ id, active }: { id: number; active: boolean }) => apiFetch('/cbt/schedules/status', { method: 'POST', body: { id, aktif: active } }),
    onSuccess: () => { invalidate(); onNotice('Status jadwal diperbarui.') },
  })
  const remove = useMutation({
    mutationFn: () => apiFetch('/cbt/schedules/delete', { method: 'POST', body: { id: deleteTarget?.id_jadwal } }),
    onSuccess: () => { invalidate(); setDeleteTarget(null); onNotice('Jadwal ujian dihapus.') },
  })
  const openDialog = (schedule?: CbtSchedule) => {
    setForm(schedule ? {
      id: schedule.id_jadwal, id_bank: String(schedule.id_bank), id_jenis: String(schedule.id_jenis), tgl_mulai: localInput(schedule.tgl_mulai), tgl_selesai: localInput(schedule.tgl_selesai),
      durasi_ujian: schedule.durasi_ujian, jam_ke: schedule.jam_ke, jarak: schedule.jarak, acak_soal: Boolean(schedule.acak_soal), acak_opsi: Boolean(schedule.acak_opsi),
      hasil_tampil: Boolean(schedule.hasil_tampil), token: Boolean(schedule.token), ulang: Boolean(schedule.ulang), reset_login: Boolean(schedule.reset_login), status: Boolean(schedule.status), exam_browser_required: Boolean(schedule.exam_browser_required),
    } : { ...emptySchedule })
    setDialog(true)
  }
  const preGenerate = async () => {
    if (!selected) return
    setGenerating(true); setProgress(progressQuery.data?.data ?? null)
    try {
      let offset = 0
      let latest: CbtPackageProgress
      do {
        const response = await apiFetch<CbtPackageProgress>('/cbt/packages/pre-generate', { method: 'POST', body: { id_jadwal: selected.id_jadwal, offset, limit: 100 } })
        latest = response.data; setProgress(latest)
        offset = latest.next_offset ?? offset + (latest.processed ?? 0)
        if (!latest.processed) break
      } while (latest.remaining > 0 && offset < latest.total_peserta)
      invalidate(); onNotice(`Paket siap: ${latest.prepared}/${latest.total_peserta} peserta.`)
    } catch (error) { onNotice((error as Error).message) } finally { setGenerating(false) }
  }
  const currentProgress = progress ?? progressQuery.data?.data ?? null
  const error = schedulesQuery.error || progressQuery.error || save.error || setStatus.error || remove.error
  const availableBanks = banks.filter((bank) => bank.status === 1 && bank.status_soal === 1 && (!schedules.some((schedule) => schedule.id_bank === bank.id_bank) || bank.id_bank === Number(form.id_bank)))

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2"><div className="text-sm font-semibold text-[var(--muted)]">Jadwal, alokasi waktu, aktivasi, dan paket soal peserta</div>{canManage && <Button size="sm" onClick={() => openDialog()}><Plus size={14} /> Jadwal Baru</Button>}</div>
      {error && <div className="rounded-xl border border-red-500/40 bg-red-500/10 p-3 text-sm font-semibold text-red-600">{(error as Error).message}</div>}
      <div className="grid gap-4 lg:grid-cols-[1fr_360px]">
        <Card>
          <CardHeader>Daftar Jadwal Ujian</CardHeader>
          {schedulesQuery.isLoading ? (
            <Skeleton className="m-4 h-64" />
          ) : (
            <div className="divide-y divide-[var(--border)]">
              {schedules.map((schedule) => (
                <div
                  key={schedule.id_jadwal}
                  role="button"
                  tabIndex={0}
                  onClick={() => setSelectedId(schedule.id_jadwal)}
                  onKeyDown={(event) => { if (event.key === 'Enter') setSelectedId(schedule.id_jadwal) }}
                  className={`w-full cursor-pointer p-4 text-left text-sm transition hover:bg-black/5 dark:hover:bg-white/5 ${selected?.id_jadwal === schedule.id_jadwal ? 'bg-teal-nos/10' : ''}`}
                >
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                      <div className="font-bold">#{schedule.id_jadwal} — {schedule.bank_kode} / {schedule.nama_mapel}</div>
                      <div className="text-xs text-[var(--muted)]">{schedule.tgl_mulai} s/d {schedule.tgl_selesai} • {schedule.durasi_ujian} menit • {schedule.nama_jenis}</div>
                    </div>
                    <div className="flex items-center gap-2" onClick={(event) => event.stopPropagation()}>
                      <Badge tone={schedule.status ? 'success' : 'neutral'}>{schedule.status ? 'Aktif' : 'Nonaktif'}</Badge>
                      {canManage && <>
                        <Button size="sm" variant="ghost" onClick={() => openDialog(schedule)}><Pencil size={13} /></Button>
                        <Button size="sm" variant="ghost" onClick={() => setDeleteTarget(schedule)}><Trash2 size={13} /></Button>
                      </>}
                    </div>
                  </div>
                </div>
              ))}
              {schedules.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada jadwal ujian.</div>}
            </div>
          )}
        </Card>
        <Card className="self-start"><CardHeader className="flex items-center gap-2"><CalendarClock size={16} /> Paket Soal Peserta</CardHeader>{selected ? <div className="space-y-4 p-4"><div><div className="font-bold">{selected.bank_kode}</div><div className="text-xs text-[var(--muted)]">{selected.nama_mapel} • #{selected.id_jadwal}</div></div>{currentProgress ? <><div className="flex items-center justify-between text-sm"><span>Peserta siap</span><strong>{currentProgress.prepared}/{currentProgress.total_peserta}</strong></div><div className="h-2 overflow-hidden rounded-full bg-black/10 dark:bg-white/10"><div className="h-full rounded-full bg-teal-nos transition-all" style={{ width: `${currentProgress.persen}%` }} /></div><div className="grid grid-cols-2 gap-2 text-xs text-[var(--muted)]"><span>{currentProgress.expected_per_peserta} butir / peserta</span><span>{currentProgress.remaining} belum siap</span></div></> : <Skeleton className="h-20" />}{canManage && <Button size="sm" variant="outline" onClick={() => setStatus.mutate({ id: selected.id_jadwal, active: !selected.status })}>{selected.status ? 'Nonaktifkan' : 'Aktifkan'} Jadwal</Button>}{canProktor && <Button onClick={preGenerate} disabled={generating || !currentProgress?.total_peserta}><Play size={14} /> {generating ? 'Menyiapkan paket…' : 'Siapkan / Pre-Generate Paket Soal'}</Button>}{currentProgress?.created !== undefined && <div className="flex items-center gap-2 text-xs text-[var(--muted)]"><CheckCircle2 size={14} /> {currentProgress.created} baris baru • {currentProgress.skipped_aktif} dilewati</div>}<p className="text-xs leading-relaxed text-[var(--muted)]">Proses berjalan bertahap per 100 peserta. Paket dan jawaban yang sudah ada tidak akan ditimpa.</p></div> : <div className="p-8 text-center text-sm text-[var(--muted)]">Pilih jadwal untuk melihat kesiapan paket.</div>}</Card>
      </div>

      <Dialog open={dialog} onClose={() => setDialog(false)} wide title={`${form.id ? 'Edit' : 'Tambah'} Jadwal Ujian`}>
        <div className="grid gap-3 md:grid-cols-2">
          <label className="text-xs font-semibold">Bank Soal<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={form.id_bank} onChange={(event) => setForm({ ...form, id_bank: event.target.value })}><option value="">Pilih bank lengkap & aktif</option>{availableBanks.map((bank) => <option key={bank.id_bank} value={bank.id_bank}>{bank.bank_kode} — {bank.nama_mapel}</option>)}</select></label>
          <label className="text-xs font-semibold">Jenis Ujian<select className="mt-1 w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={form.id_jenis} onChange={(event) => setForm({ ...form, id_jenis: event.target.value })}><option value="">Pilih jenis</option>{options.jenis.map((item) => <option key={item.id_jenis} value={item.id_jenis}>{item.nama_jenis}</option>)}</select></label>
          <label className="text-xs font-semibold">Mulai<Input className="mt-1" type="datetime-local" value={form.tgl_mulai} onChange={(event) => setForm({ ...form, tgl_mulai: event.target.value })} /></label>
          <label className="text-xs font-semibold">Selesai<Input className="mt-1" type="datetime-local" value={form.tgl_selesai} onChange={(event) => setForm({ ...form, tgl_selesai: event.target.value })} /></label>
          <label className="text-xs font-semibold">Durasi Ujian (menit)<Input className="mt-1" type="number" min={1} value={form.durasi_ujian} onChange={(event) => setForm({ ...form, durasi_ujian: Number(event.target.value) })} /></label>
          <label className="text-xs font-semibold">Jam Ke<Input className="mt-1" type="number" min={0} value={form.jam_ke} onChange={(event) => setForm({ ...form, jam_ke: Number(event.target.value) })} /></label>
          <label className="text-xs font-semibold">Jarak Antar Sesi (menit)<Input className="mt-1" type="number" min={0} value={form.jarak} onChange={(event) => setForm({ ...form, jarak: Number(event.target.value) })} /></label>
          <div className="grid grid-cols-2 gap-2 md:col-span-2">{([['acak_soal', 'Acak soal'], ['acak_opsi', 'Acak opsi'], ['token', 'Wajib token'], ['reset_login', 'Izinkan reset login'], ['ulang', 'Izinkan ulang ujian'], ['hasil_tampil', 'Tampilkan hasil'], ['status', 'Jadwal aktif'], ['exam_browser_required', 'Wajib ExamBrowser']] as const).map(([key, label]) => <label key={key} className="flex items-center gap-2 text-sm"><input type="checkbox" checked={form[key]} onChange={(event) => setForm({ ...form, [key]: event.target.checked })} /> {label}</label>)}</div>
        </div>
        {save.error && <div className="mt-3 text-sm font-semibold text-red-600">{(save.error as Error).message}</div>}
        <div className="mt-4 flex justify-end gap-2"><Button variant="outline" onClick={() => setDialog(false)}>Batal</Button><Button onClick={() => save.mutate()} disabled={save.isPending || !form.id_bank || !form.id_jenis || !form.tgl_mulai || !form.tgl_selesai}><Save size={14} /> Simpan Jadwal</Button></div>
      </Dialog>
      <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => remove.mutate()} title="Hapus jadwal ujian?" description="Jadwal yang sudah memiliki paket atau log ujian tidak dapat dihapus." loading={remove.isPending} confirmLabel="Hapus" />
    </div>
  )
}
