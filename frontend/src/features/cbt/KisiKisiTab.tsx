import { useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import {
  AlertTriangle, ArrowRight, BookOpen, CheckCircle2, Download, Plus, Sparkles, Trash2,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import type { PerangkatAjar } from '../kurikulum/types'
import { canAccessModule } from '../../app/permissions'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'

export type CognitiveLevel = 'LOTS' | 'MOTS' | 'HOTS'
export type QuestionForm = 'PG' | 'PG Kompleks' | 'Menjodohkan' | 'Isian Singkat' | 'Esai'

export interface KisiKisiRow {
  id: string
  no_soal: number
  perangkat_id: number | null
  perangkat_judul: string
  tp_kode: string
  indikator: string
  level: CognitiveLevel
  bentuk: QuestionForm
  bobot: number
}

export interface CognitiveSummary {
  total: number
  lotsPct: number
  motsPct: number
  hotsPct: number
  compliant: boolean
}

export function computeCognitiveSummary(rows: KisiKisiRow[]): CognitiveSummary {
  const total = rows.length
  if (total === 0) {
    return { total: 0, lotsPct: 0, motsPct: 0, hotsPct: 0, compliant: false }
  }
  const lots = rows.filter((r) => r.level === 'LOTS').length
  const mots = rows.filter((r) => r.level === 'MOTS').length
  const hots = rows.filter((r) => r.level === 'HOTS').length
  const lotsPct = Math.round((lots / total) * 100)
  const motsPct = Math.round((mots / total) * 100)
  const hotsPct = Math.max(0, 100 - lotsPct - motsPct)
  return {
    total,
    lotsPct,
    motsPct,
    hotsPct,
    compliant: lotsPct <= 30 && hotsPct >= 30,
  }
}

function storageKey(tenantCode: string): string {
  return `nos.cbt.kisikisi.${tenantCode || 'default'}`
}

export function loadSavedKisiKisi(tenantCode: string): KisiKisiRow[] {
  try {
    const raw = localStorage.getItem(storageKey(tenantCode))
    if (!raw) return []
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

export function KisiKisiTab({
  boot,
  examCategory,
  rows,
  onChangeRows,
  onGoToBank,
  onNotice,
}: {
  boot: BootstrapData
  examCategory: string
  rows: KisiKisiRow[]
  onChangeRows: (next: KisiKisiRow[]) => void
  onGoToBank: () => void
  onNotice: (msg: string) => void
}) {
  const navigate = useNavigate()
  const canKurikulum = canAccessModule(boot, 'kurikulum')
  const canAi = canAccessModule(boot, 'ai_studio')

  const perangkatQuery = useQuery({
    queryKey: ['kurikulum-perangkat-for-kisikisi'],
    queryFn: async () => (await apiFetch<{ items: PerangkatAjar[] }>('/kurikulum/perangkat?page=1&per_page=50')).data.items,
    enabled: canKurikulum,
    staleTime: 120_000,
  })
  const perangkatList = perangkatQuery.data ?? []

  const [selectedPerangkatId, setSelectedPerangkatId] = useState<number>(0)
  const [tpKode, setTpKode] = useState('')
  const [indikator, setIndikator] = useState('')
  const [level, setLevel] = useState<CognitiveLevel>('HOTS')
  const [bentuk, setBentuk] = useState<QuestionForm>('PG')
  const [bobot, setBobot] = useState<number>(10)
  const [formError, setFormError] = useState<string | null>(null)

  useEffect(() => {
    try {
      localStorage.setItem(storageKey(boot.tenant.code), JSON.stringify(rows))
    } catch {
      /* ignore */
    }
  }, [boot.tenant.code, rows])

  const summary = useMemo(() => computeCognitiveSummary(rows), [rows])

  const addRow = () => {
    if (!tpKode.trim()) {
      setFormError('Kode TP (tp_id) wajib diisi — dilarang membuat soal yatim tanpa ikatan Tujuan Pembelajaran.')
      return
    }
    if (!indikator.trim()) {
      setFormError('Indikator soal wajib diisi.')
      return
    }
    setFormError(null)
    const source = perangkatList.find((p) => p.id === selectedPerangkatId)
    const nextRow: KisiKisiRow = {
      id: `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
      no_soal: rows.length + 1,
      perangkat_id: source ? source.id : null,
      perangkat_judul: source ? `${source.judul} (${source.nama_mapel || source.fase})` : 'Rujukan TP Mandiri',
      tp_kode: tpKode.trim().toUpperCase(),
      indikator: indikator.trim(),
      level,
      bentuk,
      bobot: Math.max(1, Number(bobot) || 1),
    }
    onChangeRows([...rows, nextRow])
    setIndikator('')
    onNotice(`Baris kisi-kisi nomor ${nextRow.no_soal} (${nextRow.tp_kode}) berhasil ditambahkan.`)
  }

  const removeRow = (id: string) => {
    const filtered = rows
      .filter((r) => r.id !== id)
      .map((r, idx) => ({ ...r, no_soal: idx + 1 }))
    onChangeRows(filtered)
  }

  const exportCsv = () => {
    if (rows.length === 0) return
    const header = ['No Soal', 'Sumber Modul Ajar', 'Kode TP (tp_id)', 'Indikator Soal', 'Level Kognitif', 'Bentuk Soal', 'Bobot']
    const lines = [
      header.join(','),
      ...rows.map((r) => [
        r.no_soal,
        `"${r.perangkat_judul.replace(/"/g, '""')}"`,
        `"${r.tp_kode.replace(/"/g, '""')}"`,
        `"${r.indikator.replace(/"/g, '""')}"`,
        r.level,
        `"${r.bentuk}"`,
        r.bobot,
      ].join(',')),
    ]
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `kisi-kisi-${boot.tenant.code || 'nos'}.csv`
    a.click()
    URL.revokeObjectURL(url)
  }

  const generateDraftViaAi = () => {
    const matrixLines = rows.map((r) =>
      `${r.no_soal}. [${r.tp_kode} | ${r.level} | ${r.bentuk} | Bobot ${r.bobot}] ${r.indikator} (Sumber: ${r.perangkat_judul})`,
    ).join('\n')
    const prompt = `[AGT-EVL | ${examCategory} | Tahap 8→9 Kisi-Kisi ke Draf Bank Soal | Status DRAFT HITL | Tanpa data pribadi siswa]\nSusun draf butir soal kontekstual lengkap dengan kunci/rubrik analitik berdasarkan kisi-kisi berikut:\n${matrixLines}`
    try { sessionStorage.setItem('nos.pendingAiPrompt', prompt) } catch { /* ignore */ }
    navigate('/ai-studio')
  }

  return (
    <div className="space-y-4">
      {/* Upstream Connection Banner (Modul Ajar → Kisi-Kisi → Bank Soal) */}
      <Card className="p-4">
        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border)] pb-3">
          <div className="flex items-center gap-2">
            <BookOpen size={16} className="text-teal-600 dark:text-teal-300" />
            <div>
              <div className="text-sm font-bold text-[var(--text)]">Tahap 8 · Generator Kisi-Kisi Asesmen</div>
              <div className="text-[11px] text-[var(--muted)]">
                Lahir dari Modul Ajar / TP Kurikulum ➔ menjadi induk wajib Bank Soal (Tahap 9).
              </div>
            </div>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <Badge tone={summary.total === 0 ? 'neutral' : summary.compliant ? 'success' : 'warning'}>
              {summary.total === 0
                ? 'Belum ada butir'
                : summary.compliant
                  ? `Kognitif Sesuai (${summary.lotsPct}/${summary.motsPct}/${summary.hotsPct}%)`
                  : `Cek Proporsi (${summary.lotsPct}/${summary.motsPct}/${summary.hotsPct}%)`}
            </Badge>
            <Button size="sm" variant="outline" onClick={exportCsv} disabled={rows.length === 0}>
              <Download size={13} /> Ekspor CSV
            </Button>
          </div>
        </div>

        {/* Add Kisi-Kisi Form */}
        <div className="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
          <label className="space-y-1 lg:col-span-3">
            <span className="text-[11px] font-semibold text-[var(--muted)]">Sumber Modul Ajar / Perangkat (Kurikulum)</span>
            <select
              value={selectedPerangkatId}
              onChange={(e) => setSelectedPerangkatId(Number(e.target.value))}
              className="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
            >
              <option value={0}>— Pilih Perangkat Ajar ({perangkatList.length} tersedia) atau isi TP langsung —</option>
              {perangkatList.map((p) => (
                <option key={p.id} value={p.id}>
                  [{p.jenis.toUpperCase()} · Fase {p.fase}] {p.judul} — {p.nama_mapel || '-'}
                </option>
              ))}
            </select>
          </label>

          <label className="space-y-1">
            <span className="text-[11px] font-semibold text-[var(--muted)]">Kode TP (tp_id) *</span>
            <input
              value={tpKode}
              onChange={(e) => setTpKode(e.target.value)}
              placeholder="mis. TP-MTK-11.1"
              className="w-full rounded-xl border border-[var(--border)] bg-transparent px-3 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
            />
          </label>

          <label className="space-y-1">
            <span className="text-[11px] font-semibold text-[var(--muted)]">Level Kognitif</span>
            <select
              value={level}
              onChange={(e) => setLevel(e.target.value as CognitiveLevel)}
              className="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
            >
              <option value="LOTS">LOTS (C1–C2 · maks 30%)</option>
              <option value="MOTS">MOTS (C3 · target 40%)</option>
              <option value="HOTS">HOTS (C4–C6 · min 30%)</option>
            </select>
          </label>

          <label className="space-y-1">
            <span className="text-[11px] font-semibold text-[var(--muted)]">Bentuk &amp; Bobot</span>
            <div className="flex gap-1.5">
              <select
                value={bentuk}
                onChange={(e) => setBentuk(e.target.value as QuestionForm)}
                className="min-w-0 flex-1 rounded-xl border border-[var(--border)] bg-[var(--surface)] px-2 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
              >
                {(['PG', 'PG Kompleks', 'Menjodohkan', 'Isian Singkat', 'Esai'] as QuestionForm[]).map((f) => (
                  <option key={f} value={f}>{f}</option>
                ))}
              </select>
              <input
                type="number"
                min={1}
                max={100}
                value={bobot}
                onChange={(e) => setBobot(Number(e.target.value))}
                aria-label="Bobot"
                className="w-14 rounded-xl border border-[var(--border)] bg-transparent px-2 py-2 text-center text-xs text-[var(--text)] outline-none focus:border-teal-500"
              />
            </div>
          </label>

          <label className="space-y-1 sm:col-span-2 lg:col-span-5">
            <span className="text-[11px] font-semibold text-[var(--muted)]">Indikator Pencapaian Soal *</span>
            <input
              value={indikator}
              onChange={(e) => setIndikator(e.target.value)}
              onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addRow() } }}
              placeholder="Disajikan kasus nyata, peserta didik dapat menganalisis dan menyimpulkan…"
              className="w-full rounded-xl border border-[var(--border)] bg-transparent px-3 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
            />
          </label>

          <div className="flex items-end">
            <Button size="sm" onClick={addRow} className="w-full justify-center">
              <Plus size={14} /> Tambah Baris
            </Button>
          </div>
        </div>

        {formError && (
          <div className="mt-3 flex items-center gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs font-semibold text-amber-800 dark:text-amber-200">
            <AlertTriangle size={14} className="shrink-0" />
            <span>{formError}</span>
          </div>
        )}
      </Card>

      {/* Kisi-Kisi Matrix Table */}
      <Card>
        <CardHeader className="flex flex-wrap items-center justify-between gap-2">
          <span className="text-xs font-bold">Matriks Kisi-Kisi ({rows.length} Butir)</span>
          <div className="flex flex-wrap gap-2">
            {canAi && (
              <Button size="sm" variant="outline" onClick={generateDraftViaAi} disabled={rows.length === 0}>
                <Sparkles size={13} /> Lahirkan Draf Soal (AGT-EVL)
              </Button>
            )}
            <Button size="sm" onClick={onGoToBank}>
              <span>Lanjut ke Bank &amp; Soal (Tahap 9)</span>
              <ArrowRight size={13} />
            </Button>
          </div>
        </CardHeader>

        {rows.length === 0 ? (
          <div className="px-4 py-8 text-center">
            <div className="text-sm font-bold text-[var(--text)]">Belum ada baris kisi-kisi</div>
            <p className="mt-1 text-xs text-[var(--muted)]">
              Pilih Modul Ajar / Perangkat dari Kurikulum di atas dan tambahkan indikator terikat `tp_id` sebelum menyusun Bank Soal.
            </p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-xs">
              <thead className="border-b border-[var(--border)] bg-black/[0.02] text-[11px] text-[var(--muted)] dark:bg-white/[0.03]">
                <tr>
                  <th className="px-3 py-2.5 font-semibold">No</th>
                  <th className="px-3 py-2.5 font-semibold">TP &amp; Sumber Modul</th>
                  <th className="px-3 py-2.5 font-semibold">Indikator Soal</th>
                  <th className="px-3 py-2.5 font-semibold">Kognitif</th>
                  <th className="px-3 py-2.5 font-semibold">Bentuk</th>
                  <th className="px-3 py-2.5 font-semibold text-right">Bobot</th>
                  <th className="px-3 py-2.5 font-semibold text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--border)]">
                {rows.map((r) => (
                  <tr key={r.id} className="hover:bg-black/[0.015] dark:hover:bg-white/[0.02]">
                    <td className="px-3 py-2.5 font-bold">{r.no_soal}</td>
                    <td className="px-3 py-2.5">
                      <div className="font-bold text-teal-700 dark:text-teal-300">{r.tp_kode}</div>
                      <div className="max-w-44 truncate text-[11px] text-[var(--muted)]" title={r.perangkat_judul}>{r.perangkat_judul}</div>
                    </td>
                    <td className="px-3 py-2.5 max-w-xs leading-snug">{r.indikator}</td>
                    <td className="px-3 py-2.5">
                      <Badge tone={r.level === 'HOTS' ? 'success' : r.level === 'MOTS' ? 'warning' : 'info'}>
                        {r.level}
                      </Badge>
                    </td>
                    <td className="px-3 py-2.5">{r.bentuk}</td>
                    <td className="px-3 py-2.5 text-right font-semibold">{r.bobot}</td>
                    <td className="px-3 py-2.5 text-right">
                      <button
                        type="button"
                        onClick={() => removeRow(r.id)}
                        aria-label={`Hapus baris ${r.no_soal}`}
                        className="cursor-pointer rounded-lg p-1.5 text-[var(--muted)] hover:bg-red-500/10 hover:text-red-600"
                      >
                        <Trash2 size={14} />
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {summary.total > 0 && (
          <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--border)] px-4 py-2.5 text-[11px]">
            <span className="inline-flex items-center gap-1.5 font-semibold text-[var(--text)]">
              {summary.compliant ? (
                <><CheckCircle2 size={13} className="text-emerald-600" /> Proporsi kognitif memenuhi standar (LOTS ≤30%, HOTS ≥30%)</>
              ) : (
                <><AlertTriangle size={13} className="text-amber-600" /> Sesuaikan proporsi: target LOTS ≤30%, MOTS ~40%, HOTS ≥30%</>
              )}
            </span>
            <span className="text-[var(--muted)]">
              LOTS {summary.lotsPct}% · MOTS {summary.motsPct}% · HOTS {summary.hotsPct}%
            </span>
          </div>
        )}
      </Card>
    </div>
  )
}
