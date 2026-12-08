import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { AlertTriangle, BookmarkCheck, CheckCircle2, Clock3, Flag, Save, ShieldAlert } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { SafeHtmlMath } from '../cbt/SafeHtmlMath'
import { PortalError, PortalLoading } from '../portal/PortalUi'
import type { ExamAnswer, ExamPackage } from './types'

interface FinishResponse { status: string; hasil_tampil: boolean; nilai?: { total: number; pg_benar: number; pg_nilai: number; kompleks_nilai: number; jodohkan_nilai: number; isian_nilai: number; essai_nilai: number } }
const typeLabels: Record<number, string> = { 1: 'Pilihan Ganda', 2: 'PG Kompleks', 3: 'Menjodohkan', 4: 'Isian Singkat', 5: 'Esai' }

function parseAnswer(value: ExamAnswer | string | null): ExamAnswer {
  if (value === null || value === '') return ''
  if (typeof value !== 'string') return value
  if ((value.startsWith('[') && value.endsWith(']')) || (value.startsWith('{') && value.endsWith('}'))) {
    try { return JSON.parse(value) as ExamAnswer } catch { return value }
  }
  return value
}

export function SiswaExamRoom() {
  const params = useParams()
  const scheduleId = Number(params.idJadwal || 0)
  const query = useMemo(() => ({ queryKey: ['siswa-exam-package', scheduleId] as const, queryFn: async () => (await apiFetch<ExamPackage>(`/siswa/cbt/package?id_jadwal=${scheduleId}`)).data, enabled: scheduleId > 0, retry: false }), [scheduleId])
  const { data: pkg, isLoading, error, refetch } = useQuery(query)
  const [answers, setAnswers] = useState<Record<string, ExamAnswer>>({})
  const [doubt, setDoubt] = useState<Record<string, boolean>>({})
  const [current, setCurrent] = useState(0)
  const [remaining, setRemaining] = useState(0)
  const [saving, setSaving] = useState(false)
  const [saveError, setSaveError] = useState('')
  const [lastSaved, setLastSaved] = useState<string | null>(null)
  const [finishing, setFinishing] = useState(false)
  const [confirmFinishOpen, setConfirmFinishOpen] = useState(false)
  const [result, setResult] = useState<FinishResponse | null>(null)
  const dirty = useRef(new Map<string, number>())
  const versions = useRef<Record<string, number>>({})
  const answersRef = useRef(answers)
  const savingRef = useRef(false)
  const queuedRef = useRef(false)
  const saveAnswersRef = useRef<(force?: boolean) => Promise<void>>(async () => undefined)
  const hydrated = useRef('')
  const endsAt = useRef(0)
  const finishingRef = useRef(false)
  const storageKey = pkg ? `nos:cbt:${pkg.id_jadwal}:${pkg.id_siswa}` : ''
  answersRef.current = answers

  useEffect(() => {
    if (!pkg || !storageKey || hydrated.current === storageKey) return
    const initial: Record<string, ExamAnswer> = {}
    for (const item of pkg.items) initial[item.id_soal_siswa] = parseAnswer(item.jawaban_siswa)
    try {
      const backup = JSON.parse(localStorage.getItem(storageKey) ?? 'null') as { answers?: Record<string, ExamAnswer>; doubt?: Record<string, boolean> } | null
      if (backup?.answers) {
        Object.assign(initial, backup.answers)
        Object.keys(backup.answers).forEach((id) => {
          versions.current[id] = (versions.current[id] ?? 0) + 1
          dirty.current.set(id, versions.current[id])
        })
      }
      if (backup?.doubt) setDoubt(backup.doubt)
    } catch { /* ignore corrupt local backup */ }
    setAnswers(initial)
    setCurrent(0)
    setRemaining(pkg.remaining_seconds)
    endsAt.current = Date.now() + pkg.remaining_seconds * 1000
    hydrated.current = storageKey
  }, [pkg, storageKey])

  useEffect(() => {
    if (!storageKey || !hydrated.current) return
    try { localStorage.setItem(storageKey, JSON.stringify({ answers, doubt, updated_at: new Date().toISOString() })) } catch { /* storage may be full */ }
  }, [answers, doubt, storageKey])

  const saveAnswers = useCallback(async (_force = false) => {
    if (!pkg || finishingRef.current) return
    if (savingRef.current) { queuedRef.current = true; return }
    const entries = Array.from(dirty.current.entries())
    if (!entries.length) return
    const payload: Record<string, ExamAnswer> = {}
    for (const [id] of entries) payload[id] = answersRef.current[id] ?? ''
    savingRef.current = true; setSaving(true); setSaveError('')
    try {
      const response = await apiFetch<{ saved: number; server_time: string; remaining_seconds: number }>('/siswa/cbt/autosave', { method: 'POST', body: { id_jadwal: pkg.id_jadwal, answers: payload } })
      for (const [id, version] of entries) if (versions.current[id] === version) dirty.current.delete(id)
      setRemaining(response.data.remaining_seconds)
      endsAt.current = Date.now() + response.data.remaining_seconds * 1000
      setLastSaved(new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }))
    } catch (saveError) { setSaveError((saveError as Error).message) } finally {
      savingRef.current = false; setSaving(false)
      if (queuedRef.current) { queuedRef.current = false; window.setTimeout(() => void saveAnswersRef.current(), 0) }
    }
  }, [pkg])
  saveAnswersRef.current = saveAnswers

  useEffect(() => {
    if (!hydrated.current || !dirty.current.size) return
    const timer = window.setTimeout(() => { void saveAnswers() }, 1400)
    return () => window.clearTimeout(timer)
  }, [answers, saveAnswers])

  const finishExam = useCallback(async () => {
    if (!pkg || finishingRef.current) return
    finishingRef.current = true; setFinishing(true); setSaveError('')
    try {
      const finalAnswers = Object.fromEntries(pkg.items.map((item) => [item.id_soal_siswa, answersRef.current[item.id_soal_siswa] ?? '']))
      const response = await apiFetch<FinishResponse>('/siswa/cbt/finish', { method: 'POST', body: { id_jadwal: pkg.id_jadwal, answers: finalAnswers } })
      setResult(response.data)
      if (storageKey) localStorage.removeItem(storageKey)
    } catch (finishError) { setSaveError((finishError as Error).message) } finally { finishingRef.current = false; setFinishing(false) }
  }, [pkg, storageKey])

  useEffect(() => {
    if (!pkg || result) return
    const timer = window.setInterval(() => {
      const seconds = Math.max(0, Math.ceil((endsAt.current - Date.now()) / 1000))
      setRemaining(seconds)
      if (seconds <= 0 && !finishingRef.current) void finishExam()
    }, 1000)
    return () => window.clearInterval(timer)
  }, [finishExam, pkg, result])

  useEffect(() => {
    if (!pkg || result) return
    let lastReport = 0
    const report = (event: string) => {
      const now = Date.now()
      if (now - lastReport < 8000) return
      lastReport = now
      void apiFetch('/siswa/cbt/violation', { method: 'POST', body: { id_jadwal: pkg.id_jadwal, event, detail: 'Fokus aplikasi ujian ditinggalkan.' } }).catch(() => undefined)
    }
    const visibility = () => { if (document.hidden) report('visibility_hidden') }
    const blur = () => report('window_blur')
    const beforeUnload = (event: BeforeUnloadEvent) => { event.preventDefault(); event.returnValue = '' }
    document.addEventListener('visibilitychange', visibility)
    window.addEventListener('blur', blur)
    window.addEventListener('beforeunload', beforeUnload)
    return () => { document.removeEventListener('visibilitychange', visibility); window.removeEventListener('blur', blur); window.removeEventListener('beforeunload', beforeUnload) }
  }, [pkg, result])

  const updateAnswer = (id: string, value: ExamAnswer) => {
    versions.current[id] = (versions.current[id] ?? 0) + 1
    dirty.current.set(id, versions.current[id])
    setAnswers((previous) => ({ ...previous, [id]: value }))
  }
  const toggleDoubt = (id: string) => setDoubt((previous) => ({ ...previous, [id]: !previous[id] }))
  const question = pkg?.items[current]

  if (isLoading) return <PortalLoading rows={2} />
  if (error || !pkg) return <PortalError message={(error as Error | null)?.message ?? 'Paket ujian tidak tersedia.'} onRetry={() => void refetch()} />
  if (result) return <div className="fixed inset-0 z-[100] overflow-y-auto bg-[var(--bg)] p-4"><Card className="mx-auto mt-16 max-w-xl p-6 text-center"><CheckCircle2 className="mx-auto mb-3 text-emerald-500" size={46} /><h1 className="text-xl font-extrabold">Ujian Telah Selesai</h1><p className="mt-2 text-sm text-[var(--muted)]">Jawaban dan skor objektif telah diproses secara transaksional di server.</p>{result.hasil_tampil && result.nilai ? <div className="my-6 rounded-2xl bg-teal-nos/10 p-5"><div className="text-xs font-bold text-teal-nos">NILAI TOTAL</div><div className="text-5xl font-extrabold text-teal-nos">{result.nilai.total}</div><div className="mt-3 grid grid-cols-2 gap-2 text-xs text-[var(--muted)] sm:grid-cols-4"><span>PG {result.nilai.pg_nilai}</span><span>Kompleks {result.nilai.kompleks_nilai}</span><span>Jodoh {result.nilai.jodohkan_nilai}</span><span>Isian {result.nilai.isian_nilai}</span><span className="col-span-2 sm:col-span-4">Esai {result.nilai.essai_nilai}</span></div></div> : <Badge tone="neutral" className="my-6">Hasil belum ditampilkan oleh pengawas</Badge>}<Button onClick={() => { window.location.href = '/app/siswa/ujian' }}>Kembali ke Ruang Ujian</Button></Card></div>

  const timer = `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`
  const isItemAnswered = (id: string) => {
    const val = answers[id]
    return val !== undefined && val !== '' && !(Array.isArray(val) && val.length === 0) && !(typeof val === 'object' && !Array.isArray(val) && Object.keys(val as object).length === 0)
  }
  const answeredCount = pkg.items.filter((item) => isItemAnswered(item.id_soal_siswa)).length
  const unansweredCount = pkg.items.length - answeredCount
  const doubtCount = pkg.items.filter((item) => Boolean(doubt[item.id_soal_siswa])).length
  return (
    <div className="fixed inset-0 z-[100] overflow-y-auto bg-[var(--bg)]">
      <header className="sticky top-0 z-10 border-b border-[var(--border)] bg-[var(--surface)] px-3 py-2.5 shadow-sm"><div className="mx-auto flex max-w-7xl flex-wrap items-center gap-2"><div className="min-w-0 flex-1"><div className="truncate text-sm font-extrabold">Ujian CBT #{pkg.id_jadwal}</div><div className="text-[11px] text-[var(--muted)]">Mode fokus • navigasi soal lokal • autosave aktif</div></div><div className={`flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-extrabold ${remaining < 300 ? 'bg-red-600 text-white' : 'bg-teal-nos/10 text-teal-nos'}`}><Clock3 size={16} /> {timer}</div><Button size="sm" variant="outline" onClick={() => void saveAnswers(true)} disabled={saving}><Save size={14} /> {saving ? 'Menyimpan…' : 'Simpan'}</Button><Button size="sm" variant="danger" onClick={() => setConfirmFinishOpen(true)} disabled={finishing}>{finishing ? 'Memproses…' : 'Selesai'}</Button></div></header>
      <div className="mx-auto grid max-w-7xl gap-4 p-3 lg:grid-cols-[1fr_280px]">
        <Card className="self-start p-4 sm:p-6">
          {question && <><div className="mb-3 flex flex-wrap items-center gap-2"><Badge tone="info">Soal {current + 1} dari {pkg.items.length}</Badge><Badge tone="neutral">{typeLabels[question.jenis_soal]}</Badge>{doubt[question.id_soal_siswa] && <Badge tone="warning">Ragu-ragu</Badge>}</div><SafeHtmlMath html={question.soal} className="text-sm leading-relaxed sm:text-base" />{question.file_url && question.tipe_file?.startsWith('image/') && <img src={question.file_url} alt="Lampiran soal" className="my-3 max-h-80 rounded-lg border border-[var(--border)] object-contain" />}
            <div className="mt-5 space-y-2">
              {question.jenis_soal === 1 && Object.entries(question.opsi).filter(([, value]) => value).map(([letter, value]) => { const selected = answers[question.id_soal_siswa] === letter; return <label key={letter} className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3 text-sm transition ${selected ? 'border-teal-nos bg-teal-nos/10' : 'border-[var(--border)] hover:bg-black/[.02] dark:hover:bg-white/[.03]'}`}><input type="radio" name={question.id_soal_siswa} checked={selected} onChange={() => updateAnswer(question.id_soal_siswa, letter)} className="mt-1" /><b>{letter}.</b><SafeHtmlMath html={value} /></label> })}
              {question.jenis_soal === 2 && Object.entries(question.opsi).filter(([, value]) => value).map(([letter, value]) => { const list = Array.isArray(answers[question.id_soal_siswa]) ? answers[question.id_soal_siswa] as string[] : []; const selected = list.includes(letter); return <label key={letter} className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3 text-sm transition ${selected ? 'border-teal-nos bg-teal-nos/10' : 'border-[var(--border)]'}`}><input type="checkbox" checked={selected} onChange={() => updateAnswer(question.id_soal_siswa, selected ? list.filter((item) => item !== letter) : [...list, letter])} className="mt-1" /><b>{letter}.</b><SafeHtmlMath html={value} /></label> })}
              {question.jenis_soal === 3 && (() => { const raw = answers[question.id_soal_siswa]; const object = raw && typeof raw === 'object' && !Array.isArray(raw) ? raw as Record<string, string> : {}; const entries = Object.entries(object); const rows = Array.from({ length: Math.max(5, entries.length) }, (_, index) => [entries[index]?.[0] ?? '', entries[index]?.[1] ?? ''] as [string, string]); const updateRow = (index: number, side: 0 | 1, value: string) => { const next = rows.map((row) => [...row] as [string, string]); next[index][side] = value; const objectValue = Object.fromEntries(next.filter(([left, right]) => left.trim() || right.trim())); updateAnswer(question.id_soal_siswa, Object.keys(objectValue).length ? objectValue : '') }; return <div className="space-y-2">{rows.map(([left, right], index) => <div key={index} className="grid gap-2 sm:grid-cols-[1fr_auto_1fr]"><input className="rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" value={left} onChange={(event) => updateRow(index, 0, event.target.value)} placeholder="Bagian kiri" /><span className="self-center text-center text-xs text-[var(--muted)]">→</span><input className="rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm" value={right} onChange={(event) => updateRow(index, 1, event.target.value)} placeholder="Pasangan kanan" /></div>)}</div> })()}
              {question.jenis_soal === 4 && <input className="w-full rounded-xl border border-[var(--border)] bg-transparent px-3 py-3 text-sm" value={typeof answers[question.id_soal_siswa] === 'string' ? answers[question.id_soal_siswa] as string : ''} onChange={(event) => updateAnswer(question.id_soal_siswa, event.target.value)} placeholder="Ketik jawaban singkat…" />}
              {question.jenis_soal === 5 && <textarea className="min-h-56 w-full rounded-xl border border-[var(--border)] bg-transparent px-3 py-3 text-sm" value={typeof answers[question.id_soal_siswa] === 'string' ? answers[question.id_soal_siswa] as string : ''} onChange={(event) => updateAnswer(question.id_soal_siswa, event.target.value)} placeholder="Tulis jawaban esai…" />}
            </div>
            <div className="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--border)] pt-4"><Button variant="outline" size="sm" onClick={() => toggleDoubt(question.id_soal_siswa)}><Flag size={14} /> {doubt[question.id_soal_siswa] ? 'Hapus Ragu-ragu' : 'Tandai Ragu-ragu'}</Button><div className="flex gap-2"><Button variant="outline" size="sm" disabled={current === 0} onClick={() => setCurrent((value) => value - 1)}>Sebelumnya</Button><Button size="sm" disabled={current >= pkg.items.length - 1} onClick={() => setCurrent((value) => value + 1)}>Berikutnya</Button></div></div></>}
        </Card>
        <Card className="self-start p-4"><div className="mb-3 flex items-center gap-2 text-sm font-bold"><BookmarkCheck size={16} /> Nomor Soal</div><div className="grid grid-cols-6 gap-1.5 lg:grid-cols-5">{pkg.items.map((item, index) => { const answered = answers[item.id_soal_siswa] !== undefined && answers[item.id_soal_siswa] !== '' && !(Array.isArray(answers[item.id_soal_siswa]) && (answers[item.id_soal_siswa] as unknown[]).length === 0) && !(typeof answers[item.id_soal_siswa] === 'object' && !Array.isArray(answers[item.id_soal_siswa]) && Object.keys(answers[item.id_soal_siswa] as object).length === 0); return <button key={item.id_soal_siswa} onClick={() => setCurrent(index)} className={`relative h-9 rounded-lg border text-xs font-bold ${index === current ? 'border-teal-nos bg-teal-nos text-white' : answered ? 'border-emerald-400 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'border-[var(--border)]'}`}>{index + 1}{doubt[item.id_soal_siswa] && <span className="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-amber-400" />}</button> })}</div><div className="mt-4 space-y-1.5 text-[11px] text-[var(--muted)]"><div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-teal-nos" /> Soal aktif</div><div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-emerald-400/30" /> Sudah dijawab</div><div className="flex items-center gap-2"><span className="h-2.5 w-2.5 rounded-full bg-amber-400" /> Ragu-ragu</div></div>{saveError && <div className="mt-3 flex gap-2 rounded-lg bg-red-500/10 p-2 text-xs font-semibold text-red-600"><AlertTriangle size={14} className="shrink-0" /> {saveError}</div>}<div className="mt-3 text-[11px] text-[var(--muted)]">{lastSaved ? `Tersimpan ${lastSaved}` : 'Jawaban dicadang di perangkat.'}</div></Card>
      </div>
      <div className="mx-auto max-w-7xl px-3 pb-6 text-[11px] text-[var(--muted)]"><ShieldAlert className="mr-1 inline" size={12} /> Jangan menutup atau berpindah dari halaman ujian. Peristiwa keluar fokus dilaporkan kepada proktor.</div>
      <ConfirmDialog
        open={confirmFinishOpen}
        onClose={() => setConfirmFinishOpen(false)}
        onConfirm={() => { setConfirmFinishOpen(false); void finishExam() }}
        title="Kumpulkan Jawaban Ujian?"
        description="Setelah dikumpulkan, jawaban dikunci di server dan tidak dapat diubah kembali."
        confirmLabel="Ya, Kumpulkan Ujian"
        cancelLabel="Periksa Kembali"
        variant="danger"
        loading={finishing}
      >
        <div className="grid grid-cols-3 gap-2 rounded-xl border border-[var(--border)] bg-[var(--bg)] p-3 text-center text-xs">
          <div><div className="text-lg font-extrabold text-emerald-600">{answeredCount}</div><div className="text-[var(--muted)]">Terjawab</div></div>
          <div><div className={`text-lg font-extrabold ${unansweredCount > 0 ? 'text-red-600' : 'text-[var(--muted)]'}`}>{unansweredCount}</div><div className="text-[var(--muted)]">Kosong</div></div>
          <div><div className={`text-lg font-extrabold ${doubtCount > 0 ? 'text-amber-600' : 'text-[var(--muted)]'}`}>{doubtCount}</div><div className="text-[var(--muted)]">Ragu-ragu</div></div>
        </div>
        {(unansweredCount > 0 || doubtCount > 0) && (
          <p className="rounded-lg bg-amber-500/10 p-2.5 text-xs font-semibold text-amber-700 dark:text-amber-300">
            Perhatian: masih ada {unansweredCount} soal belum dijawab dan {doubtCount} soal ditandai ragu-ragu.
          </p>
        )}
      </ConfirmDialog>
    </div>
  )
}
