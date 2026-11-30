import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookOpen, CalendarDays, CheckCircle2, ClipboardList, FileUp, Paperclip, Upload } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { SafeHtmlMath } from '../cbt/SafeHtmlMath'
import { formatDateTime, PortalError, PortalLoading, SectionTitle } from '../portal/PortalUi'
import type { MaterialDetail, MaterialItem, ScheduleItem } from './types'

const dayNames = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']

export function SiswaLearning({ initialTab = 'materi' }: { initialTab?: 'materi' | 'tugas' | 'jadwal' }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [tab, setTab] = useState<'materi' | 'tugas' | 'jadwal'>(initialTab)
  const [detail, setDetail] = useState<MaterialDetail | null>(null)
  const [task, setTask] = useState<MaterialItem | null>(null)
  const [answer, setAnswer] = useState('')
  const [file, setFile] = useState<File | null>(null)
  const materials = useQuery({ queryKey: ['siswa-materials'], queryFn: async () => (await apiFetch<{ items: MaterialItem[] }>('/siswa/materials')).data.items })
  const schedule = useQuery({ queryKey: ['siswa-schedule'], queryFn: async () => (await apiFetch<{ items: ScheduleItem[] }>('/siswa/schedule')).data.items })
  const detailQuery = useQuery({ queryKey: ['siswa-material-detail', detail?.assignment.id_kjm], queryFn: async () => (await apiFetch<MaterialDetail>(`/siswa/materials/detail?id_kjm=${encodeURIComponent(detail?.assignment.id_kjm ?? '')}`)).data, enabled: Boolean(detail) })
  const read = useMutation({ mutationFn: () => apiFetch('/siswa/materials/read', { method: 'POST', body: { id_kjm: detail?.assignment.id_kjm } }), onSuccess: () => { toast('Materi tercatat dibaca.', 'success'); void qc.invalidateQueries({ queryKey: ['siswa-materials'] }); void qc.invalidateQueries({ queryKey: ['siswa-dashboard'] }) } })
  const submit = useMutation({
    mutationFn: () => { const form = new FormData(); form.append('id_kjm', task?.id_kjm ?? ''); form.append('text', answer); if (file) form.append('file', file); return apiUpload('/siswa/tasks/submit', form) },
    onSuccess: () => { toast('Tugas berhasil dikumpulkan.', 'success'); setTask(null); setAnswer(''); setFile(null); void qc.invalidateQueries({ queryKey: ['siswa-materials'] }); void qc.invalidateQueries({ queryKey: ['siswa-dashboard'] }) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const openDetail = async (item: MaterialItem) => {
    if (Number(item.jenis) === 2) { setTask(item); return }
    setDetail(null)
    try { const result = await apiFetch<MaterialDetail>(`/siswa/materials/detail?id_kjm=${encodeURIComponent(item.id_kjm)}`); setDetail(result.data) } catch (error) { toast((error as Error).message, 'error') }
  }
  const items = (materials.data ?? []).filter((item) => Number(item.jenis) === (tab === 'tugas' ? 2 : 1))
  if (materials.isLoading || schedule.isLoading) return <PortalLoading />
  if (materials.error || schedule.error) return <PortalError message={((materials.error || schedule.error) as Error).message} onRetry={() => { void materials.refetch(); void schedule.refetch() }} />

  return (
    <div className="space-y-4">
      <SectionTitle title="Jadwal, Materi & Tugas" description="Materi kelas, penugasan guru, dan aktivitas belajar Anda." />
      <div className="flex flex-wrap gap-2"><Button size="sm" variant={tab === 'materi' ? 'primary' : 'outline'} onClick={() => setTab('materi')}><BookOpen size={14} /> Materi</Button><Button size="sm" variant={tab === 'tugas' ? 'primary' : 'outline'} onClick={() => setTab('tugas')}><ClipboardList size={14} /> Tugas</Button><Button size="sm" variant={tab === 'jadwal' ? 'primary' : 'outline'} onClick={() => setTab('jadwal')}><CalendarDays size={14} /> Jadwal</Button></div>
      {tab === 'jadwal' ? <Card><CardHeader>Jadwal Pelajaran Mingguan</CardHeader><div className="grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-3">{dayNames.slice(1, 7).map((day, index) => { const rows = (schedule.data ?? []).filter((item) => Number(item.id_hari) === index + 1); return <div key={day} className="rounded-xl border border-[var(--border)] p-3"><div className="mb-2 text-sm font-extrabold">{day}</div>{rows.map((row) => <div key={row.id_jadwal} className="flex items-center gap-2 border-t border-[var(--border)] py-2 text-xs first:border-0"><span className="w-10 font-bold text-teal-nos">Jam {row.jam_ke}</span><span>{row.nama_mapel}</span></div>)}{rows.length === 0 && <div className="text-xs text-[var(--muted)]">Tidak ada jadwal</div>}</div> })}</div></Card> : <Card><CardHeader>{tab === 'materi' ? 'Materi Pembelajaran' : 'Tugas & Pengumpulan'}</CardHeader><div className="divide-y divide-[var(--border)]">{items.map((item) => <button key={item.id_kjm} onClick={() => void openDetail(item)} className="flex w-full items-center gap-3 p-4 text-left hover:bg-black/[.02] dark:hover:bg-white/[.03]"><div className="rounded-xl bg-teal-nos/10 p-2 text-teal-nos">{tab === 'materi' ? <BookOpen size={18} /> : <ClipboardList size={18} />}</div><div className="min-w-0 flex-1"><div className="truncate text-sm font-bold">{item.judul_materi}</div><div className="text-xs text-[var(--muted)]">{item.nama_mapel} • {item.nama_guru ?? 'Guru'} • {formatDateTime(item.jadwal_materi)}</div></div>{item.finish_time ? <Badge tone="success">Selesai</Badge> : item.log_time ? <Badge tone="info">Dibaca</Badge> : <Badge tone="warning">Baru</Badge>}</button>)}{items.length === 0 && <EmptyState title={tab === 'materi' ? 'Belum ada materi' : 'Tidak ada tugas'} description="Materi dan tugas dari guru akan muncul di sini." />}</div></Card>}

      <Dialog open={Boolean(detail)} onClose={() => setDetail(null)} wide title={detail?.materi.judul_materi ?? 'Materi'}>
        {detailQuery.isLoading || !detailQuery.data ? <Skeleton className="h-64" /> : <div className="space-y-4"><div className="flex flex-wrap gap-2 text-xs text-[var(--muted)]"><Badge tone="info">{detailQuery.data.assignment.nama_mapel}</Badge><span>{formatDateTime(detailQuery.data.assignment.jadwal_materi)}</span></div><SafeHtmlMath html={detailQuery.data.materi.isi_materi} className="prose-nos max-w-none text-sm leading-relaxed" />{detailQuery.data.materi.file_url && <a href={detailQuery.data.materi.file_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-2 rounded-lg border border-[var(--border)] px-3 py-2 text-sm font-semibold"><Paperclip size={14} /> Unduh Lampiran</a>}{detailQuery.data.materi.link_file && <a href={detailQuery.data.materi.link_file} target="_blank" rel="noreferrer" className="ml-2 inline-flex items-center gap-2 rounded-lg border border-[var(--border)] px-3 py-2 text-sm font-semibold"><FileUp size={14} /> Buka Tautan</a>}<div className="flex justify-end"><Button onClick={() => read.mutate()} disabled={read.isPending}><CheckCircle2 size={14} /> {read.isPending ? 'Menyimpan…' : 'Tandai Sudah Dibaca'}</Button></div></div>}
      </Dialog>

      <Dialog open={Boolean(task)} onClose={() => setTask(null)} title={task?.judul_materi ?? 'Kumpulkan Tugas'}>
        <div className="space-y-3"><div className="text-xs text-[var(--muted)]">{task?.nama_mapel} • Jatuh {formatDateTime(task?.jadwal_materi)}</div><label className="block text-xs font-semibold">Jawaban<Textarea className="mt-1 min-h-32" value={answer} onChange={(event) => setAnswer(event.target.value)} placeholder="Tulis jawaban atau lampirkan berkas tugas." /></label><label className="block text-xs font-semibold">Berkas (opsional, maks. 20 MB)<Input className="mt-1" type="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.jpg,.jpeg,.png,.zip" onChange={(event) => setFile(event.target.files?.[0] ?? null)} /></label>{file && <div className="flex items-center gap-2 text-xs text-[var(--muted)]"><Paperclip size={13} /> {file.name}</div>}{submit.error && <div className="text-xs font-semibold text-red-600">{(submit.error as Error).message}</div>}<div className="flex justify-end gap-2"><Button variant="outline" onClick={() => setTask(null)}>Batal</Button><Button onClick={() => submit.mutate()} disabled={submit.isPending || (!answer.trim() && !file)}><Upload size={14} /> {submit.isPending ? 'Mengunggah…' : 'Kumpulkan Tugas'}</Button></div></div>
      </Dialog>
    </div>
  )
}
