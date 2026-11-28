import { useEffect, useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import {
  Sparkles, Layers, Presentation, Image as ImageIcon, FolderOpen, Plus,
  RefreshCw, ShieldCheck, Play, Trash2, Download, Archive, Send, CheckCircle2,
  FileText, Zap, Table2, Calculator, BookOpen, ExternalLink, Search,
} from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, CardHeader, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import {
  CreateProyekSchema, GenerateSlideSchema, GenerateGambarSchema,
  type AiProyekItem, type AiStudioOverview, type CpOption,
  type CreateProyekForm, type GenerateSlideForm, type GenerateGambarForm,
} from './types'

type StudioTab = 'proyek' | 'slide' | 'gambar' | 'media'

const tahapBadge = (t: AiProyekItem['status_tahap']) => {
  switch (t) {
    case 'complete': return { tone: 'success' as const, label: 'Paket Lengkap Siap' }
    case 'modul_done': return { tone: 'info' as const, label: 'Modul Ajar Siap (.docx)' }
    case 'prota_done': return { tone: 'info' as const, label: 'Prota & Promes Siap' }
    case 'tp_done': return { tone: 'warning' as const, label: 'TP & ATP Siap' }
    default: return { tone: 'neutral' as const, label: 'Draft Proyek' }
  }
}

export default function AiStudioPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [tab, setTab] = useState<StudioTab>('proyek')
  const [createOpen, setCreateOpen] = useState(false)
  const [activeProyek, setActiveProyek] = useState<AiProyekItem | null>(null)
  const [notice, setNotice] = useState<{ tone: 'success' | 'error'; text: string } | null>(null)

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['ai-studio-overview'],
    queryFn: async () => (await apiFetch<AiStudioOverview>('/ai-studio/overview')).data,
  })

  const notify = (tone: 'success' | 'error', text: string) => {
    setNotice({ tone, text })
    window.setTimeout(() => setNotice((curr) => (curr?.text === text ? null : curr)), 6000)
  }

  const deleteProyekMut = useMutation({
    mutationFn: (id: number) => apiFetch('/ai-studio/proyek/delete', { method: 'POST', body: { id } }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['ai-studio-overview'] })
      notify('success', res.message || 'Proyek dihapus.')
    },
    onError: (e: unknown) => notify('error', (e as Error).message),
  })

  if (isLoading) {
    return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  }
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat Studio AI Guru</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const s = data.stats
  const tabs: { id: StudioTab; label: string; icon: React.ReactNode; count?: number }[] = [
    { id: 'proyek', label: 'Proyek Estafet', icon: <Layers size={15} />, count: data.proyek_list.length },
    { id: 'slide', label: 'Slide PPTX', icon: <Presentation size={15} />, count: s.total_slide },
    { id: 'gambar', label: 'Visual SVG', icon: <ImageIcon size={15} />, count: s.total_gambar },
    { id: 'media', label: 'Pustaka Media', icon: <FolderOpen size={15} />, count: data.media_list.length },
  ]

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-wrap items-start gap-3">
        <div>
          <div className="flex items-center gap-2">
            <h1 className="text-xl font-extrabold flex items-center gap-2">
              <Sparkles size={20} className="text-teal-nos" /> Studio AI Guru & Media Ajar
            </h1>
            <Badge tone={data.ai_provider.configured ? 'success' : 'warning'}>
              {data.ai_provider.label} ({data.ai_provider.configured ? 'Aktif' : 'Fallback Lokal'})
            </Badge>
          </div>
          <p className="text-sm text-[var(--muted)]">
            Generator Media Digital & Alur Estafet Perangkat Ajar • {boot.school.nama}
          </p>
        </div>
        <div className="ml-auto flex flex-wrap items-center gap-2">
          <a href="/aistudio" className="rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold inline-flex items-center gap-1">
            Tampilan Klasik <ExternalLink size={12} />
          </a>
          <Button size="sm" variant="outline" onClick={() => refetch()} disabled={isFetching}>
            <RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus size={14} /> Proyek Estafet Baru
          </Button>
        </div>
      </div>

      {/* Regulation Guardrail Banner */}
      <div className="rounded-xl border border-teal-500/30 bg-teal-500/5 px-4 py-3 text-xs flex flex-wrap items-center gap-2">
        <ShieldCheck size={16} className="text-teal-nos shrink-0" />
        <span className="font-semibold">Guardrail Regulasi 2025/2026 Aktif:</span>
        <Badge tone="info">BSKAP No. 046/H/KR/2025</Badge>
        <Badge tone="success">8 Dimensi Profil Lulusan (8DPL)</Badge>
        <Badge tone="neutral">Deep Learning (Mindful, Meaningful, Joyful)</Badge>
      </div>

      {notice && (
        <div
          role="status"
          className={
            notice.tone === 'success'
              ? 'rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2.5 text-sm font-medium text-emerald-700 dark:text-emerald-300'
              : 'rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-2.5 text-sm font-medium text-red-700 dark:text-red-300'
          }
        >
          {notice.text}
        </div>
      )}

      {/* KPI Cards */}
      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Proyek Ajar Aktif</div>
          <div className="mt-1 text-2xl font-extrabold">{s.total_proyek}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">{s.proyek_lengkap} paket lengkap siap</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Slide Presentasi (PPTX)</div>
          <div className="mt-1 text-2xl font-extrabold">{s.total_slide}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Format 16:9 OpenXML asli</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Visual & LKPD Digital</div>
          <div className="mt-1 text-2xl font-extrabold">{s.total_gambar + s.total_modul}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">{s.total_gambar} SVG • {s.total_modul} LKPD (.docx)</div>
        </Card>
        <Card className="p-4">
          <div className="text-xs font-semibold text-[var(--muted)]">Terbit ke E-Learning</div>
          <div className="mt-1 text-2xl font-extrabold">{s.total_terbit}</div>
          <div className="mt-0.5 text-xs text-[var(--muted)]">Dari total {s.total_media} aset media</div>
        </Card>
      </div>

      {/* Sub-navigation Tabs */}
      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        {tabs.map((t) => (
          <Button
            key={t.id}
            size="sm"
            variant={tab === t.id ? 'primary' : 'outline'}
            onClick={() => setTab(t.id)}
          >
            {t.icon} {t.label} {t.count !== undefined ? `(${t.count})` : ''}
          </Button>
        ))}
      </div>

      {/* Tab Content */}
      {tab === 'proyek' && (
        <Card>
          <CardHeader className="flex items-center justify-between">
            <span>Daftar Proyek Estafet Pembelajaran (CP → TP/ATP → Prota/Promes → Modul → LKPD → CBT)</span>
            <Button size="sm" onClick={() => setCreateOpen(true)}><Plus size={13} /> Buat Baru</Button>
          </CardHeader>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="text-left text-xs text-[var(--muted)]">
                <tr className="border-b border-[var(--border)]">
                  <th className="px-4 py-2.5">Judul Proyek</th>
                  <th className="px-4 py-2.5">Mapel & Sasaran</th>
                  <th className="px-4 py-2.5">Tahap Estafet</th>
                  <th className="px-4 py-2.5 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody>
                {data.proyek_list.length === 0 ? (
                  <tr>
                    <td colSpan={4} className="py-10 text-center text-[var(--muted)]">
                      Belum ada proyek pembelajaran. Klik <strong>Proyek Estafet Baru</strong> untuk memulai.
                    </td>
                  </tr>
                ) : data.proyek_list.map((p) => {
                  const b = tahapBadge(p.status_tahap)
                  return (
                    <tr key={p.id} className="border-t border-[var(--border)]">
                      <td className="px-4 py-3">
                        <div className="font-bold">{p.judul_proyek}</div>
                        <div className="text-xs text-[var(--muted)]">ID #{p.id}</div>
                      </td>
                      <td className="px-4 py-3">
                        <div className="flex flex-wrap gap-1">
                          <Badge tone="neutral">{p.nama_mapel || 'Umum'}</Badge>
                          <Badge tone="info">Fase {p.fase} (Kelas {p.tingkat})</Badge>
                        </div>
                      </td>
                      <td className="px-4 py-3"><Badge tone={b.tone}>{b.label}</Badge></td>
                      <td className="px-4 py-3 text-right">
                        <div className="inline-flex flex-wrap justify-end gap-1.5">
                          <Button size="sm" variant="primary" onClick={() => setActiveProyek(p)}>
                            <Play size={12} /> Buka Alur
                          </Button>
                          {(p.status_tahap === 'complete' || p.status_tahap === 'modul_done') && (
                            <a
                              href={`/aistudio/export_bundle?id_proyek=${p.id}`}
                              className="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
                            >
                              <Archive size={12} /> ZIP
                            </a>
                          )}
                          <Button
                            size="sm"
                            variant="outline"
                            disabled={deleteProyekMut.isPending}
                            onClick={() => deleteProyekMut.mutate(p.id)}
                            aria-label={`Hapus proyek ${p.judul_proyek}`}
                          >
                            <Trash2 size={12} className="text-red-500" />
                          </Button>
                        </div>
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      {tab === 'slide' && (
        <SlideGeneratorPanel
          mapelList={data.mapel_list}
          mediaList={data.media_list.filter((m) => m.jenis_media === 'slide_pptx')}
          onSuccess={(msg) => {
            qc.invalidateQueries({ queryKey: ['ai-studio-overview'] })
            notify('success', msg)
          }}
        />
      )}

      {tab === 'gambar' && (
        <VisualGeneratorPanel
          mapelList={data.mapel_list}
          mediaList={data.media_list.filter((m) => m.jenis_media === 'gambar_diagram')}
          onSuccess={(msg) => {
            qc.invalidateQueries({ queryKey: ['ai-studio-overview'] })
            notify('success', msg)
          }}
        />
      )}

      {tab === 'media' && (
        <MediaLibraryPanel
          mediaList={data.media_list}
          onChanged={(msg) => {
            qc.invalidateQueries({ queryKey: ['ai-studio-overview'] })
            notify('success', msg)
          }}
          onError={(msg) => notify('error', msg)}
        />
      )}

      {/* Modals */}
      <CreateProyekDialog
        open={createOpen}
        onClose={() => setCreateOpen(false)}
        mapelList={data.mapel_list}
        onCreated={(created) => {
          qc.invalidateQueries({ queryKey: ['ai-studio-overview'] })
          setCreateOpen(false)
          notify('success', `Proyek "${created.judul_proyek}" berhasil dibuat!`)
          setActiveProyek(created)
        }}
      />

      <WorkflowStepperDialog
        proyek={activeProyek}
        onClose={() => setActiveProyek(null)}
        onUpdated={(msg) => {
          qc.invalidateQueries({ queryKey: ['ai-studio-overview'] })
          notify('success', msg)
        }}
      />
    </div>
  )
}

/* ======================== Create Proyek Dialog ======================== */
function CreateProyekDialog({
  open, onClose, mapelList, onCreated,
}: {
  open: boolean
  onClose: () => void
  mapelList: AiStudioOverview['mapel_list']
  onCreated: (p: AiProyekItem) => void
}) {
  const defaultMapel = mapelList[0]?.id_mapel ?? 1
  const { register, handleSubmit, watch, reset, formState: { errors } } = useForm<CreateProyekForm>({
    resolver: zodResolver(CreateProyekSchema),
    defaultValues: { judul_proyek: '', id_mapel: defaultMapel, fase: 'E', tingkat: 'X', id_cp: '' },
  })
  const watchMapel = watch('id_mapel')
  const watchFase = watch('fase')
  const [cpList, setCpList] = useState<CpOption[]>([])

  useEffect(() => {
    if (!open || !watchMapel) return
    let alive = true
    apiFetch<CpOption[]>(`/ai-studio/cp?id_mapel=${watchMapel}&fase=${watchFase}`)
      .then((res) => { if (alive) setCpList(res.data || []) })
      .catch(() => { if (alive) setCpList([]) })
    return () => { alive = false }
  }, [open, watchMapel, watchFase])

  const mut = useMutation({
    mutationFn: (v: CreateProyekForm) => apiFetch<AiProyekItem>('/ai-studio/proyek', { method: 'POST', body: v }),
    onSuccess: (res) => { reset(); onCreated(res.data) },
  })

  return (
    <Dialog open={open} onClose={onClose} title="Buat Proyek Estafet Ajar Baru">
      <form onSubmit={handleSubmit((v) => mut.mutate(v))} className="space-y-3">
        {mut.isError && (
          <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-2 text-xs text-red-700 dark:bg-red-950 dark:text-red-300">
            {(mut.error as Error).message}
          </div>
        )}
        <div>
          <label className="text-xs font-bold">Judul Proyek Pembelajaran</label>
          <Input {...register('judul_proyek')} placeholder="Contoh: Ekosistem & Perubahan Iklim Fase E" />
          {errors.judul_proyek && <p className="text-xs text-red-600">{errors.judul_proyek.message}</p>}
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
          <div>
            <label className="text-xs font-bold">Mata Pelajaran</label>
            <select {...register('id_mapel')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
              {mapelList.map((m) => <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel}</option>)}
            </select>
          </div>
          <div>
            <label className="text-xs font-bold">Fase</label>
            <select {...register('fase')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
              {['A', 'B', 'C', 'D', 'E', 'F'].map((f) => <option key={f} value={f}>Fase {f}</option>)}
            </select>
          </div>
          <div>
            <label className="text-xs font-bold">Kelas / Tingkat</label>
            <select {...register('tingkat')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
              {['VII', 'VIII', 'IX', 'X', 'XI', 'XII'].map((t) => <option key={t} value={t}>Kelas {t}</option>)}
            </select>
          </div>
        </div>
        <div>
          <label className="text-xs font-bold">Capaian Pembelajaran (CP) Resmi BSKAP 046/2025</label>
          <select {...register('id_cp')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
            <option value="">-- Gunakan Rumusan Standar Nasional --</option>
            {cpList.map((cp) => (
              <option key={cp.id} value={String(cp.id)}>[{cp.sumber_regulasi}] {cp.elemen}</option>
            ))}
          </select>
        </div>
        <div className="flex justify-end gap-2 pt-1">
          <Button type="button" variant="outline" onClick={onClose}>Batal</Button>
          <Button type="submit" disabled={mut.isPending}>{mut.isPending ? 'Menyimpan…' : 'Buat Proyek & Mulai'}</Button>
        </div>
      </form>
    </Dialog>
  )
}

/* ======================== 6-Step Cascading Workflow Modal ======================== */
function WorkflowStepperDialog({
  proyek, onClose, onUpdated,
}: {
  proyek: AiProyekItem | null
  onClose: () => void
  onUpdated: (msg: string) => void
}) {
  const [outputLog, setOutputLog] = useState<{ title: string; summary: string; downloadUrl?: string } | null>(null)
  const [busyStep, setBusyStep] = useState<string | null>(null)
  const [errMsg, setErrMsg] = useState<string | null>(null)

  useEffect(() => {
    setOutputLog(null)
    setErrMsg(null)
  }, [proyek?.id])

  const runStep = async (stepKey: string, endpoint: string, title: string) => {
    if (!proyek) return
    setBusyStep(stepKey)
    setErrMsg(null)
    try {
      const res = await apiFetch<Record<string, unknown>>(endpoint, {
        method: 'POST',
        body: { id_proyek: proyek.id },
      })
      const d = res.data || {}
      setOutputLog({
        title,
        summary: res.message,
        downloadUrl: typeof d.file_url === 'string' ? d.file_url : undefined,
      })
      onUpdated(res.message)
    } catch (e: unknown) {
      setErrMsg(e instanceof ApiError ? e.message : (e as Error).message)
    } finally {
      setBusyStep(null)
    }
  }

  const steps = [
    { key: 'tp', num: 'Tahap 1', title: 'Rumuskan TP & ATP', desc: 'Dekonstruksi CP ke KKO Bloom + 8DPL', endpoint: '/ai-studio/proyek/derive-tp', icon: <BookOpen size={14} /> },
    { key: 'prota', num: 'Tahap 2', title: 'Prota & Promes', desc: 'Kalkulasi pekan efektif & alokasi JP', endpoint: '/ai-studio/proyek/prota-promes', icon: <Calculator size={14} /> },
    { key: 'modul', num: 'Tahap 3', title: 'Modul Ajar (.docx)', desc: 'Format Deep Learning + KKTP', endpoint: '/ai-studio/proyek/modul-ajar', icon: <FileText size={14} /> },
    { key: 'lkpd', num: 'Tahap 4', title: 'LKPD Siswa (.docx)', desc: 'Aktivitas kontekstual & rubrik', endpoint: '/ai-studio/proyek/lkpd', icon: <FileText size={14} /> },
    { key: 'kisi', num: 'Tahap 5', title: 'Kisi-Kisi HOTS', desc: 'Matriks indikator L1/L2/L3', endpoint: '/ai-studio/proyek/kisi-kisi', icon: <Table2 size={14} /> },
    { key: 'cbt', num: 'Tahap 6', title: 'Injeksi Bank Soal CBT', desc: 'Suntik langsung ke cbt_soal NOS', endpoint: '/ai-studio/proyek/inject-cbt', icon: <Zap size={14} /> },
  ]

  return (
    <Dialog open={!!proyek} onClose={onClose} title={`Alur Estafet: ${proyek?.judul_proyek ?? ''}`}>
      <div className="space-y-4">
        {errMsg && (
          <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-2 text-xs text-red-700 dark:bg-red-950 dark:text-red-300">
            {errMsg}
          </div>
        )}
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
          {steps.map((st) => (
            <div key={st.key} className="rounded-lg border border-[var(--border)] p-3 flex flex-col justify-between gap-2">
              <div>
                <Badge tone="info">{st.num}</Badge>
                <div className="mt-1 font-bold text-sm">{st.title}</div>
                <div className="text-xs text-[var(--muted)]">{st.desc}</div>
              </div>
              <Button
                size="sm"
                variant={st.key === 'cbt' ? 'success' : 'primary'}
                disabled={busyStep !== null}
                onClick={() => runStep(st.key, st.endpoint, st.title)}
              >
                {st.icon} {busyStep === st.key ? 'Memproses…' : 'Jalankan'}
              </Button>
            </div>
          ))}
        </div>

        {outputLog && (
          <div className="rounded-lg border border-emerald-500/40 bg-emerald-500/10 p-3 text-xs space-y-2">
            <div className="font-bold text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5">
              <CheckCircle2 size={14} /> {outputLog.title} Selesai
            </div>
            <div>{outputLog.summary}</div>
            {outputLog.downloadUrl && (
              <a
                href={outputLog.downloadUrl}
                download
                className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
              >
                <Download size={13} /> Unduh Berkas (.docx)
              </a>
            )}
          </div>
        )}

        <div className="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[var(--border)]">
          {proyek && (
            <a
              href={`/aistudio/export_bundle?id_proyek=${proyek.id}`}
              className="inline-flex items-center gap-1.5 rounded-lg bg-teal-nos px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-nos"
            >
              <Archive size={13} /> Unduh Paket Supervisi (.ZIP)
            </a>
          )}
          <Button size="sm" variant="outline" onClick={onClose}>Tutup</Button>
        </div>
      </div>
    </Dialog>
  )
}

/* ======================== Slide PPTX Generator ======================== */
function SlideGeneratorPanel({
  mapelList, mediaList, onSuccess,
}: {
  mapelList: AiStudioOverview['mapel_list']
  mediaList: AiStudioOverview['media_list']
  onSuccess: (msg: string) => void
}) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<GenerateSlideForm>({
    resolver: zodResolver(GenerateSlideSchema),
    defaultValues: { topik: '', id_mapel: mapelList[0]?.id_mapel ?? 1, fase: 'E', durasi: '2 JP (90 Menit)', gaya: 'modern_emerald' },
  })
  const [lastSlide, setLastSlide] = useState<{ file_name: string; file_url: string; slide_count: number } | null>(null)

  const mut = useMutation({
    mutationFn: (v: GenerateSlideForm) => apiFetch<{ file_name: string; file_url: string; slide_count: number }>('/ai-studio/slide', { method: 'POST', body: v }),
    onSuccess: (res) => {
      setLastSlide(res.data)
      reset({ topik: '', id_mapel: mapelList[0]?.id_mapel ?? 1, fase: 'E', durasi: '2 JP (90 Menit)', gaya: 'modern_emerald' })
      onSuccess(res.message)
    },
  })

  return (
    <div className="grid gap-4 lg:grid-cols-5">
      <Card className="lg:col-span-2">
        <CardHeader>Generator Presentasi PowerPoint (PPTX 16:9)</CardHeader>
        <form onSubmit={handleSubmit((v) => mut.mutate(v))} className="p-4 space-y-3">
          {mut.isError && <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-2 text-xs text-red-700">{(mut.error as Error).message}</div>}
          <div>
            <label className="text-xs font-bold">Topik / Judul Materi</label>
            <Input {...register('topik')} placeholder="Contoh: Algoritma Pencarian & Pengurutan Data" />
            {errors.topik && <p className="text-xs text-red-600">{errors.topik.message}</p>}
          </div>
          <div className="grid grid-cols-2 gap-2">
            <div>
              <label className="text-xs font-bold">Mata Pelajaran</label>
              <select {...register('id_mapel')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
                {mapelList.map((m) => <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel}</option>)}
              </select>
            </div>
            <div>
              <label className="text-xs font-bold">Fase</label>
              <select {...register('fase')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
                {['A', 'B', 'C', 'D', 'E', 'F'].map((f) => <option key={f} value={f}>Fase {f}</option>)}
              </select>
            </div>
          </div>
          <div>
            <label className="text-xs font-bold">Alokasi Durasi</label>
            <Input {...register('durasi')} />
          </div>
          <Button type="submit" className="w-full" disabled={mut.isPending}>
            <Presentation size={15} /> {mut.isPending ? 'Menyusun Presentasi PPTX…' : 'Generate Paket Slide (.pptx)'}
          </Button>
          {lastSlide && (
            <div className="rounded-lg border border-emerald-500/40 bg-emerald-500/10 p-3 text-xs space-y-2">
              <div className="font-bold text-emerald-700 dark:text-emerald-300">Slide Siap ({lastSlide.slide_count} halaman)!</div>
              <div className="truncate">{lastSlide.file_name}</div>
              <a href={lastSlide.file_url} download className="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 font-semibold text-white">
                <Download size={12} /> Unduh PPTX
              </a>
            </div>
          )}
        </form>
      </Card>

      <Card className="lg:col-span-3">
        <CardHeader>Riwayat Presentasi Slide ({mediaList.length})</CardHeader>
        <div className="divide-y divide-[var(--border)]">
          {mediaList.length === 0 && <div className="p-8 text-center text-sm text-[var(--muted)]">Belum ada slide presentasi yang dihasilkan.</div>}
          {mediaList.map((m) => (
            <div key={m.id} className="flex items-center justify-between gap-3 p-3.5">
              <div className="min-w-0">
                <div className="font-bold text-sm truncate">{m.judul_media}</div>
                <div className="text-xs text-[var(--muted)]">{(m.file_size / 1024).toFixed(1)} KB • {m.created_at}</div>
              </div>
              <a href={`/${m.file_path}`} download className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold hover:bg-black/5 dark:hover:bg-white/5">
                <Download size={12} /> Unduh
              </a>
            </div>
          ))}
        </div>
      </Card>
    </div>
  )
}

/* ======================== Visual SVG Generator ======================== */
function VisualGeneratorPanel({
  mapelList, mediaList, onSuccess,
}: {
  mapelList: AiStudioOverview['mapel_list']
  mediaList: AiStudioOverview['media_list']
  onSuccess: (msg: string) => void
}) {
  const { register, handleSubmit, reset, formState: { errors } } = useForm<GenerateGambarForm>({
    resolver: zodResolver(GenerateGambarSchema),
    defaultValues: { deskripsi: '', id_mapel: mapelList[0]?.id_mapel ?? 1, gaya: 'diagram_schematic', rasio: '16:9', target_kelas: 'sma' },
  })
  const [preview, setPreview] = useState<{ judul: string; image_url: string } | null>(null)

  const mut = useMutation({
    mutationFn: (v: GenerateGambarForm) => apiFetch<{ judul: string; image_url: string }>('/ai-studio/gambar', { method: 'POST', body: v }),
    onSuccess: (res) => {
      setPreview(res.data)
      reset({ deskripsi: '', id_mapel: mapelList[0]?.id_mapel ?? 1, gaya: 'diagram_schematic', rasio: '16:9', target_kelas: 'sma' })
      onSuccess(res.message)
    },
  })

  return (
    <div className="grid gap-4 lg:grid-cols-5">
      <Card className="lg:col-span-2">
        <CardHeader>Generator Visual & Diagram Vektor (SVG)</CardHeader>
        <form onSubmit={handleSubmit((v) => mut.mutate(v))} className="p-4 space-y-3">
          {mut.isError && <div role="alert" className="rounded-lg border border-red-300 bg-red-50 p-2 text-xs text-red-700">{(mut.error as Error).message}</div>}
          <div>
            <label className="text-xs font-bold">Deskripsi Konsep / Diagram</label>
            <Textarea rows={3} {...register('deskripsi')} placeholder="Contoh: Diagram Siklus Hidrologi & Presipitasi Alami" />
            {errors.deskripsi && <p className="text-xs text-red-600">{errors.deskripsi.message}</p>}
          </div>
          <div className="grid grid-cols-2 gap-2">
            <div>
              <label className="text-xs font-bold">Mata Pelajaran</label>
              <select {...register('id_mapel')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
                {mapelList.map((m) => <option key={m.id_mapel} value={m.id_mapel}>{m.nama_mapel}</option>)}
              </select>
            </div>
            <div>
              <label className="text-xs font-bold">Gaya Visual</label>
              <select {...register('gaya')} className="w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-2 text-sm">
                <option value="diagram_schematic">Diagram Skematik</option>
                <option value="infografis_modern">Infografis Modern</option>
                <option value="peta_konsep">Peta Konsep</option>
              </select>
            </div>
          </div>
          <Button type="submit" className="w-full" disabled={mut.isPending}>
            <ImageIcon size={15} /> {mut.isPending ? 'Menyintesis Visual SVG…' : 'Generate Visual Edukasi'}
          </Button>
        </form>
      </Card>

      <Card className="lg:col-span-3">
        <CardHeader>Pratinjau & Galeri Visual ({mediaList.length})</CardHeader>
        <div className="p-4 space-y-4">
          {preview && (
            <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
              <div className="flex items-center justify-between">
                <span className="font-bold text-sm">{preview.judul}</span>
                <a href={preview.image_url} download className="inline-flex items-center gap-1 rounded-lg bg-teal-nos px-2.5 py-1 text-xs font-semibold text-white">
                  <Download size={12} /> Unduh SVG
                </a>
              </div>
              <img src={preview.image_url} alt={preview.judul} className="w-full rounded-lg border border-[var(--border)]" />
            </div>
          )}
          <div className="grid gap-3 sm:grid-cols-2">
            {mediaList.map((m) => (
              <div key={m.id} className="rounded-lg border border-[var(--border)] p-2.5 space-y-2">
                <img src={`/${m.file_path}`} alt={m.judul_media} className="h-32 w-full object-contain rounded bg-black/5 dark:bg-white/5" />
                <div className="flex items-center justify-between gap-2">
                  <span className="text-xs font-bold truncate">{m.judul_media}</span>
                  <a href={`/${m.file_path}`} download className="text-xs font-semibold text-teal-nos shrink-0">Unduh</a>
                </div>
              </div>
            ))}
            {mediaList.length === 0 && !preview && (
              <div className="col-span-2 py-8 text-center text-sm text-[var(--muted)]">Belum ada visual edukasi yang dihasilkan.</div>
            )}
          </div>
        </div>
      </Card>
    </div>
  )
}

/* ======================== Pustaka Media Digital ======================== */
function MediaLibraryPanel({
  mediaList, onChanged, onError,
}: {
  mediaList: AiStudioOverview['media_list']
  onChanged: (msg: string) => void
  onError: (msg: string) => void
}) {
  const [jenis, setJenis] = useState<string>('semua')
  const [q, setQ] = useState('')

  const filtered = useMemo(() => mediaList.filter((m) => {
    if (jenis !== 'semua' && m.jenis_media !== jenis) return false
    if (q.trim() && !m.judul_media.toLowerCase().includes(q.toLowerCase())) return false
    return true
  }), [mediaList, jenis, q])

  const publishMut = useMutation({
    mutationFn: (m: { id: number; judul: string }) =>
      apiFetch('/ai-studio/media/publish', { method: 'POST', body: { id_media: m.id, judul_materi: m.judul } }),
    onSuccess: (res) => onChanged(res.message),
    onError: (e: unknown) => onError((e as Error).message),
  })

  const deleteMut = useMutation({
    mutationFn: (id: number) => apiFetch('/ai-studio/media/delete', { method: 'POST', body: { id_media: id } }),
    onSuccess: (res) => onChanged(res.message),
    onError: (e: unknown) => onError((e as Error).message),
  })

  return (
    <Card>
      <CardHeader className="flex flex-wrap items-center gap-2">
        <span>Pustaka Media Digital & Publikasi E-Learning</span>
        <div className="ml-auto flex flex-wrap gap-1">
          {([
            ['semua', 'Semua'],
            ['slide_pptx', 'Slide PPTX'],
            ['gambar_diagram', 'Visual SVG'],
            ['lkpd_docx', 'LKPD DOCX'],
          ] as const).map(([k, lbl]) => (
            <Button key={k} size="sm" variant={jenis === k ? 'primary' : 'outline'} onClick={() => setJenis(k)}>{lbl}</Button>
          ))}
        </div>
      </CardHeader>
      <div className="relative p-3">
        <Search size={14} className="absolute left-5 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
        <Input className="pl-8" placeholder="Cari judul media digital…" value={q} onChange={(e) => setQ(e.target.value)} />
      </div>
      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead className="text-left text-xs text-[var(--muted)]">
            <tr className="border-b border-[var(--border)]">
              <th className="px-4 py-2">Judul Media</th>
              <th className="px-4 py-2">Jenis</th>
              <th className="px-4 py-2">Status E-Learning</th>
              <th className="px-4 py-2 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            {filtered.length === 0 ? (
              <tr><td colSpan={4} className="py-8 text-center text-[var(--muted)]">Tidak ada media yang cocok.</td></tr>
            ) : filtered.map((m) => (
              <tr key={m.id} className="border-t border-[var(--border)]">
                <td className="px-4 py-2.5">
                  <div className="font-bold">{m.judul_media}</div>
                  <div className="text-xs text-[var(--muted)]">{(m.file_size / 1024).toFixed(1)} KB</div>
                </td>
                <td className="px-4 py-2.5"><Badge tone="neutral">{m.jenis_media.replace('_', ' ').toUpperCase()}</Badge></td>
                <td className="px-4 py-2.5">
                  {Number(m.terbit_ke_materi) === 1 ? <Badge tone="success">Terbit di E-Learning</Badge> : <Badge tone="neutral">Belum Terbit</Badge>}
                </td>
                <td className="px-4 py-2.5 text-right">
                  <div className="inline-flex items-center gap-1.5">
                    <a href={`/${m.file_path}`} download className="inline-flex items-center rounded-lg border border-[var(--border)] px-2 py-1 text-xs font-semibold">
                      <Download size={12} />
                    </a>
                    {Number(m.terbit_ke_materi) !== 1 && (
                      <Button
                        size="sm"
                        variant="success"
                        disabled={publishMut.isPending}
                        onClick={() => publishMut.mutate({ id: m.id, judul: m.judul_media })}
                      >
                        <Send size={12} /> Terbitkan
                      </Button>
                    )}
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={deleteMut.isPending}
                      onClick={() => deleteMut.mutate(m.id)}
                      aria-label={`Hapus media ${m.judul_media}`}
                    >
                      <Trash2 size={12} className="text-red-500" />
                    </Button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Card>
  )
}
