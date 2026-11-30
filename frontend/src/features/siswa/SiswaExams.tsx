import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { Award, CheckCircle2, Clock3, KeyRound, LockKeyhole, MonitorCheck, Play, ShieldCheck } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatDateTime, PortalError, PortalLoading, SectionTitle } from '../portal/PortalUi'
import type { ExamBrowserProof, ExamResult, StudentExamSchedule } from './types'

export function SiswaExams() {
  const qc = useQueryClient()
  const navigate = useNavigate()
  const { toast } = useToast()
  const [selected, setSelected] = useState<StudentExamSchedule | null>(null)
  const [token, setToken] = useState('')
  const [explanation, setExplanation] = useState<Record<number,string>>({})
  const schedules = useQuery({ queryKey: ['siswa-cbt-schedules'], queryFn: async () => (await apiFetch<{ items: StudentExamSchedule[] }>('/siswa/cbt/schedules')).data.items })
  const results = useQuery({ queryKey: ['siswa-cbt-results'], queryFn: async () => (await apiFetch<{ items: ExamResult[] }>('/siswa/cbt/results')).data.items })
  const start = useMutation({
    mutationFn: (proof: Partial<ExamBrowserProof>) => apiFetch('/siswa/cbt/start', { method: 'POST', body: { id_jadwal: selected?.id_jadwal, token, ...proof } }),
    onSuccess: () => { toast('Ujian dimulai. Fokus dan kerjakan dengan jujur.', 'success'); setSelected(null); setToken(''); void qc.invalidateQueries({ queryKey: ['siswa-cbt-schedules'] }); navigate(`/siswa/ujian/${selected?.id_jadwal}`) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const explain = useMutation({
    mutationFn:(idJadwal:number)=>apiFetch<{explanation:string}>('/siswa/cbt/explain',{method:'POST',body:{id_jadwal:idJadwal}}),
    onSuccess:(response, idJadwal)=>{setExplanation((current)=>({...current,[idJadwal]:response.data.explanation}))},
    onError:(error:Error)=>toast(error.message,'error'),
  })
  const begin = async () => {
    if (!selected) return
    let proof: Partial<ExamBrowserProof> = {}
    if (selected.exam_browser_required) {
      if (!window.NOSExamBrowser) { toast('Buka ujian ini menggunakan ExamBrowser resmi sekolah.', 'error'); return }
      try { proof = await window.NOSExamBrowser.getLaunchProof(selected.id_jadwal) } catch (error) { toast((error as Error).message || 'Bukti ExamBrowser gagal dibuat.', 'error'); return }
    }
    start.mutate(proof)
  }
  if (schedules.isLoading || results.isLoading) return <PortalLoading />
  if (schedules.error || results.error) return <PortalError message={((schedules.error || results.error) as Error).message} onRetry={() => { void schedules.refetch(); void results.refetch() }} />
  return (
    <div className="space-y-4">
      <SectionTitle title="Ruang Ujian CBT" description="Konfirmasi token, kerjakan soal secara lokal, dan pantau hasil ujian." />
      <Card><CardHeader className="flex items-center gap-2"><MonitorCheck size={16} /> Jadwal Ujian</CardHeader><div className="divide-y divide-[var(--border)]">{(schedules.data ?? []).map((exam) => <div key={exam.id_jadwal} className="flex flex-wrap items-center gap-3 p-4"><div className="min-w-0 flex-1"><div className="font-bold">{exam.nama_mapel}</div><div className="text-xs text-[var(--muted)]">{exam.bank_kode} • {exam.nama_jenis} • {formatDateTime(exam.tgl_mulai)}</div><div className="mt-1 flex flex-wrap gap-1.5"><Badge tone="neutral"><Clock3 size={11} /> {exam.durasi_menit} menit</Badge>{exam.token_wajib && <Badge tone="warning">Wajib token</Badge>}{exam.exam_browser_required && <Badge tone="danger">ExamBrowser</Badge>}{exam.proktor_locked && <Badge tone="danger">Dikunci proktor</Badge>}</div></div>{exam.status === 'selesai' ? <Badge tone="success"><CheckCircle2 size={12} /> Selesai{exam.total_nilai !== null ? ` • ${exam.total_nilai}` : ''}</Badge> : <Button size="sm" disabled={exam.proktor_locked} onClick={() => { setSelected(exam); setToken('') }}>{exam.status === 'mengerjakan' ? <Play size={13} /> : <KeyRound size={13} />}{exam.status === 'mengerjakan' ? 'Lanjutkan' : 'Mulai Ujian'}</Button>}</div>)}{(schedules.data ?? []).length === 0 && <EmptyState title="Belum ada jadwal ujian" description="Jadwal ujian aktif untuk kelas Anda akan tampil di sini." />}</div></Card>
      <Card><CardHeader className="flex items-center gap-2"><Award size={16} /> Hasil Ujian</CardHeader><div className="divide-y divide-[var(--border)]">{(results.data ?? []).map((result) => <div key={result.id_jadwal} className="p-4"><div className="flex items-center gap-3"><div className="min-w-0 flex-1"><div className="font-bold">{result.nama_mapel}</div><div className="text-xs text-[var(--muted)]">{result.bank_kode} • {formatDateTime(result.tgl_mulai)}</div></div>{result.hasil_tampil ? <div className="text-right"><div className="text-xl font-extrabold text-teal-nos">{result.total_nilai ?? '-'}</div><div className="text-[11px] text-[var(--muted)]">Nilai total{result.dikoreksi ? ' • telah dikoreksi' : ''}</div></div> : <Badge tone="neutral">Hasil belum ditampilkan</Badge>}</div>{result.hasil_tampil && <div className="mt-3"><Button size="sm" variant="outline" disabled={explain.isPending} onClick={()=>explain.mutate(result.id_jadwal)}>AI Pembahasan Soal</Button>{explanation[result.id_jadwal]&&<div className="mt-2 whitespace-pre-wrap rounded-xl border border-[var(--border)] p-3 text-xs">{explanation[result.id_jadwal]}</div>}</div>}</div>)}{(results.data ?? []).length === 0 && <EmptyState title="Belum ada hasil ujian" />}</div></Card>

      <Dialog open={Boolean(selected)} onClose={() => setSelected(null)} title="Konfirmasi Ujian">
        {selected && <div className="space-y-4"><div className="rounded-xl bg-teal-nos/10 p-3 text-sm"><div className="font-bold text-teal-nos">{selected.nama_mapel}</div><div className="text-xs text-[var(--muted)]">{selected.nama_jenis} • {selected.durasi_menit} menit • {selected.bank_kode}</div></div><div className="space-y-2 text-xs text-[var(--muted)]"><p className="flex gap-2"><ShieldCheck size={15} className="shrink-0 text-teal-nos" /> Pastikan koneksi stabil dan perangkat cukup daya.</p><p className="flex gap-2"><LockKeyhole size={15} className="shrink-0 text-teal-nos" /> Jangan berpindah tab/aplikasi. Pelanggaran dicatat pengawas.</p></div>{selected.token_wajib && <label className="block text-xs font-semibold">Token Ujian<Input className="mt-1 uppercase tracking-[.3em]" value={token} maxLength={6} onChange={(event) => setToken(event.target.value.toUpperCase())} placeholder="------" /></label>}{selected.exam_browser_required && <div className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs font-semibold text-amber-900 dark:bg-amber-950/30 dark:text-amber-100">Jadwal ini wajib dibuka melalui ExamBrowser sekolah. Aplikasi akan meminta bukti peluncuran bertanda tangan; browser biasa tidak dapat memulai ujian.</div>}{start.error && <div className="text-xs font-semibold text-red-600">{(start.error as Error).message}</div>}<div className="flex justify-end gap-2"><Button variant="outline" onClick={() => setSelected(null)}>Batal</Button><Button onClick={() => void begin()} disabled={start.isPending || (selected.token_wajib && token.length < 4)}><Play size={14} /> {start.isPending ? 'Menyiapkan paket…' : 'Mulai & Muat Soal'}</Button></div></div>}
      </Dialog>
    </div>
  )
}
