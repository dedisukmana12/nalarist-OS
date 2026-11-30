import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Eye, KeyRound, LockKeyhole, Plus, Printer, RotateCcw, Timer, UnlockKeyhole } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import type { CbtLiveRow, CbtOptions, CbtParticipantItem, CbtPrintData, CbtSchedule } from './types'
import { SafeHtmlMath } from './SafeHtmlMath'
import { PrintView } from './PrintView'

const stateLabels: Record<CbtLiveRow['status'], string> = { belum_mulai: 'Belum Mulai', mengerjakan: 'Mengerjakan', selesai: 'Selesai', pelanggaran: 'Pelanggaran' }
const stateTones: Record<CbtLiveRow['status'], 'neutral' | 'info' | 'success' | 'danger'> = { belum_mulai: 'neutral', mengerjakan: 'info', selesai: 'success', pelanggaran: 'danger' }
type ProctorAction = 'reset_login' | 'tambah_waktu' | 'force_selesai' | 'ulang_ujian' | 'lock' | 'unlock'

export function ExecutionTab({ boot, options, schedules, onNotice }: { boot: BootstrapData; options: CbtOptions; schedules: CbtSchedule[]; onNotice: (message: string) => void }) {
  const qc = useQueryClient()
  const canProktor = boot.user.permissions.cbt.proktor
  const [scheduleId, setScheduleId] = useState('')
  const [filters, setFilters] = useState({ ruang_id: '', sesi_id: '', q: '' })
  const [participant, setParticipant] = useState<CbtLiveRow | null>(null)
  const [action, setAction] = useState<{ row: CbtLiveRow; type: ProctorAction } | null>(null)
  const [reason, setReason] = useState('')
  const [minutes, setMinutes] = useState(15)
  const [printType, setPrintType] = useState<CbtPrintData['type'] | null>(null)
  const statusQuery = useQuery({
    queryKey: ['cbt-live', scheduleId, filters],
    queryFn: async () => apiFetch<{ jadwal: CbtSchedule; items: CbtLiveRow[]; total: number }>(`/cbt/execution/status?${new URLSearchParams({ id_jadwal: scheduleId, ...filters })}`),
    enabled: Boolean(scheduleId), refetchInterval: scheduleId ? 5000 : false,
  })
  const participantQuery = useQuery({
    queryKey: ['cbt-participant-detail', scheduleId, participant?.id_siswa],
    queryFn: async () => apiFetch<{ items: CbtParticipantItem[] }>(`/cbt/execution/participant?id_jadwal=${scheduleId}&id_siswa=${participant?.id_siswa}`),
    enabled: Boolean(participant),
  })
  const printQuery = useQuery({
    queryKey: ['cbt-print', scheduleId, printType],
    queryFn: async () => apiFetch<CbtPrintData>(`/cbt/print?id_jadwal=${scheduleId}&type=${printType}`),
    enabled: Boolean(scheduleId && printType),
  })
  const proctorAction = useMutation({
    mutationFn: () => apiFetch('/cbt/proktor/action', { method: 'POST', body: { id_jadwal: Number(scheduleId), id_siswa: action?.row.id_siswa, aksi: action?.type, alasan: reason, menit: minutes } }),
    onSuccess: () => { qc.invalidateQueries({ queryKey: ['cbt-live'] }); setAction(null); setReason(''); onNotice('Aksi proktor berhasil disimpan.') },
  })
  const rows = statusQuery.data?.data.items ?? []
  const openAction = (row: CbtLiveRow, type: ProctorAction) => { setAction({ row, type }); setReason(''); setMinutes(15) }
  const actionTitle = action?.type === 'reset_login' ? 'Reset login / buka kunci siswa?' : action?.type === 'lock' ? 'Kunci ujian siswa?' : action?.type === 'unlock' ? 'Buka kunci ujian siswa?' : action?.type === 'tambah_waktu' ? 'Tambah waktu ujian?' : action?.type === 'force_selesai' ? 'Paksa selesai ujian?' : 'Ulang ujian siswa?'

  return (
    <div className="space-y-4">
      <Card><CardHeader>Monitoring Pelaksanaan Live</CardHeader><div className="grid gap-2 p-3 lg:grid-cols-4"><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={scheduleId} onChange={(event) => { setScheduleId(event.target.value); setParticipant(null); setPrintType(null) }}><option value="">Pilih jadwal ujian</option>{schedules.map((schedule) => <option key={schedule.id_jadwal} value={schedule.id_jadwal}>#{schedule.id_jadwal} — {schedule.bank_kode} / {schedule.nama_mapel}</option>)}</select><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={filters.ruang_id} onChange={(event) => setFilters({ ...filters, ruang_id: event.target.value })}><option value="">Semua ruang</option>{options.ruang.map((room) => <option key={room.id_ruang} value={room.id_ruang}>{room.nama_ruang}</option>)}</select><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={filters.sesi_id} onChange={(event) => setFilters({ ...filters, sesi_id: event.target.value })}><option value="">Semua sesi</option>{options.sesi.map((session) => <option key={session.id_sesi} value={session.id_sesi}>{session.nama_sesi}</option>)}</select><Input placeholder="Cari nama / NIS / nomor" value={filters.q} onChange={(event) => setFilters({ ...filters, q: event.target.value })} /></div><div className="flex flex-wrap gap-2 border-t border-[var(--border)] p-3">{([['kartu', 'Kartu Peserta'], ['absen', 'Daftar Hadir'], ['berita', 'Berita Acara'], ['pengawas', 'Daftar Pengawas']] as const).map(([type, label]) => <Button key={type} size="sm" variant="outline" disabled={!scheduleId} onClick={() => setPrintType(type)}><Printer size={13} /> {label}</Button>)}<span className="ml-auto self-center text-xs text-[var(--muted)]">Status diperbarui otomatis setiap 5 detik</span></div></Card>
      <Card><CardHeader className="flex items-center justify-between"><span>Status Peserta ({rows.length})</span><Button size="sm" variant="outline" onClick={() => statusQuery.refetch()}><RotateCcw size={13} /> Muat Ulang</Button></CardHeader>{statusQuery.isLoading ? <Skeleton className="m-4 h-64" /> : statusQuery.error ? <div className="p-4 text-sm font-semibold text-red-600">{(statusQuery.error as Error).message}</div> : <div className="overflow-x-auto"><table className="w-full text-sm"><thead><tr><th className="p-3">Peserta</th><th className="p-3">Ruang / Sesi</th><th className="p-3">Status</th><th className="p-3">Progres</th><th className="p-3">Waktu</th><th className="p-3">Aksi</th></tr></thead><tbody>{rows.map((row) => <tr key={row.id_siswa} className="border-t border-[var(--border)]"><td className="p-3"><div className="font-bold">{row.nama_siswa}</div><div className="text-xs text-[var(--muted)]">{row.nis} • {row.nomor_peserta || '-'} • {row.nama_kelas}</div></td><td className="p-3 text-xs">{row.nama_ruang || '-'} / {row.nama_sesi || '-'}</td><td className="p-3"><Badge tone={stateTones[row.status]}>{stateLabels[row.status]}</Badge></td><td className="p-3 text-xs">{row.terjawab}/{row.paket_total} terjawab{row.skor !== null ? ` • Skor ${row.skor}` : ''}</td><td className="p-3 text-xs">{row.lama_ujian || '-'}{row.tambahan_waktu_menit ? ` (+${row.tambahan_waktu_menit} m)` : ''}</td><td className="p-3"><div className="flex flex-wrap gap-1"><Button size="sm" variant="ghost" onClick={() => setParticipant(row)}><Eye size={13} /> Detail</Button>{canProktor && <><Button size="sm" variant="outline" onClick={() => openAction(row, 'reset_login')}><UnlockKeyhole size={13} /> Buka Kunci</Button>{row.proktor_locked ? <Button size="sm" variant="success" onClick={() => openAction(row, 'unlock')}><UnlockKeyhole size={13} /> Lepas Lock</Button> : <Button size="sm" variant="danger" onClick={() => openAction(row, 'lock')}><LockKeyhole size={13} /> Lock</Button>}{row.status === 'mengerjakan' && <><Button size="sm" variant="outline" onClick={() => openAction(row, 'tambah_waktu')}><Timer size={13} /> + Waktu</Button><Button size="sm" variant="danger" onClick={() => openAction(row, 'force_selesai')}><LockKeyhole size={13} /> Selesai</Button></>}{row.status === 'selesai' && <Button size="sm" variant="outline" onClick={() => openAction(row, 'ulang_ujian')}><RotateCcw size={13} /> Ulang</Button>}</>}</div></td></tr>)}{rows.length === 0 && scheduleId && <tr><td colSpan={6}><EmptyState title="Tidak ada peserta pada filter ini" /></td></tr>}</tbody></table></div>}</Card>

      <Dialog open={Boolean(participant)} onClose={() => setParticipant(null)} wide title={`Detail Peserta — ${participant?.nama_siswa ?? ''}`}>
        {participantQuery.isLoading ? <Skeleton className="h-64" /> : <div className="space-y-3">{(participantQuery.data?.data.items ?? []).map((item) => <div key={item.id_soal_siswa} className="rounded-xl border border-[var(--border)] p-3"><div className="text-xs font-bold text-teal-nos">Soal {item.no_soal_alias}</div><SafeHtmlMath html={item.soal} className="mt-1 text-sm" />{item.jenis_soal <= 2 && <div className="mt-2 grid gap-1 text-xs">{(['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e'] as const).map((key, index) => item[key] ? <div key={key} className="flex gap-2"><b>{String.fromCharCode(65 + index)}.</b><SafeHtmlMath html={item[key]} /></div> : null)}</div>}<div className="mt-2 text-xs"><span className="font-semibold">Jawaban siswa:</span> {item.jawaban_siswa || <span className="text-[var(--muted)]">Belum menjawab</span>}</div></div>)}</div>}
      </Dialog>
      <ConfirmDialog open={Boolean(action)} onClose={() => setAction(null)} onConfirm={() => proctorAction.mutate()} title={actionTitle} description={`${action?.row.nama_siswa ?? ''} • Tindakan ini dicatat dalam audit proktor.`} loading={proctorAction.isPending} confirmLabel="Jalankan Aksi" variant={action?.type === 'force_selesai' || action?.type === 'ulang_ujian' || action?.type === 'lock' ? 'danger' : 'primary'}>
        <label className="block text-xs font-semibold">Alasan wajib<Textarea className="mt-1" value={reason} onChange={(event) => setReason(event.target.value)} placeholder="Jelaskan alasan aksi proktor" /></label>
        {action?.type === 'tambah_waktu' && <label className="mt-3 block text-xs font-semibold">Tambahan menit<Input className="mt-1" type="number" min={1} max={240} value={minutes} onChange={(event) => setMinutes(Number(event.target.value))} /></label>}
        {proctorAction.error && <div className="mt-2 text-xs font-semibold text-red-600">{(proctorAction.error as Error).message}</div>}
      </ConfirmDialog>
      {printQuery.data && printType && <PrintView data={printQuery.data.data} schoolName={boot.school.nama} onClose={() => setPrintType(null)} />}
    </div>
  )
}
