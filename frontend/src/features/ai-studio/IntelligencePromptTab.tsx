import { useEffect, useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  BookOpenCheck, Check, CheckCircle2, ClipboardCopy, Download, Eye, FileCheck2,
  History, Layers, RefreshCw, Send, Sparkles, Trash2, Wand2, AlertTriangle,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Select, Skeleton, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

interface ExternalPlatform {
  code: string
  name: string
  short_name: string
  artifact_types: string[]
  best_for: string
  format_contract: string
}

interface PromptBlueprint {
  id: string
  blueprint_code: string
  title: string
  category: string
  target_platform: string
  description: string
  system_instruction: string
  output_contract: string
  version: number
  scope: 'PLATFORM' | 'SCHOOL'
}

interface MapelOption {
  id_mapel: number
  nama_mapel: string
  kode: string
}

interface ProjectSummary {
  id: number
  judul_proyek: string
  id_mapel: number
  nama_mapel: string
  fase: string
  tingkat: string
  id_cp: number | null
  status_tahap: string
  has_tp: boolean
  tp_count: number
  has_prota: boolean
  has_promes: boolean
  has_modul: boolean
  has_kisi: boolean
}

interface PromptBootstrap {
  addon_name: string
  school: { nama_sekolah: string; jenjang_label: string; institution_scope: string }
  period: { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
  can_manage: boolean
  external_platforms: ExternalPlatform[]
  categories: Array<{ code: string; label: string }>
  provisional_threshold: number
  blueprints: PromptBlueprint[]
  mapel_list: MapelOption[]
  proyek_list: ProjectSummary[]
  stats: { saved_prompts: number; average_score: number; pending_approvals: number }
  quota: { limit: number; used: number; remaining: number; mode: string }
  ai_provider: { engine_label: string; label: string; model: string; configured: boolean }
}

interface CurriculumContextResponse {
  fase: string
  cp_list: Array<{ id: number; elemen: string; narasi_cp: string }>
  project_context: {
    id: number
    judul_proyek: string
    fase: string
    tingkat: string
    id_cp: number | null
    tp_list: Array<{ kode_tp?: string; rumusan_tp?: string; alokasi_jp?: number; dimensi_8dpl?: string[] }>
    prota_summary: string
    promes_summary: string
    modul_summary: string
    kisi_count: number
  } | null
}

interface EvaluationResult {
  total_score: number
  max_score: number
  provisional_threshold: number
  passes_threshold: boolean
  disclaimer: string
  criteria: Array<{ key: string; label: string; weight: number; score: number; reason: string }>
  findings: string[]
  recommendations: string[]
}

interface GeneratedResult {
  prompt_id: number
  version_number: number
  previous_version?: number
  previous_score?: number
  previous_platform_prompt?: string
  generation_mode: string
  credits_used: number
  change_summary?: string
  sections: Record<string, string>
  compiled_prompt: string
  platform_prompt: string
  usage_guide?: string[]
  context_snapshot?: {
    sekolah?: string
    mapel?: string
    fase?: string
    tingkat?: string
    cp?: string
    tp_list?: string[]
    prota?: string
    promes?: string
    kba_sources?: Array<{ code: string; title: string; scope: string }>
    missing_fields?: string[]
  }
  evaluation: EvaluationResult
}

interface LibraryResponse {
  items: Array<{
    id: number
    title: string
    category: string
    target_platform: string
    output_artifact_type: string
    nama_mapel: string
    fase: string
    tingkat: string
    current_version: number
    latest_score: number
    approval_status: string
    author_name: string
    updated_at: string
  }>
  approvals: Array<{
    id: number
    prompt_id: number
    version_number: number
    title: string
    target_platform: string
    category: string
    latest_score: number
    status: string
    requester_name: string
    review_note: string
    requested_at: string
  }>
}

interface PromptDetailResponse {
  item: {
    id: number
    title: string
    category: string
    target_platform: string
    output_artifact_type: string
    fase: string
    tingkat: string
    current_version: number
    latest_score: number
    approval_status: string
    context_snapshot: GeneratedResult['context_snapshot']
  }
  versions: Array<{
    version_number: number
    generation_mode: string
    sections: Record<string, string>
    compiled_prompt: string
    platform_prompt: string
    change_summary: string
    credits_used: number
    created_at: string
    evaluation: EvaluationResult | null
  }>
  usage_guide: string[]
}

const SECTION_LABELS: Record<string, string> = {
  role: '1. Peran & Keahlian (Role)',
  objective: '2. Tujuan Instruksional (Objective)',
  curriculum_context: '3. Konteks Kurikulum (CP/TP/ATP/Prota/Promes)',
  input_specification: '4. Spesifikasi Input Materi',
  task_instructions: '5. Instruksi Pengerjaan Bertahap',
  constraints: '6. Batasan Pedagogis & Privasi',
  output_format: '7. Kontrak Format Platform Eksternal',
  quality_criteria: '8. Kriteria Kualitas Pendidikan',
  validation_checklist: '9. Checklist Validasi Mandiri',
}

export default function IntelligencePromptTab({ onQuotaChanged }: { onQuotaChanged?: () => void }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [subView, setSubView] = useState<'builder' | 'library' | 'approvals'>('builder')

  // Builder state
  const [platformCode, setPlatformCode] = useState('canva')
  const [blueprintCode, setBlueprintCode] = useState('')
  const [category, setCategory] = useState('slide_presentasi')
  const [artifactType, setArtifactType] = useState('Slide Presentasi Canva')
  const [mapelId, setMapelId] = useState<number>(0)
  const [fase, setFase] = useState('E')
  const [tingkat, setTingkat] = useState('X')
  const [proyekId, setProyekId] = useState<number>(0)
  const [cpId, setCpId] = useState<number>(0)
  const [topic, setTopic] = useState('')
  const [objective, setObjective] = useState('')
  const [targetLength, setTargetLength] = useState('')
  const [studentProfile, setStudentProfile] = useState('')
  const [constraints, setConstraints] = useState('')
  const [execMode, setExecMode] = useState<'template' | 'ai'>('template')

  // Result & Optimization state
  const [result, setResult] = useState<GeneratedResult | null>(null)
  const [editablePrompt, setEditablePrompt] = useState('')
  const [outputView, setOutputView] = useState<'platform' | 'master' | 'diff'>('platform')
  const [optFeedback, setOptFeedback] = useState('')
  const [copied, setCopied] = useState(false)

  // Library & Detail state
  const [libScope, setLibScope] = useState<'mine' | 'school'>('mine')
  const [libPlatform, setLibPlatform] = useState('')
  const [libSearch, setLibSearch] = useState('')
  const [detailId, setDetailId] = useState<number | null>(null)
  const [reviewNotes, setReviewNotes] = useState<Record<number, string>>({})

  const bootQuery = useQuery({
    queryKey: ['nos-intelligence-prompt-boot'],
    queryFn: async () => (await apiFetch<PromptBootstrap>('/ai/intelligence-prompt/bootstrap')).data,
  })

  const boot = bootQuery.data

  // Sync defaults when bootstrap arrives or platform changes
  const activePlatform = useMemo(
    () => boot?.external_platforms.find((p) => p.code === platformCode) ?? boot?.external_platforms[0] ?? null,
    [boot, platformCode],
  )

  const matchingBlueprints = useMemo(
    () => (boot?.blueprints ?? []).filter((bp) => bp.target_platform === platformCode),
    [boot, platformCode],
  )

  useEffect(() => {
    if (!activePlatform) return
    setArtifactType(activePlatform.artifact_types[0] ?? 'Bahan Ajar')
    const firstBp = matchingBlueprints[0]
    if (firstBp) {
      setBlueprintCode(firstBp.blueprint_code)
      setCategory(firstBp.category)
    } else {
      setBlueprintCode('')
    }
  }, [platformCode, activePlatform, matchingBlueprints])

  useEffect(() => {
    if (boot && mapelId === 0 && boot.mapel_list.length > 0) {
      setMapelId(Number(boot.mapel_list[0].id_mapel))
    }
  }, [boot, mapelId])

  const filteredProjects = useMemo(
    () => (boot?.proyek_list ?? []).filter((p) => mapelId === 0 || Number(p.id_mapel) === mapelId),
    [boot, mapelId],
  )

  const currQuery = useQuery({
    queryKey: ['nos-intelligence-prompt-curr', mapelId, fase, proyekId],
    queryFn: async () =>
      (await apiFetch<CurriculumContextResponse>(
        `/ai/intelligence-prompt/curriculum-context?id_mapel=${mapelId}&fase=${encodeURIComponent(fase)}&id_proyek=${proyekId}`,
      )).data,
    enabled: Boolean(boot) && (mapelId > 0 || proyekId > 0),
  })

  const libQuery = useQuery({
    queryKey: ['nos-intelligence-prompt-lib', libScope, libPlatform, libSearch],
    queryFn: async () =>
      (await apiFetch<LibraryResponse>(
        `/ai/intelligence-prompt/library?scope=${libScope}&target_platform=${encodeURIComponent(libPlatform)}&q=${encodeURIComponent(libSearch)}`,
      )).data,
    enabled: Boolean(boot) && (subView === 'library' || subView === 'approvals'),
  })

  const detailQuery = useQuery({
    queryKey: ['nos-intelligence-prompt-detail', detailId],
    queryFn: async () => (await apiFetch<PromptDetailResponse>(`/ai/intelligence-prompt/detail?id=${detailId}`)).data,
    enabled: detailId !== null && detailId > 0,
  })

  const generateMut = useMutation({
    mutationFn: async () =>
      (await apiFetch<GeneratedResult>('/ai/intelligence-prompt/generate', {
        method: 'POST',
        body: {
          mode: execMode,
          target_platform: platformCode,
          blueprint_code: blueprintCode,
          category,
          output_artifact_type: artifactType,
          id_mapel: mapelId,
          fase,
          tingkat,
          id_proyek: proyekId,
          id_cp: cpId,
          topic,
          objective,
          target_length: targetLength,
          student_profile: studentProfile,
          constraints,
          save: true,
        },
      })).data,
    onSuccess: (res) => {
      setResult(res)
      setEditablePrompt(res.platform_prompt)
      setOutputView('platform')
      toast(
        `Prompt siap pakai berhasil dibuat (Skor ${res.evaluation.total_score}/100 • ${res.credits_used} kredit).`,
        'success',
      )
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-boot'] })
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-lib'] })
      onQuotaChanged?.()
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const reEvalMut = useMutation({
    mutationFn: async () =>
      (await apiFetch<EvaluationResult>('/ai/intelligence-prompt/evaluate', {
        method: 'POST',
        body: {
          target_platform: platformCode,
          platform_prompt: editablePrompt,
          sections: result?.sections,
          context_snapshot: result?.context_snapshot,
        },
      })).data,
    onSuccess: (ev) => {
      if (result) setResult({ ...result, platform_prompt: editablePrompt, evaluation: ev })
      toast(`Evaluasi ulang selesai: Skor ${ev.total_score}/100 (0 kredit).`, 'info')
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const optimizeMut = useMutation({
    mutationFn: async (mode: 'ai' | 'template') =>
      (await apiFetch<GeneratedResult>('/ai/intelligence-prompt/optimize', {
        method: 'POST',
        body: {
          prompt_id: result?.prompt_id ?? 0,
          mode,
          feedback: optFeedback,
        },
      })).data,
    onSuccess: (res) => {
      setResult((prev) => ({
        ...res,
        context_snapshot: prev?.context_snapshot,
        usage_guide: prev?.usage_guide,
      }))
      setEditablePrompt(res.platform_prompt)
      setOptFeedback('')
      toast(`Dioptimalkan ke v${res.version_number} (Skor ${res.evaluation.total_score}/100 • ${res.credits_used} kredit).`, 'success')
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-boot'] })
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-lib'] })
      onQuotaChanged?.()
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const requestApprovalMut = useMutation({
    mutationFn: async (promptId: number) =>
      apiFetch('/ai/intelligence-prompt/request-approval', { method: 'POST', body: { prompt_id: promptId } }),
    onSuccess: () => {
      toast('Diajukan ke Admin/Kurikulum untuk menjadi Blueprint Sekolah.', 'success')
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-boot'] })
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-lib'] })
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const reviewMut = useMutation({
    mutationFn: async ({ approval_id, decision, review_note }: { approval_id: number; decision: 'approved' | 'rejected'; review_note: string }) =>
      apiFetch('/ai/intelligence-prompt/review-approval', { method: 'POST', body: { approval_id, decision, review_note } }),
    onSuccess: () => {
      toast('Keputusan Blueprint Sekolah disimpan.', 'success')
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-boot'] })
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-lib'] })
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const deleteMut = useMutation({
    mutationFn: async (id: number) => apiFetch('/ai/intelligence-prompt/delete', { method: 'POST', body: { id } }),
    onSuccess: () => {
      toast('Prompt dihapus dari pustaka.', 'info')
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-boot'] })
      void qc.invalidateQueries({ queryKey: ['nos-intelligence-prompt-lib'] })
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const copyPrompt = async (text: string) => {
    await navigator.clipboard.writeText(text)
    setCopied(true)
    toast('Prompt berhasil disalin! Siap ditempel ke platform tujuan.', 'success')
    setTimeout(() => setCopied(false), 2000)
  }

  const downloadPrompt = (text: string, filename: string) => {
    const blob = new Blob([text], { type: 'text/markdown;charset=utf-8' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = filename
    a.click()
    URL.revokeObjectURL(url)
  }

  if (bootQuery.isLoading) {
    return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-96" /></div>
  }
  if (bootQuery.error || !boot) {
    return (
      <Card className="p-6 text-center">
        <div className="font-bold text-red-600">NOS Intelligence Prompt Tidak Dapat Dimuat</div>
        <p className="mt-1 text-xs text-[var(--muted)]">{(bootQuery.error as Error | null)?.message}</p>
      </Card>
    )
  }

  return (
    <div className="space-y-5">
      {/* Top Header & Sub-Navigation */}
      <Card className="p-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div className="flex flex-wrap items-center gap-2">
              <span className="text-base font-extrabold">NOS Intelligence Prompt</span>
              <Badge tone="info">ADD-ON PLUG &amp; PLAY</Badge>
              <Badge tone="success">Read-Only CP/TP/ATP/Prota/Promes</Badge>
            </div>
            <p className="mt-1 text-xs text-[var(--muted)]">
              Mesin perancang, evaluator Rubrik 100, dan pengoptimal prompt bahan ajar guru siap pakai untuk Canva, CapCut, Omni/ChatGPT/Claude/Gemini, dan PPTX.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <Button size="sm" variant={subView === 'builder' ? 'primary' : 'outline'} onClick={() => setSubView('builder')}>
              <Wand2 size={14} /> Perancang Prompt
            </Button>
            <Button size="sm" variant={subView === 'library' ? 'primary' : 'outline'} onClick={() => setSubView('library')}>
              <History size={14} /> Pustaka &amp; Versi ({boot.stats.saved_prompts})
            </Button>
            {boot.can_manage && (
              <Button size="sm" variant={subView === 'approvals' ? 'primary' : 'outline'} onClick={() => setSubView('approvals')}>
                <FileCheck2 size={14} /> Persetujuan Blueprint
                {boot.stats.pending_approvals > 0 && (
                  <span className="ml-1 rounded-full bg-amber-500 px-1.5 py-0.2 text-[10px] font-bold text-slate-950">
                    {boot.stats.pending_approvals}
                  </span>
                )}
              </Button>
            )}
          </div>
        </div>
      </Card>

      {subView === 'builder' && (
        <div className="grid gap-5 lg:grid-cols-12">
          {/* LEFT: Context & Intent Input */}
          <div className="space-y-4 lg:col-span-5">
            <Card>
              <CardHeader className="flex items-center justify-between">
                <span>1. Target Platform Eksternal &amp; Blueprint</span>
                <Badge tone="neutral">{activePlatform?.short_name}</Badge>
              </CardHeader>
              <div className="space-y-3 p-4">
                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                  {boot.external_platforms.map((p) => (
                    <button
                      key={p.code}
                      type="button"
                      onClick={() => setPlatformCode(p.code)}
                      className={`cursor-pointer rounded-xl border p-2.5 text-left text-xs transition ${
                        platformCode === p.code
                          ? 'border-teal-500 bg-teal-500/10 font-bold text-teal-700 dark:text-teal-300'
                          : 'border-[var(--border)] hover:bg-black/5 dark:hover:bg-white/5'
                      }`}
                    >
                      <div>{p.short_name}</div>
                      <div className="mt-0.5 line-clamp-1 text-[10px] font-normal text-[var(--muted)]">
                        {p.artifact_types[0]}
                      </div>
                    </button>
                  ))}
                </div>
                {activePlatform && (
                  <div className="rounded-lg border border-[var(--border)] bg-black/[0.02] p-2.5 text-[11px] text-[var(--muted)] dark:bg-white/[0.02]">
                    {activePlatform.best_for}
                  </div>
                )}
                <div className="grid gap-3 sm:grid-cols-2">
                  <label className="text-xs font-semibold">
                    Jenis Bahan Ajar
                    <Select className="mt-1" value={artifactType} onChange={(e) => setArtifactType(e.target.value)}>
                      {(activePlatform?.artifact_types ?? []).map((t) => (
                        <option key={t} value={t}>{t}</option>
                      ))}
                    </Select>
                  </label>
                  <label className="text-xs font-semibold">
                    Blueprint Standar
                    <Select
                      className="mt-1"
                      value={blueprintCode}
                      onChange={(e) => {
                        const code = e.target.value
                        setBlueprintCode(code)
                        const bp = matchingBlueprints.find((b) => b.blueprint_code === code)
                        if (bp) setCategory(bp.category)
                      }}
                    >
                      {matchingBlueprints.map((bp) => (
                        <option key={bp.blueprint_code} value={bp.blueprint_code}>
                          [{bp.scope === 'SCHOOL' ? 'SEKOLAH' : 'NOS'}] {bp.title}
                        </option>
                      ))}
                    </Select>
                  </label>
                </div>
              </div>
            </Card>

            <Card>
              <CardHeader className="flex items-center justify-between">
                <span>2. Konteks Kurikulum &amp; Modul Guru (Auto-Pull)</span>
                <Badge tone="info">Terisolasi</Badge>
              </CardHeader>
              <div className="space-y-3 p-4">
                <div className="grid gap-3 sm:grid-cols-3">
                  <label className="text-xs font-semibold sm:col-span-2">
                    Mata Pelajaran Diampu
                    <Select
                      className="mt-1"
                      value={mapelId}
                      onChange={(e) => {
                        setMapelId(Number(e.target.value))
                        setProyekId(0)
                        setCpId(0)
                      }}
                    >
                      <option value={0}>-- Lintas Mapel / Umum --</option>
                      {boot.mapel_list.map((m) => (
                        <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel} ({m.kode})</option>
                      ))}
                    </Select>
                  </label>
                  <label className="text-xs font-semibold">
                    Fase &amp; Kelas
                    <div className="mt-1 flex gap-1.5">
                      <Select value={fase} onChange={(e) => setFase(e.target.value)}>
                        {['A', 'B', 'C', 'D', 'E', 'F'].map((f) => <option key={f} value={f}>Fase {f}</option>)}
                      </Select>
                      <Input value={tingkat} onChange={(e) => setTingkat(e.target.value)} placeholder="X" className="w-16 text-center" />
                    </div>
                  </label>
                </div>

                <label className="block text-xs font-semibold">
                  Tautkan Proyek Perangkat Ajar Guru (TP, ATP, Prota, Promes)
                  <Select
                    className="mt-1"
                    value={proyekId}
                    onChange={(e) => {
                      const pid = Number(e.target.value)
                      setProyekId(pid)
                      const found = filteredProjects.find((p) => p.id === pid)
                      if (found) {
                        setFase(found.fase)
                        setTingkat(found.tingkat)
                        if (found.id_cp) setCpId(found.id_cp)
                      }
                    }}
                  >
                    <option value={0}>-- Tanpa Proyek Ajar (Gunakan Input &amp; Bank CP) --</option>
                    {filteredProjects.map((p) => (
                      <option key={p.id} value={p.id}>
                        {p.judul_proyek} ({p.tp_count} TP{p.has_prota ? ' • Prota' : ''}{p.has_promes ? ' • Promes' : ''})
                      </option>
                    ))}
                  </Select>
                </label>

                <label className="block text-xs font-semibold">
                  Capaian Pembelajaran (Bank CP Kurikulum)
                  <Select className="mt-1" value={cpId} onChange={(e) => setCpId(Number(e.target.value))}>
                    <option value={0}>-- Otomatis / Sesuai Fase --</option>
                    {(currQuery.data?.cp_list ?? []).map((c) => (
                      <option key={c.id} value={c.id}>
                        [{c.elemen}] {c.narasi_cp.slice(0, 90)}...
                      </option>
                    ))}
                  </Select>
                </label>

                {currQuery.data?.project_context && (
                  <div className="rounded-xl border border-teal-500/30 bg-teal-500/5 p-3 text-xs space-y-1">
                    <div className="font-bold text-teal-700 dark:text-teal-300">
                      Konteks Aktif Ditarik: {currQuery.data.project_context.judul_proyek}
                    </div>
                    <div className="text-[11px] text-[var(--muted)]">
                      • {currQuery.data.project_context.tp_list.length} butir TP/ATP terukur siap diinjeksikan ke prompt.
                    </div>
                    {currQuery.data.project_context.prota_summary && (
                      <div className="text-[11px] text-[var(--muted)]">• {currQuery.data.project_context.prota_summary}</div>
                    )}
                    {currQuery.data.project_context.promes_summary && (
                      <div className="text-[11px] text-[var(--muted)]">• {currQuery.data.project_context.promes_summary}</div>
                    )}
                  </div>
                )}
              </div>
            </Card>

            <Card>
              <CardHeader>3. Spesifikasi Materi &amp; Mode Eksekusi</CardHeader>
              <div className="space-y-3 p-4">
                <label className="block text-xs font-semibold">
                  Topik / Materi Pokok Pembelajaran *
                  <Input
                    className="mt-1"
                    value={topic}
                    onChange={(e) => setTopic(e.target.value)}
                    placeholder="Contoh: Hukum Newton II pada Gerak Benda di Bidang Miring"
                  />
                </label>
                <div className="grid gap-3 sm:grid-cols-2">
                  <label className="block text-xs font-semibold">
                    Target Jumlah Slide / Durasi / Kata
                    <Input
                      className="mt-1"
                      value={targetLength}
                      onChange={(e) => setTargetLength(e.target.value)}
                      placeholder="Mis: 10 slide Canva / Video 3 menit"
                    />
                  </label>
                  <label className="block text-xs font-semibold">
                    Profil Siswa (Opsional)
                    <Input
                      className="mt-1"
                      value={studentProfile}
                      onChange={(e) => setStudentProfile(e.target.value)}
                      placeholder="Mis: Siswa visual, butuh analogi nyata"
                    />
                  </label>
                </div>
                <label className="block text-xs font-semibold">
                  Tujuan Khusus / Catatan Tambahan Guru (Opsional)
                  <Textarea
                    rows={2}
                    className="mt-1"
                    value={objective}
                    onChange={(e) => setObjective(e.target.value)}
                    placeholder="Mis: Sertakan 1 eksperimen sederhana dengan alat di kelas dan 3 soal kuis cepat di akhir..."
                  />
                </label>
                <label className="block text-xs font-semibold">
                  Batasan Tambahan (Opsional)
                  <Input
                    className="mt-1"
                    value={constraints}
                    onChange={(e) => setConstraints(e.target.value)}
                    placeholder="Mis: Hindari rumus kalkulus lanjut, gunakan satuan SI"
                  />
                </label>

                <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
                  <div className="text-xs font-bold">Mode Penyusunan Prompt &amp; Kredit</div>
                  <div className="grid grid-cols-2 gap-2">
                    <button
                      type="button"
                      onClick={() => setExecMode('template')}
                      className={`cursor-pointer rounded-lg border p-2 text-left text-xs ${
                        execMode === 'template' ? 'border-teal-500 bg-teal-500/10 font-bold' : 'border-[var(--border)]'
                      }`}
                    >
                      <div>Arsitek Terstruktur</div>
                      <div className="text-[10px] text-emerald-600 dark:text-emerald-400">0 Kredit • Instan</div>
                    </button>
                    <button
                      type="button"
                      onClick={() => setExecMode('ai')}
                      className={`cursor-pointer rounded-lg border p-2 text-left text-xs ${
                        execMode === 'ai' ? 'border-teal-500 bg-teal-500/10 font-bold' : 'border-[var(--border)]'
                      }`}
                    >
                      <div>AI Deep Architect</div>
                      <div className="text-[10px] text-sky-600 dark:text-sky-400">1 Kredit • Generate + Skor</div>
                    </button>
                  </div>
                </div>

                <Button
                  className="w-full"
                  disabled={generateMut.isPending || !topic.trim()}
                  onClick={() => generateMut.mutate()}
                >
                  <Sparkles size={15} />
                  {generateMut.isPending ? 'Menyusun & Mengevaluasi Prompt...' : `Hasilkan Prompt ${activePlatform?.short_name ?? ''} Sekarang`}
                </Button>
              </div>
            </Card>
          </div>

          {/* RIGHT: Generated Prompt, Rubric 100 & Version Optimizer */}
          <div className="space-y-4 lg:col-span-7">
            {!result ? (
              <Card className="p-8">
                <EmptyState
                  title="Siap Merancang Prompt Bahan Ajar Berkualitas Tinggi"
                  description="Pilih platform tujuan (Canva, CapCut, Omni/LLM, PPT, atau Visual Edu), tautkan konteks CP/TP/ATP guru di sebelah kiri, lalu klik Hasilkan Prompt."
                />
              </Card>
            ) : (
              <>
                <Card>
                  <CardHeader className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                      <span>Prompt Siap Tempel ({activePlatform?.short_name})</span>
                      <Badge tone="info">v{result.version_number}</Badge>
                      <Badge tone={result.credits_used > 0 ? 'warning' : 'success'}>
                        {result.credits_used} Kredit
                      </Badge>
                    </div>
                    <div className="flex flex-wrap gap-1.5">
                      <Button size="sm" onClick={() => void copyPrompt(editablePrompt)}>
                        {copied ? <Check size={13} /> : <ClipboardCopy size={13} />}
                        {copied ? 'Tersalin!' : `Salin ke ${activePlatform?.short_name}`}
                      </Button>
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => downloadPrompt(editablePrompt, `prompt-${platformCode}-v${result.version_number}.md`)}
                      >
                        <Download size={13} /> Unduh .md
                      </Button>
                      {result.prompt_id > 0 && (
                        <Button
                          size="sm"
                          variant="outline"
                          disabled={requestApprovalMut.isPending}
                          onClick={() => requestApprovalMut.mutate(result.prompt_id)}
                        >
                          <Send size={13} /> Ajukan Blueprint Sekolah
                        </Button>
                      )}
                    </div>
                  </CardHeader>
                  <div className="space-y-3 p-4">
                    <div className="flex flex-wrap gap-1.5">
                      <Button size="sm" variant={outputView === 'platform' ? 'primary' : 'outline'} onClick={() => setOutputView('platform')}>
                        Format {activePlatform?.short_name} (Siap Tempel)
                      </Button>
                      <Button size="sm" variant={outputView === 'master' ? 'primary' : 'outline'} onClick={() => setOutputView('master')}>
                        9 Komponen Arsitektur
                      </Button>
                      {result.previous_platform_prompt && (
                        <Button size="sm" variant={outputView === 'diff' ? 'primary' : 'outline'} onClick={() => setOutputView('diff')}>
                          Bandingkan v{result.previous_version} → v{result.version_number}
                        </Button>
                      )}
                    </div>

                    {outputView === 'platform' && (
                      <div className="space-y-2">
                        <Textarea
                          rows={13}
                          value={editablePrompt}
                          onChange={(e) => setEditablePrompt(e.target.value)}
                          className="font-mono text-xs leading-relaxed"
                        />
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <span className="text-[11px] text-[var(--muted)]">
                            Anda dapat menyunting teks di atas lalu mengevaluasi ulang skornya secara gratis (0 kredit).
                          </span>
                          <Button size="sm" variant="outline" disabled={reEvalMut.isPending} onClick={() => reEvalMut.mutate()}>
                            <RefreshCw size={12} /> Evaluasi Ulang Draf (0 Kredit)
                          </Button>
                        </div>
                      </div>
                    )}

                    {outputView === 'master' && (
                      <div className="grid gap-2.5">
                        {Object.entries(SECTION_LABELS).map(([key, label]) => (
                          <div key={key} className="rounded-xl border border-[var(--border)] p-3 text-xs">
                            <div className="font-bold text-teal-700 dark:text-teal-300">{label}</div>
                            <div className="mt-1 whitespace-pre-wrap text-[var(--muted)]">{result.sections[key] || '-'}</div>
                          </div>
                        ))}
                      </div>
                    )}

                    {outputView === 'diff' && result.previous_platform_prompt && (
                      <div className="grid gap-3 sm:grid-cols-2">
                        <div className="rounded-xl border border-[var(--border)] p-3">
                          <div className="mb-1.5 text-xs font-bold text-[var(--muted)]">
                            Versi Sebelumnya (v{result.previous_version} • Skor {result.previous_score})
                          </div>
                          <pre className="max-h-72 overflow-auto whitespace-pre-wrap text-[11px]">{result.previous_platform_prompt}</pre>
                        </div>
                        <div className="rounded-xl border border-teal-500/40 bg-teal-500/5 p-3">
                          <div className="mb-1.5 text-xs font-bold text-teal-700 dark:text-teal-300">
                            Versi Terbaru (v{result.version_number} • Skor {result.evaluation.total_score})
                          </div>
                          <pre className="max-h-72 overflow-auto whitespace-pre-wrap text-[11px]">{result.platform_prompt}</pre>
                        </div>
                      </div>
                    )}

                    {!!result.usage_guide?.length && (
                      <div className="rounded-xl border border-sky-500/30 bg-sky-500/5 p-3 text-xs">
                        <div className="font-bold text-sky-800 dark:text-sky-300">Cara Menggunakan di {activePlatform?.short_name}:</div>
                        <ol className="mt-1 list-decimal space-y-0.5 pl-4 text-[11px] text-[var(--muted)]">
                          {result.usage_guide.map((step, i) => <li key={i}>{step}</li>)}
                        </ol>
                      </div>
                    )}

                    {!!result.context_snapshot?.missing_fields?.length && (
                      <div className="rounded-xl border border-amber-500/35 bg-amber-500/10 p-3 text-xs">
                        <div className="flex items-center gap-1.5 font-bold text-amber-800 dark:text-amber-200">
                          <AlertTriangle size={14} /> Konteks Opsional yang Belum Tertaut (Tidak Dikarang Sistem):
                        </div>
                        <ul className="mt-1 list-disc pl-4 text-[11px] text-amber-900/90 dark:text-amber-200/90">
                          {result.context_snapshot.missing_fields.map((m, idx) => <li key={idx}>{m}</li>)}
                        </ul>
                      </div>
                    )}
                  </div>
                </Card>

                {/* Rubric 100 Evaluation & Optimizer */}
                <Card>
                  <CardHeader className="flex flex-wrap items-center justify-between gap-2">
                    <span className="flex items-center gap-2">
                      <BookOpenCheck size={16} /> Evaluasi Kualitas Prompt Pendidikan (Rubrik 100)
                    </span>
                    <div className="flex items-center gap-2">
                      <Badge tone={result.evaluation.passes_threshold ? 'success' : 'warning'}>
                        Skor {result.evaluation.total_score}/100 {result.evaluation.passes_threshold ? '• Siap Pakai (≥85)' : '• Dapat Ditingkatkan'}
                      </Badge>
                    </div>
                  </CardHeader>
                  <div className="space-y-4 p-4">
                    <div className="grid gap-2.5 sm:grid-cols-2">
                      {result.evaluation.criteria.map((c) => (
                        <div key={c.key} className="rounded-xl border border-[var(--border)] p-3 text-xs">
                          <div className="flex items-center justify-between font-bold">
                            <span>{c.label}</span>
                            <span>{c.score}/{c.weight}</span>
                          </div>
                          <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-black/10 dark:bg-white/10">
                            <div
                              className="h-full rounded-full bg-teal-nos"
                              style={{ width: `${Math.min(100, Math.round((c.score / Math.max(1, c.weight)) * 100))}%` }}
                            />
                          </div>
                          <p className="mt-1.5 text-[11px] text-[var(--muted)]">{c.reason}</p>
                        </div>
                      ))}
                    </div>

                    {!!result.evaluation.recommendations.length && (
                      <div className="rounded-xl border border-[var(--border)] p-3 text-xs">
                        <div className="font-bold">Rekomendasi Peningkatan Skor:</div>
                        <ul className="mt-1 list-disc pl-4 text-[11px] text-[var(--muted)]">
                          {result.evaluation.recommendations.map((r, i) => <li key={i}>{r}</li>)}
                        </ul>
                      </div>
                    )}

                    {result.prompt_id > 0 && (
                      <div className="rounded-xl border border-teal-500/30 bg-teal-500/5 p-3 space-y-2">
                        <div className="text-xs font-bold">Optimasi Berversi (Tanpa Menimpa Versi Sebelumnya)</div>
                        <Input
                          value={optFeedback}
                          onChange={(e) => setOptFeedback(e.target.value)}
                          placeholder="Catatan revisi guru (opsional), mis: tambahkan rubrik diskusi kelompok..."
                        />
                        <div className="flex flex-wrap gap-2">
                          <Button size="sm" disabled={optimizeMut.isPending} onClick={() => optimizeMut.mutate('ai')}>
                            <Sparkles size={13} /> Optimasi Ulang AI (1 Kredit)
                          </Button>
                          <Button size="sm" variant="outline" disabled={optimizeMut.isPending} onClick={() => optimizeMut.mutate('template')}>
                            <Layers size={13} /> Perkaya Struktur Lokal (0 Kredit)
                          </Button>
                        </div>
                      </div>
                    )}

                    <p className="text-[11px] italic text-[var(--muted)]">{result.evaluation.disclaimer}</p>
                  </div>
                </Card>
              </>
            )}
          </div>
        </div>
      )}

      {subView === 'library' && (
        <Card>
          <CardHeader className="flex flex-wrap items-center justify-between gap-2">
            <span>Pustaka Prompt Bahan Ajar &amp; Riwayat Versi</span>
            <div className="flex flex-wrap items-center gap-2">
              {boot.can_manage && (
                <Select className="w-44" value={libScope} onChange={(e) => setLibScope(e.target.value as 'mine' | 'school')}>
                  <option value="mine">Prompt Saya</option>
                  <option value="school">Seluruh Guru Sekolah</option>
                </Select>
              )}
              <Select className="w-40" value={libPlatform} onChange={(e) => setLibPlatform(e.target.value)}>
                <option value="">Semua Platform</option>
                {boot.external_platforms.map((p) => <option key={p.code} value={p.code}>{p.short_name}</option>)}
              </Select>
              <Input
                className="w-52"
                value={libSearch}
                onChange={(e) => setLibSearch(e.target.value)}
                placeholder="Cari judul / bahan ajar..."
              />
            </div>
          </CardHeader>
          <div className="p-4">
            {libQuery.isLoading ? (
              <Skeleton className="h-40" />
            ) : !libQuery.data?.items.length ? (
              <EmptyState title="Belum Ada Prompt Tersimpan" description="Buat prompt baru di tab Perancang Prompt untuk menyimpannya otomatis ke pustaka Anda." />
            ) : (
              <div className="grid gap-3 md:grid-cols-2">
                {libQuery.data.items.map((item) => (
                  <div key={item.id} className="flex flex-col justify-between rounded-xl border border-[var(--border)] p-4 text-xs">
                    <div>
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <Badge tone="info">{item.target_platform.toUpperCase()}</Badge>
                        <div className="flex items-center gap-1.5">
                          <Badge tone={item.latest_score >= 85 ? 'success' : 'warning'}>Skor {item.latest_score}/100</Badge>
                          <Badge tone="neutral">v{item.current_version}</Badge>
                          {item.approval_status === 'approved' && <Badge tone="success">Blueprint Sekolah</Badge>}
                          {item.approval_status === 'pending' && <Badge tone="warning">Menunggu Review</Badge>}
                        </div>
                      </div>
                      <div className="mt-2 font-bold text-sm">{item.title}</div>
                      <div className="mt-1 text-[11px] text-[var(--muted)]">
                        {item.nama_mapel} • Fase {item.fase} (Kelas {item.tingkat}) • Oleh {item.author_name}
                      </div>
                    </div>
                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--border)] pt-3">
                      <div className="flex gap-1.5">
                        <Button size="sm" variant="outline" onClick={() => setDetailId(item.id)}>
                          <Eye size={13} /> Lihat &amp; Salin Versi
                        </Button>
                        {item.approval_status === 'none' && (
                          <Button size="sm" variant="outline" onClick={() => requestApprovalMut.mutate(item.id)}>
                            <Send size={13} /> Ajukan Blueprint
                          </Button>
                        )}
                      </div>
                      <Button size="sm" variant="danger" onClick={() => deleteMut.mutate(item.id)}>
                        <Trash2 size={13} />
                      </Button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </Card>
      )}

      {subView === 'approvals' && boot.can_manage && (
        <Card>
          <CardHeader>Antrean Human Approval — Publikasi Blueprint Standar Sekolah</CardHeader>
          <div className="p-4">
            {!libQuery.data?.approvals.length ? (
              <EmptyState title="Belum Ada Pengajuan Blueprint" description="Pengajuan prompt terbaik dari guru untuk dijadikan standar sekolah akan muncul di sini." />
            ) : (
              <div className="space-y-3">
                {libQuery.data.approvals.map((ap) => (
                  <div key={ap.id} className="rounded-xl border border-[var(--border)] p-4 text-xs">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <div>
                        <span className="font-bold text-sm">{ap.title}</span>
                        <div className="mt-0.5 text-[11px] text-[var(--muted)]">
                          Diajukan oleh {ap.requester_name} • Platform {ap.target_platform.toUpperCase()} • v{ap.version_number} • Skor {ap.latest_score}/100
                        </div>
                      </div>
                      <Badge tone={ap.status === 'approved' ? 'success' : ap.status === 'rejected' ? 'danger' : 'warning'}>
                        {ap.status.toUpperCase()}
                      </Badge>
                    </div>
                    {ap.status === 'pending' ? (
                      <div className="mt-3 flex flex-wrap items-center gap-2">
                        <Button size="sm" variant="outline" onClick={() => setDetailId(ap.prompt_id)}>
                          <Eye size={13} /> Periksa Isi
                        </Button>
                        <Input
                          className="max-w-xs"
                          placeholder="Catatan review Wakamad/Admin..."
                          value={reviewNotes[ap.id] ?? ''}
                          onChange={(e) => setReviewNotes((prev) => ({ ...prev, [ap.id]: e.target.value }))}
                        />
                        <Button
                          size="sm"
                          variant="success"
                          disabled={reviewMut.isPending}
                          onClick={() => reviewMut.mutate({ approval_id: ap.id, decision: 'approved', review_note: reviewNotes[ap.id] ?? '' })}
                        >
                          <CheckCircle2 size={13} /> Setujui &amp; Terbitkan
                        </Button>
                        <Button
                          size="sm"
                          variant="danger"
                          disabled={reviewMut.isPending}
                          onClick={() => reviewMut.mutate({ approval_id: ap.id, decision: 'rejected', review_note: reviewNotes[ap.id] ?? '' })}
                        >
                          Tolak
                        </Button>
                      </div>
                    ) : (
                      ap.review_note && <p className="mt-2 text-[11px] text-[var(--muted)]">Catatan Reviewer: {ap.review_note}</p>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        </Card>
      )}

      {/* Version History Dialog */}
      <Dialog
        open={detailId !== null}
        onClose={() => setDetailId(null)}
        title={detailQuery.data ? `Riwayat Versi: ${detailQuery.data.item.title}` : 'Memuat Detail Prompt...'}
        wide
      >
        {detailQuery.isLoading || !detailQuery.data ? (
          <Skeleton className="h-48" />
        ) : (
          <div className="space-y-4">
            {detailQuery.data.versions.map((ver) => (
              <div key={ver.version_number} className="rounded-xl border border-[var(--border)] p-4 space-y-2 text-xs">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2 font-bold">
                    <span>Versi {ver.version_number}</span>
                    <Badge tone="info">{ver.generation_mode.toUpperCase()}</Badge>
                    {ver.evaluation && (
                      <Badge tone={ver.evaluation.passes_threshold ? 'success' : 'warning'}>
                        Skor {ver.evaluation.total_score}/100
                      </Badge>
                    )}
                  </div>
                  <div className="flex gap-1.5">
                    <Button size="sm" onClick={() => void copyPrompt(ver.platform_prompt)}>
                      <ClipboardCopy size={12} /> Salin Prompt v{ver.version_number}
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => {
                        if (!detailQuery.data) return
                        setPlatformCode(detailQuery.data.item.target_platform)
                        setResult({
                          prompt_id: detailQuery.data.item.id,
                          version_number: ver.version_number,
                          generation_mode: ver.generation_mode,
                          credits_used: ver.credits_used,
                          sections: ver.sections,
                          compiled_prompt: ver.compiled_prompt,
                          platform_prompt: ver.platform_prompt,
                          context_snapshot: detailQuery.data.item.context_snapshot,
                          usage_guide: detailQuery.data.usage_guide,
                          evaluation: ver.evaluation ?? {
                            total_score: detailQuery.data.item.latest_score,
                            max_score: 100,
                            provisional_threshold: 85,
                            passes_threshold: detailQuery.data.item.latest_score >= 85,
                            disclaimer: '',
                            criteria: [],
                            findings: [],
                            recommendations: [],
                          },
                        })
                        setEditablePrompt(ver.platform_prompt)
                        setDetailId(null)
                        setSubView('builder')
                      }}
                    >
                      Buka di Editor
                    </Button>
                  </div>
                </div>
                {ver.change_summary && <div className="text-[11px] text-[var(--muted)]">{ver.change_summary} • {ver.created_at}</div>}
                <pre className="max-h-56 overflow-auto rounded-lg border border-[var(--border)] bg-black/[0.02] p-3 whitespace-pre-wrap font-mono text-[11px] dark:bg-white/[0.02]">
                  {ver.platform_prompt}
                </pre>
              </div>
            ))}
          </div>
        )}
      </Dialog>
    </div>
  )
}
