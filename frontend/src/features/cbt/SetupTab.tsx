import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { DoorOpen, Hash, Plus, RefreshCw, Save, ShieldCheck, Trash2, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import type { CbtOptions, CbtParticipant, CbtProctor, CbtSchedule } from './types'

type MasterType = 'jenis' | 'ruang' | 'sesi'
type MasterItem = { id?: number; nama?: string; kode?: string; waktu_mulai?: string; waktu_akhir?: string; aktif?: number }

export function SetupTab({ boot, options, schedules, onNotice }: { boot: BootstrapData; options: CbtOptions; schedules: CbtSchedule[]; onNotice: (message: string) => void }) {
  const qc = useQueryClient()
  const canManage = boot.user.permissions.cbt.manage
  const [section, setSection] = useState<'master' | 'peserta' | 'pengawas'>('master')
  const [masterDialog, setMasterDialog] = useState<{ type: MasterType; item: MasterItem } | null>(null)
  const [masterForm, setMasterForm] = useState<MasterItem>({})
  const [deleteTarget, setDeleteTarget] = useState<{ type: MasterType; id: number } | null>(null)
  const [filters, setFilters] = useState({ id_kelas: '', ruang_id: '', sesi_id: '', q: '' })
  const [numberTarget, setNumberTarget] = useState<CbtParticipant | null>(null)
  const [number, setNumber] = useState('')
  const [placementTarget, setPlacementTarget] = useState<CbtParticipant | null>(null)
  const [placement, setPlacement] = useState({ ruang_id: '', sesi_id: '' })
  const [bulkNumbers, setBulkNumbers] = useState({ id_kelas: '', prefix: 'P' })
  const [bulkPlacement, setBulkPlacement] = useState({ id_kelas: '', ruang_id: '', sesi_id: '' })
  const [scheduleId, setScheduleId] = useState('')
  const [proctorForm, setProctorForm] = useState({ id_guru: '', id_ruang: '', id_sesi: '' })
  const [deleteProctor, setDeleteProctor] = useState<CbtProctor | null>(null)

  const invalidate = () => { qc.invalidateQueries({ queryKey: ['cbt-options'] }); qc.invalidateQueries({ queryKey: ['cbt-overview'] }); qc.invalidateQueries({ queryKey: ['cbt-participants'] }); qc.invalidateQueries({ queryKey: ['cbt-proctors'] }) }
  const masterSave = useMutation({
    mutationFn: () => apiFetch<{ id: number }>(`/cbt/master/${masterDialog?.type}/save`, { method: 'POST', body: { ...masterForm, id: masterDialog?.item.id } }),
    onSuccess: () => { invalidate(); setMasterDialog(null); onNotice('Data master CBT disimpan.') },
  })
  const masterDelete = useMutation({
    mutationFn: () => apiFetch(`/cbt/master/${deleteTarget?.type}/delete`, { method: 'POST', body: { id: deleteTarget?.id } }),
    onSuccess: () => { invalidate(); setDeleteTarget(null); onNotice('Data master CBT dihapus.') },
  })
  const participantsQuery = useQuery({
    queryKey: ['cbt-participants', filters],
    queryFn: async () => apiFetch<CbtParticipant[]>(`/cbt/participants?${new URLSearchParams(filters)}`),
    enabled: section === 'peserta',
  })
  const numberSave = useMutation({
    mutationFn: () => apiFetch('/cbt/participants/number', { method: 'POST', body: { id_siswa: numberTarget?.id_siswa, nomor_peserta: number } }),
    onSuccess: () => { invalidate(); setNumberTarget(null); onNotice('Nomor peserta disimpan.') },
  })
  const generateNumbers = useMutation({
    mutationFn: () => apiFetch<{ created: number; skipped: number }>('/cbt/participants/generate-numbers', { method: 'POST', body: bulkNumbers }),
    onSuccess: (response) => { invalidate(); onNotice(`${response.data.created} nomor peserta dibuat, ${response.data.skipped} dilewati.`) },
  })
  const placementSave = useMutation({
    mutationFn: () => apiFetch('/cbt/placements', { method: 'POST', body: { siswa_id: placementTarget?.id_siswa, ...placement } }),
    onSuccess: () => { invalidate(); setPlacementTarget(null); onNotice('Penempatan ruang/sesi disimpan.') },
  })
  const bulkPlacementSave = useMutation({
    mutationFn: () => apiFetch<{ processed: number }>('/cbt/placements/generate', { method: 'POST', body: bulkPlacement }),
    onSuccess: (response) => { invalidate(); onNotice(`${response.data.processed} peserta ditempatkan.`) },
  })
  const proctorsQuery = useQuery({
    queryKey: ['cbt-proctors', scheduleId],
    queryFn: async () => apiFetch<CbtProctor[]>(`/cbt/proctors?id_jadwal=${scheduleId}`),
    enabled: section === 'pengawas' && Boolean(scheduleId),
  })
  const proctorSave = useMutation({
    mutationFn: () => apiFetch('/cbt/proctors/save', { method: 'POST', body: { id_jadwal: scheduleId, ...proctorForm } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['cbt-proctors'] }); setProctorForm({ id_guru: '', id_ruang: '', id_sesi: '' }); onNotice('Pengawas ditambahkan.') },
  })
  const proctorDelete = useMutation({
    mutationFn: () => apiFetch('/cbt/proctors/delete', { method: 'POST', body: { id_pengawas: deleteProctor?.id_pengawas } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['cbt-proctors'] }); setDeleteProctor(null); onNotice('Penugasan pengawas dihapus.') },
  })

  const openMaster = (type: MasterType, item: MasterItem = {}) => { setMasterDialog({ type, item }); setMasterForm(item) }
  const masterRows = (type: MasterType): Array<{ id: number; nama: string; kode: string; waktu_mulai?: string; waktu_akhir?: string; aktif?: number }> => {
    if (type === 'jenis') return options.jenis.map((item) => ({ id: item.id_jenis, nama: item.nama_jenis, kode: item.kode_jenis }))
    if (type === 'ruang') return options.ruang.map((item) => ({ id: item.id_ruang, nama: item.nama_ruang, kode: item.kode_ruang }))
    return options.sesi.map((item) => ({ id: item.id_sesi, nama: item.nama_sesi, kode: item.kode_sesi, waktu_mulai: item.waktu_mulai, waktu_akhir: item.waktu_akhir, aktif: item.aktif }))
  }
  const mutationError = (...errors: Array<unknown>) => errors.find(Boolean) as Error | undefined

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2">
        {([['master', 'Master CBT', DoorOpen], ['peserta', 'Nomor & Penempatan', Users], ['pengawas', 'Pengawas', ShieldCheck]] as const).map(([key, label, Icon]) => (
          <Button key={key} size="sm" variant={section === key ? 'primary' : 'outline'} onClick={() => setSection(key)}><Icon size={14} /> {label}</Button>
        ))}
      </div>

      {section === 'master' && (
        <div className="grid gap-4 lg:grid-cols-3">
          {(['jenis', 'ruang', 'sesi'] as MasterType[]).map((type) => (
            <Card key={type}>
              <CardHeader className="flex items-center justify-between"><span>{type === 'jenis' ? 'Jenis Ujian' : type === 'ruang' ? 'Ruang Ujian' : 'Sesi Ujian'}</span>{canManage && <Button size="sm" variant="outline" onClick={() => openMaster(type)}><Plus size={13} /> Tambah</Button>}</CardHeader>
              <div className="divide-y divide-[var(--border)]">
                {masterRows(type).length === 0 && <EmptyState title="Belum ada data" />}
                {masterRows(type).map((item) => (
                  <div key={item.id} className="flex items-center justify-between gap-2 p-3 text-sm">
                    <div><div className="font-bold">{item.nama}</div><div className="text-xs text-[var(--muted)]">{item.kode}{item.waktu_mulai ? ` • ${item.waktu_mulai}–${item.waktu_akhir}` : ''}</div></div>
                    {canManage && <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => openMaster(type, item)}>Edit</Button><Button size="sm" variant="ghost" onClick={() => setDeleteTarget({ type, id: item.id })}><Trash2 size={13} /></Button></div>}
                  </div>
                ))}
              </div>
            </Card>
          ))}
        </div>
      )}

      {section === 'peserta' && (
        <div className="space-y-4">
          {canManage && <Card>
            <CardHeader>Generate Massal</CardHeader>
            <div className="grid gap-3 p-4 md:grid-cols-2">
              <div className="space-y-2 rounded-xl border border-[var(--border)] p-3">
                <div className="text-sm font-bold">Nomor Peserta</div>
                <select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bulkNumbers.id_kelas} onChange={(event) => setBulkNumbers({ ...bulkNumbers, id_kelas: event.target.value })}><option value="">Semua kelas</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
                <Input placeholder="Prefix nomor" value={bulkNumbers.prefix} onChange={(event) => setBulkNumbers({ ...bulkNumbers, prefix: event.target.value })} />
                <Button size="sm" onClick={() => generateNumbers.mutate()} disabled={generateNumbers.isPending}><Hash size={14} /> Generate Nomor</Button>
              </div>
              <div className="space-y-2 rounded-xl border border-[var(--border)] p-3">
                <div className="text-sm font-bold">Tempatkan Kelas</div>
                <select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bulkPlacement.id_kelas} onChange={(event) => setBulkPlacement({ ...bulkPlacement, id_kelas: event.target.value })}><option value="">Pilih kelas</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
                <div className="grid grid-cols-2 gap-2">
                  <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bulkPlacement.ruang_id} onChange={(event) => setBulkPlacement({ ...bulkPlacement, ruang_id: event.target.value })}><option value="">Ruang</option>{options.ruang.map((item) => <option key={item.id_ruang} value={item.id_ruang}>{item.nama_ruang}</option>)}</select>
                  <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={bulkPlacement.sesi_id} onChange={(event) => setBulkPlacement({ ...bulkPlacement, sesi_id: event.target.value })}><option value="">Sesi</option>{options.sesi.map((item) => <option key={item.id_sesi} value={item.id_sesi}>{item.nama_sesi}</option>)}</select>
                </div>
                <Button size="sm" onClick={() => bulkPlacementSave.mutate()} disabled={bulkPlacementSave.isPending || !bulkPlacement.id_kelas || !bulkPlacement.ruang_id || !bulkPlacement.sesi_id}><Users size={14} /> Tempatkan Massal</Button>
              </div>
            </div>
          </Card>}
          <Card>
            <CardHeader className="flex flex-wrap items-center justify-between gap-2"><span>Peserta & Nomor Ujian</span><Button size="sm" variant="outline" onClick={() => participantsQuery.refetch()}><RefreshCw size={13} /> Muat Ulang</Button></CardHeader>
            <div className="grid gap-2 p-3 sm:grid-cols-2 lg:grid-cols-4">
              <Input placeholder="Cari nama / NIS / nomor" value={filters.q} onChange={(event) => setFilters({ ...filters, q: event.target.value })} />
              <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={filters.id_kelas} onChange={(event) => setFilters({ ...filters, id_kelas: event.target.value })}><option value="">Semua kelas</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
              <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={filters.ruang_id} onChange={(event) => setFilters({ ...filters, ruang_id: event.target.value })}><option value="">Semua ruang</option>{options.ruang.map((item) => <option key={item.id_ruang} value={item.id_ruang}>{item.nama_ruang}</option>)}</select>
              <select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={filters.sesi_id} onChange={(event) => setFilters({ ...filters, sesi_id: event.target.value })}><option value="">Semua sesi</option>{options.sesi.map((item) => <option key={item.id_sesi} value={item.id_sesi}>{item.nama_sesi}</option>)}</select>
            </div>
            {participantsQuery.isLoading ? <Skeleton className="m-4 h-48" /> : <div className="overflow-x-auto"><table className="w-full text-sm"><thead className="bg-black/[0.02] text-left text-xs text-[var(--muted)] dark:bg-white/[0.02]"><tr><th className="p-3">Siswa</th><th className="p-3">Kelas</th><th className="p-3">Nomor</th><th className="p-3">Ruang / Sesi</th>{canManage && <th className="p-3">Aksi</th>}</tr></thead><tbody>
              {(participantsQuery.data?.data ?? []).map((student) => <tr key={student.id_siswa} className="border-t border-[var(--border)]"><td className="p-3"><div className="font-bold">{student.nama}</div><div className="text-xs text-[var(--muted)]">{student.nis}</div></td><td className="p-3">{student.nama_kelas || '-'}</td><td className="p-3 font-mono font-bold">{student.nomor_peserta || '-'}</td><td className="p-3 text-xs">{student.nama_ruang || '-'} / {student.nama_sesi || '-'}</td>{canManage && <td className="p-3"><div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => { setNumberTarget(student); setNumber(student.nomor_peserta ?? '') }}>Nomor</Button><Button size="sm" variant="outline" onClick={() => { setPlacementTarget(student); setPlacement({ ruang_id: String(student.ruang_id ?? ''), sesi_id: String(student.sesi_id ?? '') }) }}>Tempatkan</Button></div></td>}</tr>)}
            </tbody></table></div>}
          </Card>
        </div>
      )}

      {section === 'pengawas' && (
        <div className="space-y-4">
          <Card><CardHeader>Penugasan Pengawas per Jadwal</CardHeader><div className="p-4"><select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={scheduleId} onChange={(event) => setScheduleId(event.target.value)}><option value="">Pilih jadwal ujian</option>{schedules.map((schedule) => <option key={schedule.id_jadwal} value={schedule.id_jadwal}>#{schedule.id_jadwal} — {schedule.bank_kode} / {schedule.nama_mapel}</option>)}</select></div></Card>
          {canManage && scheduleId && <Card><CardHeader>Tambah Pengawas</CardHeader><div className="grid gap-2 p-4 md:grid-cols-4"><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={proctorForm.id_guru} onChange={(event) => setProctorForm({ ...proctorForm, id_guru: event.target.value })}><option value="">Guru</option>{options.guru.map((guru) => <option key={guru.id_guru} value={guru.id_guru}>{guru.nama_guru}</option>)}</select><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={proctorForm.id_ruang} onChange={(event) => setProctorForm({ ...proctorForm, id_ruang: event.target.value })}><option value="">Ruang</option>{options.ruang.map((room) => <option key={room.id_ruang} value={room.id_ruang}>{room.nama_ruang}</option>)}</select><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={proctorForm.id_sesi} onChange={(event) => setProctorForm({ ...proctorForm, id_sesi: event.target.value })}><option value="">Sesi</option>{options.sesi.map((session) => <option key={session.id_sesi} value={session.id_sesi}>{session.nama_sesi}</option>)}</select><Button onClick={() => proctorSave.mutate()} disabled={proctorSave.isPending || !proctorForm.id_guru || !proctorForm.id_ruang || !proctorForm.id_sesi}><Plus size={14} /> Simpan</Button></div></Card>}
          <Card><CardHeader>Daftar Pengawas</CardHeader>{proctorsQuery.isLoading ? <Skeleton className="m-4 h-32" /> : <div className="divide-y divide-[var(--border)]">{(proctorsQuery.data?.data ?? []).map((proctor) => <div key={proctor.id_pengawas} className="flex items-center justify-between gap-2 p-3 text-sm"><div><div className="font-bold">{proctor.nama_guru}</div><div className="text-xs text-[var(--muted)]">{proctor.nama_ruang} • {proctor.nama_sesi}</div></div>{canManage && <Button size="sm" variant="ghost" onClick={() => setDeleteProctor(proctor)}><Trash2 size={14} /></Button>}</div>)}{scheduleId && !proctorsQuery.isLoading && !proctorsQuery.data?.data.length && <EmptyState title="Belum ada pengawas" />}</div>}</Card>
        </div>
      )}

      {mutationError(masterSave.error, masterDelete.error, numberSave.error, generateNumbers.error, placementSave.error, bulkPlacementSave.error, proctorSave.error, proctorDelete.error) && <div className="rounded-xl border border-red-500/40 bg-red-500/10 p-3 text-sm font-semibold text-red-600">{mutationError(masterSave.error, masterDelete.error, numberSave.error, generateNumbers.error, placementSave.error, bulkPlacementSave.error, proctorSave.error, proctorDelete.error)?.message}</div>}

      <Dialog open={Boolean(masterDialog)} onClose={() => setMasterDialog(null)} title={`${masterDialog?.item.id ? 'Edit' : 'Tambah'} ${masterDialog?.type ?? 'Master'}`}>
        <div className="space-y-3"><Input placeholder="Nama" value={masterForm.nama ?? ''} onChange={(event) => setMasterForm({ ...masterForm, nama: event.target.value })} /><Input placeholder="Kode" maxLength={10} value={masterForm.kode ?? ''} onChange={(event) => setMasterForm({ ...masterForm, kode: event.target.value })} />{masterDialog?.type === 'sesi' && <><Input type="time" value={masterForm.waktu_mulai ?? ''} onChange={(event) => setMasterForm({ ...masterForm, waktu_mulai: event.target.value })} /><Input type="time" value={masterForm.waktu_akhir ?? ''} onChange={(event) => setMasterForm({ ...masterForm, waktu_akhir: event.target.value })} /><label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={Boolean(masterForm.aktif)} onChange={(event) => setMasterForm({ ...masterForm, aktif: event.target.checked ? 1 : 0 })} /> Aktif</label></>}<Button onClick={() => masterSave.mutate()} disabled={masterSave.isPending}><Save size={14} /> Simpan</Button></div>
      </Dialog>
      <Dialog open={Boolean(numberTarget)} onClose={() => setNumberTarget(null)} title={`Nomor Peserta — ${numberTarget?.nama ?? ''}`}><div className="space-y-3"><Input maxLength={20} value={number} onChange={(event) => setNumber(event.target.value)} /><Button onClick={() => numberSave.mutate()} disabled={numberSave.isPending || !number}>Simpan Nomor</Button></div></Dialog>
      <Dialog open={Boolean(placementTarget)} onClose={() => setPlacementTarget(null)} title={`Penempatan — ${placementTarget?.nama ?? ''}`}><div className="space-y-3"><select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={placement.ruang_id} onChange={(event) => setPlacement({ ...placement, ruang_id: event.target.value })}><option value="">Pilih ruang</option>{options.ruang.map((room) => <option key={room.id_ruang} value={room.id_ruang}>{room.nama_ruang}</option>)}</select><select className="w-full rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={placement.sesi_id} onChange={(event) => setPlacement({ ...placement, sesi_id: event.target.value })}><option value="">Pilih sesi</option>{options.sesi.map((session) => <option key={session.id_sesi} value={session.id_sesi}>{session.nama_sesi}</option>)}</select><Button onClick={() => placementSave.mutate()} disabled={placementSave.isPending || !placement.ruang_id || !placement.sesi_id}>Simpan Penempatan</Button></div></Dialog>
      <ConfirmDialog open={Boolean(deleteTarget)} onClose={() => setDeleteTarget(null)} onConfirm={() => masterDelete.mutate()} title="Hapus master CBT?" description="Data yang masih digunakan akan ditolak oleh server." loading={masterDelete.isPending} confirmLabel="Hapus" />
      <ConfirmDialog open={Boolean(deleteProctor)} onClose={() => setDeleteProctor(null)} onConfirm={() => proctorDelete.mutate()} title="Hapus penugasan pengawas?" description={`${deleteProctor?.nama_guru ?? ''} akan kehilangan akses proktor untuk ruang/sesi ini.`} loading={proctorDelete.isPending} confirmLabel="Hapus" />
    </div>
  )
}
