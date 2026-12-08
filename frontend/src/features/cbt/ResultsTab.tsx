import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowRight, Award, BarChart3, CheckSquare, Download, FileChartColumn, RotateCcw, Save, Search, WandSparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Input, Skeleton } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import type { CbtAnalysisItem, CbtOptions, CbtParticipantItem, CbtResultRow, CbtSchedule } from './types'
import { SafeHtmlMath } from './SafeHtmlMath'

export function ResultsTab({ boot, options, schedules, onNotice }: { boot: BootstrapData; options: CbtOptions; schedules: CbtSchedule[]; onNotice: (message: string) => void }) {
  const qc = useQueryClient()
  const [scheduleId, setScheduleId] = useState('')
  const [section, setSection] = useState<'hasil' | 'koreksi' | 'analisis' | 'rekap'>('hasil')
  const [filters, setFilters] = useState({ id_kelas: '', q: '' })
  const [studentId, setStudentId] = useState<number | null>(null)
  const [scores, setScores] = useState<Record<string, string>>({})
  const [aiDraftNotes, setAiDraftNotes] = useState<Record<string, string>>({})
  const [confirmRekap, setConfirmRekap] = useState(false)
  const [rekapSyncedCount, setRekapSyncedCount] = useState<number | null>(null)
  const resultQuery = useQuery({
    queryKey: ['cbt-results', scheduleId, filters],
    queryFn: async () => apiFetch<{ items: CbtResultRow[]; total: number }>(`/cbt/results?${new URLSearchParams({ id_jadwal: scheduleId, ...filters })}`),
    enabled: Boolean(scheduleId),
  })
  const detailQuery = useQuery({
    queryKey: ['cbt-correction', scheduleId, studentId],
    queryFn: async () => apiFetch<{ items: CbtParticipantItem[] }>(`/cbt/execution/participant?id_jadwal=${scheduleId}&id_siswa=${studentId}&include_key=1`),
    enabled: Boolean(scheduleId && studentId),
  })
  const analysisQuery = useQuery({
    queryKey: ['cbt-analysis', scheduleId],
    queryFn: async () => apiFetch<{ items: CbtAnalysisItem[] }>(`/cbt/analysis?id_jadwal=${scheduleId}`),
    enabled: Boolean(scheduleId) && section === 'analisis',
  })
  const rekapQuery = useQuery({
    queryKey: ['cbt-rekap', scheduleId],
    queryFn: async () => apiFetch<Array<Record<string, unknown> & { id_rekap: number; id_jadwal: string; bank_kode: string; nama_mapel: string; tgl_mulai: string }>>(`/cbt/rekap${scheduleId ? `?id_jadwal=${scheduleId}` : ''}`),
    enabled: section === 'rekap',
  })
  const correction = useMutation({
    mutationFn: () => apiFetch<{ total: number }>('/cbt/correction/save', { method: 'POST', body: { id_jadwal: Number(scheduleId), id_siswa: studentId, items: Object.entries(scores).map(([id, value]) => ({ id_soal_siswa: id, nilai: Number(value) })) } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['cbt-results'] }); qc.invalidateQueries({ queryKey: ['cbt-analysis'] }); qc.invalidateQueries({ queryKey: ['cbt-correction'] }); onNotice(`Koreksi disimpan. Total nilai: ${Number(response.data.total).toFixed(2)}`) },
  })
  const aiDraft = useMutation({
    mutationFn: () => apiFetch<{ status: string; drafts: Record<string, { recommended_score: number; justification: string }> }>('/cbt/correction/ai-draft', { method: 'POST', body: { id_jadwal: Number(scheduleId), id_siswa: studentId } }),
    onSuccess: (response) => {
      const nextScores: Record<string, string> = { ...scores }
      const nextNotes: Record<string, string> = {}
      for (const [id, info] of Object.entries(response.data.drafts ?? {})) {
        nextScores[id] = String(info.recommended_score)
        nextNotes[id] = info.justification
      }
      setScores(nextScores)
      setAiDraftNotes(nextNotes)
      onNotice('Draf pra-skoring AI dimuat. Tinjau setiap skor lalu klik Simpan Koreksi untuk mengesahkan.')
    },
  })
  const generateRekap = useMutation({
    mutationFn: () => apiFetch<{ jumlah_siswa: number }>('/cbt/rekap/generate', { method: 'POST', body: { id_jadwal: Number(scheduleId) } }),
    onSuccess: (response) => {
      qc.invalidateQueries({ queryKey: ['cbt-rekap'] })
      setConfirmRekap(false)
      setRekapSyncedCount(response.data.jumlah_siswa)
      onNotice(`Rekap ${response.data.jumlah_siswa} siswa berhasil dibuat & disinkronkan ke Rapor Merdeka.`)
    },
  })
  useEffect(() => {
    const next: Record<string, string> = {}
    for (const item of detailQuery.data?.data.items ?? []) if ([4, 5].includes(item.jenis_soal)) next[item.id_soal_siswa] = item.nilai_koreksi || '0'
    setScores(next)
    setAiDraftNotes({})
  }, [detailQuery.data])
  const results = resultQuery.data?.data.items ?? []
  const manualItems = (detailQuery.data?.data.items ?? []).filter((item) => [4, 5].includes(item.jenis_soal))
  const error = resultQuery.error || detailQuery.error || analysisQuery.error || rekapQuery.error || correction.error || aiDraft.error || generateRekap.error

  return (
    <div className="space-y-4">
      <Card><CardHeader>Hasil, Koreksi, Analisis & Rekap CBT</CardHeader><div className="flex flex-wrap gap-2 p-3"><select className="min-w-64 rounded-lg border border-[var(--border)] bg-transparent p-2 text-sm" value={scheduleId} onChange={(event) => { setScheduleId(event.target.value); setStudentId(null); setRekapSyncedCount(null) }}><option value="">Pilih jadwal ujian</option>{schedules.map((schedule) => <option key={schedule.id_jadwal} value={schedule.id_jadwal}>#{schedule.id_jadwal} — {schedule.bank_kode} / {schedule.nama_mapel}</option>)}</select>{scheduleId && <><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold" href={`/api/v1/cbt/results/export?id_jadwal=${scheduleId}&format=csv`}><Download size={13} /> Export CSV</a><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold" href={`/api/v1/cbt/results/export?id_jadwal=${scheduleId}&format=xlsx`}><FileChartColumn size={13} /> Export XLSX</a></>}</div></Card>
      <div className="flex flex-wrap gap-2">{([['hasil', 'Daftar Hasil'], ['koreksi', 'Koreksi Esai/Isian'], ['analisis', 'Analisis Butir'], ['rekap', 'Rekap Nilai']] as const).map(([key, label]) => <Button key={key} size="sm" variant={section === key ? 'primary' : 'outline'} onClick={() => setSection(key)}>{label}</Button>)}</div>
      {error && <div className="rounded-xl border border-red-500/40 bg-red-500/10 p-3 text-sm font-semibold text-red-600">{(error as Error).message}</div>}

      {section === 'hasil' && <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span>Hasil Ujian ({results.length})</span><div className="flex gap-2"><select className="rounded-lg border border-[var(--border)] bg-transparent p-2 text-xs" value={filters.id_kelas} onChange={(event) => setFilters({ ...filters, id_kelas: event.target.value })}><option value="">Semua kelas</option>{options.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select><div className="relative"><Search size={13} className="absolute left-2.5 top-2.5 text-[var(--muted)]" /><Input className="w-48 pl-8" placeholder="Cari siswa" value={filters.q} onChange={(event) => setFilters({ ...filters, q: event.target.value })} /></div></div></CardHeader>{resultQuery.isLoading ? <Skeleton className="m-4 h-64" /> : <div className="overflow-x-auto"><table className="w-full text-sm"><thead><tr><th className="p-3">Siswa</th><th className="p-3">Kelas</th><th className="p-3">PG</th><th className="p-3">Kompleks</th><th className="p-3">Jodoh</th><th className="p-3">Isian</th><th className="p-3">Esai</th><th className="p-3">Total</th><th className="p-3">Koreksi</th></tr></thead><tbody>{results.map((row) => <tr key={row.id_nilai} className="border-t border-[var(--border)]"><td className="p-3"><div className="font-bold">{row.nama_siswa}</div><div className="text-xs text-[var(--muted)]">{row.nis} • {row.nomor_peserta}</div></td><td className="p-3">{row.nama_kelas}</td><td className="p-3">{row.pg_nilai}</td><td className="p-3">{row.kompleks_nilai}</td><td className="p-3">{row.jodohkan_nilai}</td><td className="p-3">{row.isian_nilai}</td><td className="p-3">{row.essai_nilai}</td><td className="p-3 font-extrabold text-teal-nos">{row.total_nilai}</td><td className="p-3"><Button size="sm" variant="outline" disabled={!scheduleId} onClick={() => { setStudentId(row.id_siswa); setSection('koreksi') }}><CheckSquare size={13} /> Koreksi</Button></td></tr>)}{results.length === 0 && scheduleId && <tr><td colSpan={9} className="p-8 text-center text-[var(--muted)]">Belum ada nilai pada jadwal/filter ini.</td></tr>}</tbody></table></div>}</Card>}

      {section === 'koreksi' && <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span>Koreksi Jawaban Esai / Isian</span>{Boolean(studentId && manualItems.length > 0) && <Button size="sm" variant="outline" onClick={() => aiDraft.mutate()} disabled={aiDraft.isPending}><WandSparkles size={13} /> {aiDraft.isPending ? 'Menganalisis...' : 'Bantu Pra-Skoring (Draf AI)'}</Button>}</CardHeader>{!studentId ? <div className="p-8 text-center text-sm text-[var(--muted)]">Pilih siswa dari daftar hasil untuk mengoreksi jawaban.</div> : detailQuery.isLoading ? <Skeleton className="m-4 h-64" /> : <div className="space-y-3 p-4">{manualItems.length === 0 && <div className="text-sm text-[var(--muted)]">Siswa ini tidak memiliki butir esai/isian.</div>}{manualItems.map((item) => <div key={item.id_soal_siswa} className="rounded-xl border border-[var(--border)] p-3"><SafeHtmlMath html={item.soal} className="text-sm" /><div className="mt-2 rounded-lg bg-black/[0.03] p-2 text-xs dark:bg-white/[0.03]"><b>Jawaban siswa:</b><div className="mt-1 whitespace-pre-wrap">{item.jawaban_siswa || '(belum menjawab)'}</div></div>{item.jawaban_benar && <div className="mt-2 text-xs"><b>Referensi:</b> {item.jawaban_benar}</div>}{aiDraftNotes[item.id_soal_siswa] && <div className="mt-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-2.5 py-1.5 text-xs text-amber-800 dark:text-amber-200"><Badge tone="warning">Draf Rekomendasi AI</Badge> <span className="ml-1">{aiDraftNotes[item.id_soal_siswa]}</span></div>}<label className="mt-3 block w-40 text-xs font-semibold">Nilai (0–{item.point_soal})<Input className="mt-1" type="number" min={0} max={Number(item.point_soal)} step="0.01" value={scores[item.id_soal_siswa] ?? '0'} onChange={(event) => setScores({ ...scores, [item.id_soal_siswa]: event.target.value })} /></label></div>)}<div className="flex justify-end"><Button onClick={() => correction.mutate()} disabled={correction.isPending || manualItems.length === 0 || !scheduleId}><Save size={14} /> Simpan Koreksi &amp; Hitung Ulang</Button></div></div>}</Card>}

      {section === 'analisis' && <Card><CardHeader>Analisis Butir Soal</CardHeader>{analysisQuery.isLoading ? <Skeleton className="m-4 h-64" /> : <div className="overflow-x-auto"><table className="w-full text-sm"><thead><tr><th className="p-3">Butir</th><th className="p-3">Soal</th><th className="p-3">Responden</th><th className="p-3">Kesukaran</th><th className="p-3">Daya Pembeda</th><th className="p-3">Distribusi Jawaban</th></tr></thead><tbody>{(analysisQuery.data?.data.items ?? []).map((item) => <tr key={item.id_soal} className="border-t border-[var(--border)] align-top"><td className="p-3 font-bold">{item.jenis}.{item.nomor_soal}</td><td className="max-w-md p-3"><SafeHtmlMath html={item.soal} className="line-clamp-3 text-xs" /></td><td className="p-3">{item.count}</td><td className="p-3"><Badge tone={item.tingkat_kesukaran >= 0.6 ? 'success' : item.tingkat_kesukaran >= 0.3 ? 'warning' : 'danger'}>{item.tingkat_kesukaran.toFixed(3)}</Badge></td><td className="p-3">{item.daya_pembeda.toFixed(3)}</td><td className="max-w-xs p-3 text-xs">{item.distribusi.map((entry) => <div key={entry.jawaban} className="truncate">{entry.jawaban}: <b>{entry.jumlah}</b></div>)}</td></tr>)}</tbody></table></div>}</Card>}

      {section === 'rekap' && <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span>Rekap Nilai CBT</span>{scheduleId && <Button size="sm" onClick={() => setConfirmRekap(true)}><BarChart3 size={14} /> Generate / Perbarui Rekap</Button>}</CardHeader>{rekapSyncedCount !== null && (
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--border)] bg-emerald-500/10 px-4 py-3 text-xs">
          <div className="font-semibold text-emerald-800 dark:text-emerald-200">
            Rekap {rekapSyncedCount} siswa selesai diproses. Jika bank soal terhubung ke TP Rapor, nilai &amp; daftar remedial otomatis diperbarui.
          </div>
          <div className="flex flex-wrap gap-2">
            <Link to="/rapor?tab=nilai" className="inline-flex items-center gap-1 rounded-lg border border-emerald-600/40 bg-[var(--surface)] px-2.5 py-1.5 font-semibold text-emerald-700 transition hover:bg-emerald-500/10 dark:text-emerald-300">
              <Award size={13} /> Lihat Nilai Rapor <ArrowRight size={12} />
            </Link>
            <Link to="/rapor?tab=remedial" className="inline-flex items-center gap-1 rounded-lg bg-teal-nos px-2.5 py-1.5 font-semibold text-white transition hover:bg-emerald-nos">
              <RotateCcw size={13} /> Kelola Remedial <ArrowRight size={12} />
            </Link>
          </div>
        </div>
      )}{rekapQuery.isLoading ? <Skeleton className="m-4 h-48" /> : <div className="divide-y divide-[var(--border)]">{(rekapQuery.data?.data ?? []).map((row) => <div key={row.id_rekap} className="flex flex-wrap items-center justify-between gap-2 p-4 text-sm"><div><div className="font-bold">{row.bank_kode} — {row.nama_mapel}</div><div className="text-xs text-[var(--muted)]">Jadwal #{row.id_jadwal} • {row.tgl_mulai}</div></div><Badge tone="success">Tersimpan</Badge></div>)}{!rekapQuery.isLoading && !rekapQuery.data?.data.length && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada rekap nilai.</div>}</div>}</Card>}
      <ConfirmDialog open={confirmRekap} onClose={() => setConfirmRekap(false)} onConfirm={() => generateRekap.mutate()} title="Perbarui rekap nilai?" description="Snapshot rekap jadwal ini akan dibangun ulang secara transaksional dari nilai terbaru." loading={generateRekap.isPending} confirmLabel="Perbarui Rekap" variant="primary" />
    </div>
  )
}
