import { useMemo, useState, type FormEvent } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import {
  AlertTriangle, Archive, Award, Bot, CheckCircle2, ClipboardList, HeartHandshake,
  LockKeyhole, Pencil, Plus, RefreshCw, Search, Send, Shield, ShieldAlert,
  ShieldCheck, Siren,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Dialog, Input, Skeleton, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'
import { useToast } from '../../components/ui/Toast'

type JenisLayanan = 'bimbingan_karir_kuliah' | 'konseling_pribadi' | 'bimbingan_belajar' | 'konseling_sosial' | 'penjuruan_timteng_ptn' | 'pemanggilan_ortu'
type StatusKasus = 'dalam_proses' | 'tuntas_selesai' | 'alih_tangan_ahli' | 'pantau_lanjutan'
type Urgensi = 'rendah' | 'sedang' | 'tinggi_kritis'
type BadgeTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral'
type BidangPrestasi = 'keagamaan_tahfidz' | 'akademik_sains' | 'seni_sastra' | 'olahraga' | 'kepemimpinan_organisasi' | 'akhlak_teladan'
type BkTab = 'konseling' | 'prestasi' | 'kedisiplinan' | 'tppk' | 'sos' | 'ptk'

interface KonselingItem {
  id: number; id_siswa: number; id_guru_bk: number; tanggal_konseling: string
  jenis_layanan: JenisLayanan; topik_bahasan: string; gejala_masalah?: string | null
  analisis_latar_belakang?: string | null; tindakan_solusi?: string | null
  rencana_tindak_lanjut?: string | null; status_kasus: StatusKasus
  tingkat_urgensi: Urgensi; is_rahasia: number; nama_siswa: string | null
  nis: string | null; nama_guru_bk: string | null
}

interface PrestasiItem {
  id: number; id_siswa: number; id_kategori: number | null; nama_prestasi: string
  bidang: BidangPrestasi; tingkat: string; peringkat: string; poin_prestasi: number
  tanggal_perolehan: string; penyelenggara: string | null; catatan_apresiasi: string | null
  is_tampil_web: number; nama_siswa: string | null; nis: string | null
}

interface KategoriPrestasi {
  id: number; nama_kategori: string; tingkat: string; poin_penghargaan: number; keterangan: string | null
}

interface RekapSiswa {
  id_siswa: number; nama_siswa: string; nis: string; nama_kelas: string | null
  poin_pelanggaran: number; poin_prestasi: number; total_catatan: number; status_sanksi: string
}

interface BkOverview {
  period: { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
  stats: { total_konseling: number; total_tuntas: number; kasus_aktif: number; urgensi_tinggi: number; total_poin_pelanggaran: number; total_poin_prestasi: number }
  catatan_konseling: KonselingItem[]; prestasi_list: PrestasiItem[]; kategori_prestasi: KategoriPrestasi[]
  rekap_kedisiplinan: RekapSiswa[]; thresholds: { sp1: number; sp2: number; sp3: number }
  siswa_options: Array<{ id_siswa: number; nama: string; nis: string; nama_kelas: string | null }>
  guru_options: Array<{ id_guru: number; nama_guru: string }>
  permissions: { can_read_confidential: boolean; can_write: boolean; can_delete: boolean; ai_available: boolean }
}

interface TppkTicket {
  id: number
  ticket_code?: string | null
  category: string
  summary: string
  is_anonymous: number
  status: 'investigasi' | 'pendampingan' | 'selesai'
  confidential_note?: string | null
  created_at?: string | null
  updated_at?: string | null
}

interface SafetyMonitor {
  sos: Array<{ id: number; student_name?: string; note?: string; status?: string; created_at?: string; maps_url?: string }>
  truancy: Array<{ id: number; nama_siswa?: string; nama_kelas?: string; streak_days?: number; handling_status?: string }>
  hold_tickets: Array<{ id: number; status?: string; created_at?: string }>
}

interface CatatanForm {
  id_siswa: string; id_guru_bk: string; tanggal_konseling: string; jenis_layanan: JenisLayanan
  topik_bahasan: string; gejala_masalah: string; analisis_latar_belakang: string
  tindakan_solusi: string; rencana_tindak_lanjut: string; status_kasus: StatusKasus
  tingkat_urgensi: Urgensi; is_rahasia: boolean
}

type CatatanPayload = Omit<CatatanForm, 'id_siswa' | 'id_guru_bk'> & { id_siswa: number; id_guru_bk: number }

const PrestasiSchema = z.object({
  id_siswa: z.number().int().positive('Pilih siswa.'),
  id_kategori: z.number().int().nonnegative(),
  nama_prestasi: z.string().trim().min(3, 'Nama prestasi minimal 3 karakter.').max(255),
  bidang: z.enum(['keagamaan_tahfidz', 'akademik_sains', 'seni_sastra', 'olahraga', 'kepemimpinan_organisasi', 'akhlak_teladan']),
  tingkat: z.string().trim().min(2, 'Tingkat wajib diisi.'),
  peringkat: z.string().trim().min(2, 'Peringkat wajib diisi.'),
  poin_prestasi: z.number().int().min(0).max(1000),
  tanggal_perolehan: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Tanggal tidak valid.'),
  penyelenggara: z.string(),
  catatan_apresiasi: z.string(),
  is_tampil_web: z.boolean(),
})
type PrestasiForm = z.infer<typeof PrestasiSchema>

const fieldClass = 'w-full rounded-lg border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

function today(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

function emptyCatatan(): CatatanForm {
  return {
    id_siswa: '', id_guru_bk: '', tanggal_konseling: today(), jenis_layanan: 'konseling_pribadi',
    topik_bahasan: '', gejala_masalah: '', analisis_latar_belakang: '', tindakan_solusi: '',
    rencana_tindak_lanjut: '', status_kasus: 'dalam_proses', tingkat_urgensi: 'sedang', is_rahasia: true,
  }
}

const emptyPrestasi: PrestasiForm = {
  id_siswa: 0, id_kategori: 0, nama_prestasi: '', bidang: 'akademik_sains', tingkat: 'Kabupaten',
  peringkat: 'Juara 1', poin_prestasi: 20, tanggal_perolehan: today(), penyelenggara: '',
  catatan_apresiasi: '', is_tampil_web: true,
}

const label = (value: string) => value.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase())
const statusTone = (status: StatusKasus): BadgeTone => status === 'tuntas_selesai' ? 'success' : status === 'alih_tangan_ahli' ? 'info' : 'warning'
const urgencyTone = (urgensi: Urgensi): BadgeTone => urgensi === 'tinggi_kritis' ? 'danger' : urgensi === 'sedang' ? 'warning' : 'neutral'
const sanctionTone = (status: string): BadgeTone => status === 'SP3' ? 'danger' : status === 'SP2' ? 'warning' : status === 'SP1' ? 'info' : 'success'

export default function BkPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [searchParams, setSearchParams] = useSearchParams()
  const [q, setQ] = useState('')
  const [formOpen, setFormOpen] = useState(false)
  const [form, setForm] = useState<CatatanForm>(emptyCatatan)
  const [prestasiOpen, setPrestasiOpen] = useState(false)
  const [editPrestasiId, setEditPrestasiId] = useState(0)
  const [archiveTarget, setArchiveTarget] = useState<KonselingItem | null>(null)
  const [archiveReason, setArchiveReason] = useState('')
  const [aiOpen, setAiOpen] = useState(false)
  const [kasus, setKasus] = useState('')
  const [kategoriAi, setKategoriAi] = useState('pribadi')
  const [advisorResult, setAdvisorResult] = useState('')
  const [quickPrompt, setQuickPrompt] = useState('')
  const [activeTppk, setActiveTppk] = useState<TppkTicket | null>(null)
  const [tppkStatus, setTppkStatus] = useState<'investigasi' | 'pendampingan' | 'selesai'>('investigasi')
  const [tppkNote, setTppkNote] = useState('')

  const canReadConfidential = boot.user.permissions.bk.read_confidential
  const canWrite = boot.user.permissions.bk.write
  const canSoftArchive = Boolean(boot.user.permissions.bk.soft_archive ?? canWrite)
  const canTppkVault = Boolean(boot.user.permissions.kesiswaan?.tppk_confidential) && canReadConfidential
  const canPtkVault = Boolean(boot.user.permissions.kesiswaan?.ptk_protection)
  const showZone2 = canTppkVault || canPtkVault
  const isKemenag = (boot.school.network_preset || '').toLowerCase().includes('kemenag')

  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['bk-overview', canReadConfidential, canWrite],
    queryFn: async () => (await apiFetch<BkOverview>('/bk/overview')).data,
  })

  const tppkQuery = useQuery({
    queryKey: ['safety-tppk-list'],
    queryFn: async () => (await apiFetch<{ items: TppkTicket[] }>('/safety/tppk/list')).data.items,
    enabled: canTppkVault,
    staleTime: 60_000,
  })

  const monitorQuery = useQuery({
    queryKey: ['safety-monitor'],
    queryFn: async () => (await apiFetch<SafetyMonitor>('/safety/monitor')).data,
    enabled: canTppkVault,
    staleTime: 60_000,
  })

  const prestasiForm = useForm<PrestasiForm>({ resolver: zodResolver(PrestasiSchema), defaultValues: emptyPrestasi })

  const saveCatatanMut = useMutation({
    mutationFn: (payload: CatatanPayload) => apiFetch<{ id: number }>('/bk/catatan/save', { method: 'POST', body: payload }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['bk-overview'] })
      toast(res.message, 'success'); setForm(emptyCatatan()); setFormOpen(false)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const savePrestasiMut = useMutation({
    mutationFn: ({ values, id }: { values: PrestasiForm; id: number }) =>
      apiFetch('/bk/prestasi/save', { method: 'POST', body: { ...values, id } }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['bk-overview'] })
      toast(res.message, 'success'); prestasiForm.reset(emptyPrestasi); setEditPrestasiId(0); setPrestasiOpen(false)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const updateTppkMut = useMutation({
    mutationFn: (payload: { id: number; status: 'investigasi' | 'pendampingan' | 'selesai'; confidential_note: string }) =>
      apiFetch('/safety/tppk/update', { method: 'POST', body: payload }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['safety-tppk-list'] })
      toast(res.message, 'success'); setActiveTppk(null)
    },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const aiMut = useMutation({
    mutationFn: () => apiFetch<{ advisor_result: string; model: string }>('/bk/ai-advisor', { method: 'POST', body: { kasus, kategori: kategoriAi } }),
    onSuccess: (res) => { setAdvisorResult(res.data.advisor_result); toast(res.message, 'success') },
    onError: (err: Error) => toast(err.message, 'error'),
  })

  const filteredKonseling = useMemo(() => {
    const term = q.trim().toLowerCase()
    return (data?.catatan_konseling ?? []).filter((row) => !term || `${row.nama_siswa ?? ''} ${row.nis ?? ''} ${row.topik_bahasan} ${row.nama_guru_bk ?? ''}`.toLowerCase().includes(term))
  }, [data?.catatan_konseling, q])

  const filteredPrestasi = useMemo(() => {
    const term = q.trim().toLowerCase()
    return (data?.prestasi_list ?? []).filter((row) => !term || `${row.nama_siswa ?? ''} ${row.nis ?? ''} ${row.nama_prestasi} ${row.peringkat}`.toLowerCase().includes(term))
  }, [data?.prestasi_list, q])

  const filteredRekap = useMemo(() => {
    const term = q.trim().toLowerCase()
    return (data?.rekap_kedisiplinan ?? []).filter((row) => !term || `${row.nama_siswa} ${row.nis} ${row.nama_kelas ?? ''}`.toLowerCase().includes(term))
  }, [data?.rekap_kedisiplinan, q])

  function updateForm<K extends keyof CatatanForm>(key: K, value: CatatanForm[K]) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  function submitCatatan(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    saveCatatanMut.mutate({ ...form, id_siswa: Number(form.id_siswa), id_guru_bk: form.id_guru_bk ? Number(form.id_guru_bk) : 0 })
  }

  function openPrestasi(item?: PrestasiItem) {
    prestasiForm.reset(item ? {
      id_siswa: item.id_siswa, id_kategori: item.id_kategori ?? 0, nama_prestasi: item.nama_prestasi,
      bidang: item.bidang, tingkat: item.tingkat, peringkat: item.peringkat, poin_prestasi: item.poin_prestasi,
      tanggal_perolehan: item.tanggal_perolehan, penyelenggara: item.penyelenggara ?? '',
      catatan_apresiasi: item.catatan_apresiasi ?? '', is_tampil_web: Boolean(item.is_tampil_web),
    } : emptyPrestasi)
    setEditPrestasiId(item?.id ?? 0)
    setPrestasiOpen(true)
  }

  function handleSoftArchive() {
    if (!archiveTarget || archiveReason.trim().length < 5) {
      toast('Alasan pengarsipan minimal 5 karakter wajib diisi untuk jejak audit UU PDP.', 'error')
      return
    }
    saveCatatanMut.mutate({
      id_siswa: archiveTarget.id_siswa,
      id_guru_bk: archiveTarget.id_guru_bk,
      tanggal_konseling: archiveTarget.tanggal_konseling,
      jenis_layanan: archiveTarget.jenis_layanan,
      topik_bahasan: `[ARSIP] ${archiveTarget.topik_bahasan}`.slice(0, 250),
      gejala_masalah: archiveTarget.gejala_masalah ?? '',
      analisis_latar_belakang: archiveTarget.analisis_latar_belakang ?? '',
      tindakan_solusi: archiveTarget.tindakan_solusi ?? '',
      rencana_tindak_lanjut: `[SOFT ARCHIVE - ${today()}] Alasan: ${archiveReason.trim()}`,
      status_kasus: 'tuntas_selesai',
      tingkat_urgensi: archiveTarget.tingkat_urgensi,
      is_rahasia: Boolean(archiveTarget.is_rahasia),
    })
    setArchiveTarget(null)
    setArchiveReason('')
  }

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat Bimbingan Konseling</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const aiAvailable = boot.tenant.features.ai !== false && data.permissions.ai_available
  const requestedTab = searchParams.get('tab') as BkTab | null
  const allowedTabs: BkTab[] = [
    'konseling', 'prestasi', 'kedisiplinan',
    ...(canTppkVault ? ['tppk' as const, 'sos' as const] : []),
    ...(canPtkVault ? ['ptk' as const] : []),
  ]
  const activeTab: BkTab = requestedTab && allowedTabs.includes(requestedTab) ? requestedTab : 'konseling'
  const isZone2 = activeTab === 'tppk' || activeTab === 'sos' || activeTab === 'ptk'

  const setTab = (nextTab: BkTab) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', nextTab)
      return next
    })
  }

  const tppkTickets = tppkQuery.data ?? []
  const activeSos = monitorQuery.data?.sos ?? []
  const truancyAlerts = monitorQuery.data?.truancy ?? []

  const handleQuickPromptSubmit = (e: FormEvent) => {
    e.preventDefault()
    if (!aiAvailable) return
    setKasus(quickPrompt.trim())
    setAdvisorResult('')
    setAiOpen(true)
  }

  return (
    <div className="space-y-4">
      <TriPanelWorkspace
        leftTitle="2 Zona · BK & Brankas TPPK"
        rightTitle="Studio Layanan & Kepatuhan"
        leftCollapsedIcons={
          <>
            <button type="button" onClick={() => setTab('konseling')} title="Catatan Konseling" className={cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition', activeTab === 'konseling' ? 'bg-teal-nos text-white' : 'bg-black/[0.04] text-[var(--muted)] hover:text-[var(--text)] dark:bg-white/[0.06]')}>
              <ClipboardList size={15} />
            </button>
            <button type="button" onClick={() => setTab('kedisiplinan')} title="Pembinaan Restoratif" className={cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition', activeTab === 'kedisiplinan' ? 'bg-teal-nos text-white' : 'bg-black/[0.04] text-[var(--muted)] hover:text-[var(--text)] dark:bg-white/[0.06]')}>
              <HeartHandshake size={15} />
            </button>
            <button type="button" onClick={() => setTab('prestasi')} title="Prestasi & Talenta" className={cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition', activeTab === 'prestasi' ? 'bg-teal-nos text-white' : 'bg-black/[0.04] text-[var(--muted)] hover:text-[var(--text)] dark:bg-white/[0.06]')}>
              <Award size={15} />
            </button>
            {canTppkVault && (
              <>
                <button type="button" onClick={() => setTab('sos')} title="Sinyal Darurat NOS SOS" className={cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition', activeTab === 'sos' ? 'bg-red-600 text-white' : 'bg-red-500/10 text-red-600 dark:text-red-400')}>
                  <Siren size={15} />
                </button>
                <button type="button" onClick={() => setTab('tppk')} title="Tiket Rahasia TPPK" className={cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition', activeTab === 'tppk' ? 'bg-red-600 text-white' : 'bg-red-500/10 text-red-600 dark:text-red-400')}>
                  <ShieldAlert size={15} />
                </button>
              </>
            )}
            {canPtkVault && (
              <button type="button" onClick={() => setTab('ptk')} title="Perlindungan PTK" className={cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition', activeTab === 'ptk' ? 'bg-red-600 text-white' : 'bg-red-500/10 text-red-600 dark:text-red-400')}>
                <Shield size={15} />
              </button>
            )}
          </>
        }
        rightCollapsedIcons={
          <>
            {canWrite && (
              <button type="button" onClick={() => { setForm(emptyCatatan()); setFormOpen(true) }} title="Buat Catatan Konseling" className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-teal-nos text-white transition hover:bg-teal-700">
                <Plus size={15} />
              </button>
            )}
            {canWrite && (
              <button type="button" onClick={() => openPrestasi()} title="Catat Prestasi" className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 transition hover:bg-emerald-600 hover:text-white dark:text-emerald-300">
                <Award size={15} />
              </button>
            )}
            {aiAvailable && (
              <button type="button" onClick={() => setAiOpen(true)} title="AI Advisor BK (Anonim)" className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 transition hover:bg-teal-nos hover:text-white dark:text-teal-300">
                <Bot size={15} />
              </button>
            )}
          </>
        }
        summaryTitle={isZone2
          ? 'ZONA SENS (Sangat Terbatas) · Brankas TPPK & Perlindungan PTK'
          : 'Zona 1 · Koneksi Sebelum Koreksi (Pendekatan Empatik & Restoratif)'}
        summaryActions={
          <div className="flex items-center gap-1.5">
            {isZone2 ? (
              <Badge tone="danger"><LockKeyhole size={11} className="mr-1" /> AES-256 · Audit Aktif</Badge>
            ) : (
              <Badge tone="info">{canWrite ? 'Konselor / Berwenang' : 'Akses Baca'}</Badge>
            )}
            <button
              type="button"
              onClick={() => { refetch(); if (canTppkVault) { tppkQuery.refetch(); monitorQuery.refetch() } }}
              disabled={isFetching}
              className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--border)] px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
            >
              <RefreshCw size={12} className={isFetching ? 'animate-spin' : ''} />
            </button>
          </div>
        }
        summaryCard={
          isZone2 ? (
            <div className="flex flex-wrap items-center gap-2 text-[11px] text-red-700 dark:text-red-300">
              <span className="rounded-full bg-red-500/15 px-2.5 py-0.5 font-bold">Permendikdasmen 6/2026 &amp; 4/2026</span>
              <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium text-[var(--muted)] dark:bg-white/[0.06]">Identitas Pelapor Dilindungi (Anonim)</span>
              <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium text-[var(--muted)] dark:bg-white/[0.06]">Dilarang Tangkap Layar / Ekspor Bebas</span>
            </div>
          ) : (
            <div className="flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)]">
              <span className="rounded-full bg-teal-500/10 px-2.5 py-0.5 font-semibold text-teal-700 dark:text-teal-300">
                Tanpa Hukuman Fisik · Restorative Justice
              </span>
              <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
                {isKemenag ? 'SEL + Panca Cinta (Kemenag)' : 'Social-Emotional Learning (SEL)'}
              </span>
              <span className="rounded-full bg-amber-500/10 px-2.5 py-0.5 font-semibold text-amber-700 dark:text-amber-300">
                Tanpa Hapus Permanen (UU PDP 27/2022)
              </span>
            </div>
          )
        }
        leftContent={
          <div className="space-y-4">
            {/* ZONA 1: BK Reguler & Disiplin Positif */}
            <div className="space-y-1">
              <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
                Zona 1 · BK Reguler &amp; Restoratif
              </div>
              <NavButton active={activeTab === 'konseling'} onClick={() => setTab('konseling')} icon={ClipboardList} label="Catatan Konseling" hint="Sesi individu & kelompok" badge={data.catatan_konseling.length} />
              <NavButton active={activeTab === 'kedisiplinan'} onClick={() => setTab('kedisiplinan')} icon={HeartHandshake} label="Pembinaan Restoratif" hint="Rekap & radar perhatian" badge={data.rekap_kedisiplinan.length} />
              <NavButton active={activeTab === 'prestasi'} onClick={() => setTab('prestasi')} icon={Award} label="Prestasi & Talenta" hint="Apresiasi & profil positif" badge={data.prestasi_list.length} />
            </div>

            {/* ZONA 2: Brankas Rahasia TPPK & Perlindungan PTK (RBAC-Gated) */}
            {showZone2 && (
              <div className="space-y-1 border-t border-[var(--border)] pt-3">
                <div className="flex items-center gap-1 px-1 text-[10px] font-bold uppercase tracking-wider text-red-600 dark:text-red-400">
                  <LockKeyhole size={11} />
                  <span>Zona 2 · Brankas Rahasia (SENS)</span>
                </div>
                {canTppkVault && (
                  <>
                    <NavButton active={activeTab === 'sos'} onClick={() => setTab('sos')} icon={Siren} label="Sinyal Darurat NOS SOS" hint="Stealth Witness & truancy" badge={activeSos.length + truancyAlerts.length} danger />
                    <NavButton active={activeTab === 'tppk'} onClick={() => setTab('tppk')} icon={ShieldAlert} label="Tiket Rahasia TPPK" hint="Permendikdasmen 6/2026" badge={tppkTickets.length} danger />
                  </>
                )}
                {canPtkVault && (
                  <NavButton active={activeTab === 'ptk'} onClick={() => setTab('ptk')} icon={Shield} label="Perlindungan PTK" hint="4 Pilar · Permendikdasmen 4/2026" danger />
                )}
              </div>
            )}
          </div>
        }
        rightContent={
          <div className="space-y-4">
            {/* Live BK & Vault Stats */}
            <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 space-y-2 dark:bg-white/[0.025]">
              <div className="text-xs font-bold text-[var(--text)]">Ringkasan Layanan</div>
              <div className="grid grid-cols-2 gap-2">
                <MiniStat label="Kasus Aktif" value={String(data.stats.kasus_aktif)} />
                <MiniStat label="Urgensi Tinggi" value={String(data.stats.urgensi_tinggi)} />
                <MiniStat label="Total Sesi" value={String(data.stats.total_konseling)} />
                <MiniStat label="Tuntas" value={String(data.stats.total_tuntas)} />
              </div>
            </div>

            {/* UU PDP & Privacy Compliance Panel */}
            <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
              <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
                <ShieldCheck size={14} className="text-teal-600 dark:text-teal-300" />
                <span>Kepatuhan UU PDP &amp; PP 33/2026</span>
              </div>
              <ul className="space-y-1.5 text-[11px] leading-snug text-[var(--muted)]">
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>Penghapusan fisik dinonaktifkan — gunakan <strong>Soft Archive</strong> berjejak audit</span>
                </li>
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>Cakupan DPIA (Pasal 34 UU PDP) &amp; Parental Digital Consent</span>
                </li>
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>Identitas pelapor TPPK disamarkan otomatis (Whistleblower Protection)</span>
                </li>
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>Protokol notifikasi insiden kebocoran maks. 3×24 jam (Pasal 46)</span>
                </li>
              </ul>
            </div>

            {/* Studio Quick Actions */}
            <div className="space-y-2">
              <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Aksi Studio Cepat</div>
              {canWrite && (
                <button
                  type="button"
                  onClick={() => { setForm(emptyCatatan()); setFormOpen(true) }}
                  className="flex w-full cursor-pointer items-center gap-2 rounded-xl bg-teal-nos px-3 py-2.5 text-xs font-bold text-white transition hover:bg-teal-700"
                >
                  <Plus size={15} />
                  <span>Buat Catatan Konseling / Restoratif</span>
                </button>
              )}
              {canWrite && (
                <button
                  type="button"
                  onClick={() => openPrestasi()}
                  className="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-[var(--border)] bg-black/[0.015] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.025]"
                >
                  <Award size={15} className="text-emerald-600 dark:text-emerald-300" />
                  <span>Catat Prestasi &amp; Apresiasi</span>
                </button>
              )}
              {aiAvailable && (
                <button
                  type="button"
                  onClick={() => setAiOpen(true)}
                  className="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-[var(--border)] bg-black/[0.015] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.025]"
                >
                  <Bot size={15} className="text-teal-600 dark:text-teal-300" />
                  <span>AI Advisor BK (Anonim · DRAFT)</span>
                </button>
              )}
            </div>
          </div>
        }
        promptBar={aiAvailable ? (
          <form onSubmit={handleQuickPromptSubmit} className="flex items-center gap-2 rounded-full border border-[var(--border)] bg-black/[0.02] px-3.5 py-1.5 dark:bg-white/[0.03]">
            <Bot size={15} className="shrink-0 text-teal-600 dark:text-teal-300" />
            <input
              value={quickPrompt}
              onChange={(e) => setQuickPrompt(e.target.value)}
              placeholder="Tanya AGT-WKL draf mediasi restoratif / RPL BK (TANPA nama atau NIK siswa)…"
              className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
            />
            <button
              type="submit"
              aria-label="Buka AI Advisor BK"
              className="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full bg-teal-nos text-white transition hover:bg-teal-700"
            >
              <Send size={14} />
            </button>
          </form>
        ) : undefined}
      >
        {/* Center Panel Main Content */}
        <div className="space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h1 className="text-lg font-bold tracking-tight text-[var(--text)]">
                {activeTab === 'tppk' ? 'Brankas Tiket Rahasia TPPK'
                  : activeTab === 'sos' ? 'Sinyal Darurat NOS SOS & Radar Bolos'
                    : activeTab === 'ptk' ? 'Perlindungan PTK (Permendikdasmen 4/2026)'
                      : activeTab === 'prestasi' ? 'Prestasi & Talenta Siswa'
                        : activeTab === 'kedisiplinan' ? 'Pembinaan Positif & Restoratif'
                          : 'Bimbingan Konseling & Layanan Pastoral'}
              </h1>
              <p className="text-xs text-[var(--muted)]">{boot.school.nama} · Isolasi Data Terenkripsi</p>
            </div>
            {!isZone2 && (
              <div className="relative w-full sm:w-60">
                <Search size={14} className="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)]" />
                <Input className="pl-8" placeholder="Cari siswa, NIS, atau topik…" value={q} onChange={(event) => setQ(event.target.value)} />
              </div>
            )}
          </div>

          {activeTab === 'konseling' && (
            <DataTable<KonselingItem>
              rows={filteredKonseling}
              getRowKey={(row) => row.id}
              emptyTitle="Belum ada catatan konseling"
              emptyDescription="Tidak ada catatan yang sesuai dengan pencarian."
              columns={[
                { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa ?? `Siswa #${row.id_siswa}`}</div><div className="text-xs text-[var(--muted)]">NIS {row.nis ?? '-'}</div></div> },
                { key: 'tanggal', header: 'Tanggal & Layanan', render: (row) => <div className="text-xs"><div>{row.tanggal_konseling}</div><div className="mt-1 text-[var(--muted)]">{label(row.jenis_layanan)}</div></div> },
                {
                  key: 'topik',
                  header: 'Topik & Status',
                  render: (row) => (
                    <div className="max-w-xs">
                      <div className="flex items-start gap-1.5 font-semibold">
                        {row.is_rahasia ? <LockKeyhole size={13} className="mt-0.5 shrink-0 text-amber-600" /> : null}
                        <span>{canReadConfidential || !row.is_rahasia ? row.topik_bahasan : 'Siswa dalam pendampingan konselor (SENS)'}</span>
                      </div>
                      {canReadConfidential && row.rencana_tindak_lanjut && (
                        <div className="mt-1 text-xs text-[var(--muted)]">Tindak lanjut: {row.rencana_tindak_lanjut}</div>
                      )}
                    </div>
                  ),
                },
                { key: 'status', header: 'Status', render: (row) => <div className="flex flex-wrap gap-1"><Badge tone={statusTone(row.status_kasus)}>{label(row.status_kasus)}</Badge><Badge tone={urgencyTone(row.tingkat_urgensi)}>{label(row.tingkat_urgensi)}</Badge></div> },
                ...(canSoftArchive ? [{
                  key: 'aksi',
                  header: 'Arsip',
                  render: (row: KonselingItem) => (
                    <Button size="sm" variant="outline" onClick={() => { setArchiveTarget(row); setArchiveReason('') }}>
                      <Archive size={13} /> Arsipkan
                    </Button>
                  ),
                }] : []),
              ]}
            />
          )}

          {activeTab === 'prestasi' && (
            <DataTable<PrestasiItem>
              rows={filteredPrestasi}
              getRowKey={(row) => row.id}
              emptyTitle="Belum ada prestasi siswa"
              emptyDescription="Catat capaian akademik, keagamaan, seni, olahraga, atau kepemimpinan siswa."
              columns={[
                { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa ?? `Siswa #${row.id_siswa}`}</div><div className="text-xs text-[var(--muted)]">NIS {row.nis ?? '-'}</div></div> },
                { key: 'prestasi', header: 'Prestasi & Kategori', render: (row) => <div><div className="font-bold">{row.nama_prestasi}</div><div className="mt-0.5 text-xs text-[var(--muted)]">{data.kategori_prestasi.find((item) => item.id === row.id_kategori)?.nama_kategori ?? label(row.bidang)}</div></div> },
                { key: 'capaian', header: 'Capaian', render: (row) => <div><Badge tone="success">{row.peringkat}</Badge><div className="mt-1 text-xs text-[var(--muted)]">{row.tingkat} • {row.tanggal_perolehan}</div></div> },
                { key: 'poin', header: 'Apresiasi', render: (row) => <span className="font-bold text-teal-700 dark:text-teal-300">+{row.poin_prestasi}</span> },
                ...(canWrite ? [{ key: 'aksi', header: 'Aksi', render: (row: PrestasiItem) => <Button size="sm" variant="outline" onClick={() => openPrestasi(row)}><Pencil size={13} /> Edit</Button> }] : []),
              ]}
            />
          )}

          {activeTab === 'kedisiplinan' && (
            <DataTable<RekapSiswa>
              rows={filteredRekap}
              getRowKey={(row) => row.id_siswa}
              emptyTitle="Belum ada rekap pembinaan"
              emptyDescription="Pantau keseimbangan pembinaan restoratif dan apresiasi prestasi siswa."
              columns={[
                { key: 'siswa', header: 'Siswa', render: (row) => <div><div className="font-bold">{row.nama_siswa}</div><div className="text-xs text-[var(--muted)]">NIS {row.nis}</div></div> },
                { key: 'kelas', header: 'Kelas', render: (row) => row.nama_kelas ?? '-' },
                { key: 'pelanggaran', header: 'Catatan Perhatian', render: (row) => <span className="font-bold text-amber-600 dark:text-amber-400">{row.poin_pelanggaran}</span> },
                { key: 'prestasi', header: 'Apresiasi', render: (row) => <span className="font-bold text-emerald-600 dark:text-emerald-400">{row.poin_prestasi}</span> },
                { key: 'catatan', header: 'Total Sesi', render: (row) => row.total_catatan },
                { key: 'status', header: 'Tahap Pendampingan', render: (row) => <Badge tone={sanctionTone(row.status_sanksi)}>{row.status_sanksi}</Badge> },
              ]}
            />
          )}

          {activeTab === 'tppk' && canTppkVault && (
            <div className="space-y-3">
              <div className="rounded-xl border border-red-500/30 bg-red-500/5 p-3 text-xs text-[var(--text)]">
                <strong>Alur Resmi TPPK (Permendikdasmen 6/2026):</strong> Penerimaan Laporan ➔ Pemeriksaan &amp; Bukti ➔ Kesimpulan &amp; Rekomendasi ➔ Pemulihan Korban &amp; Konseling Edukatif.
              </div>
              {tppkQuery.isLoading ? <Skeleton className="h-32" /> : tppkTickets.length === 0 ? (
                <Card className="p-6 text-center text-xs text-[var(--muted)]">Tidak ada tiket aduan rahasia TPPK saat ini.</Card>
              ) : (
                <div className="space-y-2.5">
                  {tppkTickets.map((t) => (
                    <Card key={t.id} className="p-4 space-y-2">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                          <span className="font-mono text-xs font-bold text-red-600 dark:text-red-400">{t.ticket_code || `TPPK-#${t.id}`}</span>
                          <Badge tone={t.status === 'selesai' ? 'success' : t.status === 'pendampingan' ? 'info' : 'danger'}>{label(t.status)}</Badge>
                          <Badge tone="neutral">{label(t.category)}</Badge>
                        </div>
                        <span className="text-[11px] font-semibold text-[var(--muted)]">
                          {t.is_anonymous ? 'Pelapor: Dilindungi / Anonim' : 'Pelapor Terverifikasi (Tertutup)'}
                        </span>
                      </div>
                      <p className="text-xs leading-relaxed text-[var(--text)]">{t.summary}</p>
                      {t.confidential_note && (
                        <div className="rounded-lg bg-black/[0.03] px-3 py-2 text-[11px] text-[var(--muted)] dark:bg-white/[0.04]">
                          <strong>Catatan Investigasi:</strong> {t.confidential_note}
                        </div>
                      )}
                      {canWrite && (
                        <div className="flex justify-end">
                          <Button size="sm" variant="outline" onClick={() => { setActiveTppk(t); setTppkStatus(t.status); setTppkNote(t.confidential_note ?? '') }}>
                            Tindak Lanjuti Kasus
                          </Button>
                        </div>
                      )}
                    </Card>
                  ))}
                </div>
              )}
            </div>
          )}

          {activeTab === 'sos' && canTppkVault && (
            <div className="space-y-3">
              <div className="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-900 dark:text-amber-200">
                <strong>Protokol Intervensi Senyap (Discreet Intervention):</strong> Datangi lokasi/kelas secara netral tanpa menyebut nama pelapor atau memperlihatkan perangkat darurat.
              </div>
              <Card className="p-4 space-y-2">
                <div className="text-xs font-bold text-red-600 dark:text-red-400">Sinyal Darurat SOS Aktif ({activeSos.length})</div>
                {activeSos.length === 0 ? (
                  <p className="text-xs text-[var(--muted)]">Tidak ada sinyal darurat aktif saat ini.</p>
                ) : activeSos.map((s) => (
                  <div key={s.id} className="flex items-center justify-between rounded-xl border border-red-500/30 bg-red-500/5 p-3 text-xs">
                    <div>
                      <div className="font-bold text-[var(--text)]">{s.note || `Insiden SOS #${s.id}`}</div>
                      <div className="text-[11px] text-[var(--muted)]">{s.created_at || 'Aktif'}</div>
                    </div>
                    {s.maps_url && <a href={s.maps_url} target="_blank" rel="noreferrer" className="font-bold text-red-600 underline">Buka Lokasi</a>}
                  </div>
                ))}
              </Card>
              <Card className="p-4 space-y-2">
                <div className="text-xs font-bold text-[var(--text)]">Radar Alpa Beruntun / Truancy ({truancyAlerts.length})</div>
                {truancyAlerts.length === 0 ? (
                  <p className="text-xs text-[var(--muted)]">Tidak ada peringatan alpa beruntun yang terbuka.</p>
                ) : truancyAlerts.map((tr) => (
                  <div key={tr.id} className="flex items-center justify-between rounded-xl border border-[var(--border)] p-2.5 text-xs">
                    <span className="font-semibold">{tr.nama_siswa || `Alert #${tr.id}`} {tr.nama_kelas ? `(${tr.nama_kelas})` : ''}</span>
                    <Badge tone="warning">{tr.handling_status || 'open'}</Badge>
                  </div>
                ))}
              </Card>
            </div>
          )}

          {activeTab === 'ptk' && canPtkVault && (
            <div className="space-y-3">
              <div className="grid gap-3 sm:grid-cols-2">
                {[
                  { title: '1. Perlindungan Hukum', desc: 'Tindak kekerasan, ancaman, intimidasi, atau perlakuan tidak adil terhadap guru & tendik.' },
                  { title: '2. Perlindungan Profesi', desc: 'Kemandirian profesi, pemenuhan hak kerja, dan pencegahan pembatasan tugas tidak wajar.' },
                  { title: '3. Keselamatan & Kesehatan Kerja (K3)', desc: 'Lingkungan kerja aman, bebas risiko fisik/psikis, dan penanganan kondisi darurat.' },
                  { title: '4. Hak Kekayaan Intelektual (HAKI)', desc: 'Perlindungan karya ajar, modul, buku, dan inovasi pembelajaran milik pendidik.' },
                ].map((pilar) => (
                  <Card key={pilar.title} className="p-4">
                    <div className="text-xs font-bold text-[var(--text)]">{pilar.title}</div>
                    <p className="mt-1 text-xs leading-relaxed text-[var(--muted)]">{pilar.desc}</p>
                  </Card>
                ))}
              </div>
              <Card className="p-4 text-xs text-[var(--muted)] leading-relaxed">
                <strong className="text-[var(--text)]">Alur Satgas Perlindungan PTK (Permendikdasmen No. 4/2026):</strong> Pemeriksaan Satgas (prinsip nondiskriminatif, akuntabilitas, nirlaba, praduga tak bersalah) ➔ Mediasi Nonlitigasi ➔ Rekomendasi Jalur Litigasi / Advokasi Darurat.
              </Card>
            </div>
          )}
        </div>
      </TriPanelWorkspace>

      {/* Dialog: Catatan Konseling Baru */}
      {canWrite && (
        <Dialog open={formOpen} onClose={() => setFormOpen(false)} title="Catatan Konseling / Pembinaan Restoratif">
          <form onSubmit={submitCatatan} className="space-y-3 pr-1">
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="space-y-1 text-xs font-semibold"><span>Siswa</span><select required className={fieldClass} value={form.id_siswa} onChange={(event) => updateForm('id_siswa', event.target.value)}><option value="">Pilih siswa</option>{data.siswa_options.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} — {student.nis}{student.nama_kelas ? ` (${student.nama_kelas})` : ''}</option>)}</select></label>
              <label className="space-y-1 text-xs font-semibold"><span>Tanggal Konseling</span><Input required type="date" value={form.tanggal_konseling} onChange={(event) => updateForm('tanggal_konseling', event.target.value)} /></label>
            </div>
            {boot.user.role === 'admin' && data.guru_options.length > 0 && <label className="block space-y-1 text-xs font-semibold"><span>Guru BK Penanggung Jawab</span><select className={fieldClass} value={form.id_guru_bk} onChange={(event) => updateForm('id_guru_bk', event.target.value)}><option value="">Administrator</option>{data.guru_options.map((guru) => <option key={guru.id_guru} value={guru.id_guru}>{guru.nama_guru}</option>)}</select></label>}
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="space-y-1 text-xs font-semibold"><span>Jenis Layanan</span><select className={fieldClass} value={form.jenis_layanan} onChange={(event) => updateForm('jenis_layanan', event.target.value as JenisLayanan)}><option value="konseling_pribadi">Konseling Pribadi</option><option value="bimbingan_belajar">Bimbingan Belajar</option><option value="konseling_sosial">Konseling Sosial</option><option value="bimbingan_karir_kuliah">Bimbingan Karir / Kuliah</option><option value="penjuruan_timteng_ptn">Penjurusan / Mapel Pilihan Fase F</option><option value="pemanggilan_ortu">Konferensi Tiga Arah / Orang Tua</option></select></label>
              <label className="space-y-1 text-xs font-semibold"><span>Status Kasus</span><select className={fieldClass} value={form.status_kasus} onChange={(event) => updateForm('status_kasus', event.target.value as StatusKasus)}><option value="dalam_proses">Dalam Proses</option><option value="pantau_lanjutan">Pantau Lanjutan</option><option value="tuntas_selesai">Tuntas / Selesai</option><option value="alih_tangan_ahli">Alih Tangan Ahli (Referral)</option></select></label>
            </div>
            <label className="block space-y-1 text-xs font-semibold"><span>Topik Bahasan</span><Input required minLength={3} maxLength={255} value={form.topik_bahasan} onChange={(event) => updateForm('topik_bahasan', event.target.value)} /></label>
            {([['gejala_masalah', 'Kronologi Objektif / Gejala'], ['analisis_latar_belakang', 'Analisis Latar Belakang'], ['tindakan_solusi', 'Kesepakatan Pemulihan (Restorative Agreement)'], ['rencana_tindak_lanjut', 'Rencana Tindak Lanjut']] as Array<[keyof CatatanForm, string]>).map(([key, title]) => <label key={key} className="block space-y-1 text-xs font-semibold"><span>{title}</span><Textarea rows={2} value={String(form[key])} onChange={(event) => updateForm(key, event.target.value as never)} /></label>)}
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="space-y-1 text-xs font-semibold"><span>Tingkat Urgensi</span><select className={fieldClass} value={form.tingkat_urgensi} onChange={(event) => updateForm('tingkat_urgensi', event.target.value as Urgensi)}><option value="rendah">Rendah</option><option value="sedang">Sedang</option><option value="tinggi_kritis">Tinggi / Kritis</option></select></label>
              <label className="flex items-center gap-2 self-end rounded-lg border border-[var(--border)] px-3 py-2 text-xs font-semibold"><input type="checkbox" checked={form.is_rahasia} onChange={(event) => updateForm('is_rahasia', event.target.checked)} /><LockKeyhole size={13} /> Catatan Rahasia (SENS)</label>
            </div>
            <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setFormOpen(false)}>Batal</Button><Button type="submit" disabled={saveCatatanMut.isPending}>{saveCatatanMut.isPending ? 'Menyimpan…' : 'Simpan Catatan'}</Button></div>
          </form>
        </Dialog>
      )}

      {/* Dialog: Soft Archive (Replaces Physical Delete per UU PDP 27/2022) */}
      <Dialog open={Boolean(archiveTarget)} onClose={() => setArchiveTarget(null)} title="Arsipkan Catatan Konseling (Soft Archive)">
        <div className="space-y-3">
          <div className="flex items-start gap-2 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-900 dark:text-amber-200">
            <AlertTriangle size={15} className="mt-0.5 shrink-0" />
            <span>Sesuai <strong>UU PDP No. 27/2022</strong>, rekam konseling tidak dihapus permanen. Pengarsipan menandai kasus tuntas dengan alasan tercatat pada jejak audit.</span>
          </div>
          <div className="text-xs font-semibold text-[var(--text)]">Catatan: {archiveTarget?.topik_bahasan}</div>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Alasan Pengarsipan (Wajib)</span>
            <Textarea rows={3} value={archiveReason} onChange={(e) => setArchiveReason(e.target.value)} placeholder="Contoh: Pendampingan selesai, siswa telah menunjukkan pemulihan perilaku positif." />
          </label>
          <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
            <Button type="button" variant="outline" onClick={() => setArchiveTarget(null)}>Batal</Button>
            <Button type="button" onClick={handleSoftArchive} disabled={saveCatatanMut.isPending}>Arsipkan dengan Jejak Audit</Button>
          </div>
        </div>
      </Dialog>

      {/* Dialog: Tindak Lanjut Tiket TPPK */}
      <Dialog open={Boolean(activeTppk)} onClose={() => setActiveTppk(null)} title={`Tindak Lanjut ${activeTppk?.ticket_code || 'Tiket TPPK'}`}>
        <div className="space-y-3">
          <label className="block space-y-1 text-xs font-semibold">
            <span>Status Penanganan</span>
            <select className={fieldClass} value={tppkStatus} onChange={(e) => setTppkStatus(e.target.value as 'investigasi' | 'pendampingan' | 'selesai')}>
              <option value="investigasi">Investigasi &amp; Pengumpulan Bukti</option>
              <option value="pendampingan">Pendampingan &amp; Pemulihan Korban</option>
              <option value="selesai">Selesai / Terarsip</option>
            </select>
          </label>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Catatan Rahasia TPPK</span>
            <Textarea rows={4} value={tppkNote} onChange={(e) => setTppkNote(e.target.value)} placeholder="Catat hasil pemeriksaan tertutup atau rekomendasi tindak lanjut…" />
          </label>
          <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
            <Button type="button" variant="outline" onClick={() => setActiveTppk(null)}>Batal</Button>
            <Button type="button" disabled={updateTppkMut.isPending} onClick={() => activeTppk && updateTppkMut.mutate({ id: activeTppk.id, status: tppkStatus, confidential_note: tppkNote })}>
              {updateTppkMut.isPending ? 'Menyimpan…' : 'Simpan Pembaruan TPPK'}
            </Button>
          </div>
        </div>
      </Dialog>

      {/* Dialog: Prestasi */}
      {canWrite && (
        <Dialog open={prestasiOpen} onClose={() => setPrestasiOpen(false)} title={editPrestasiId ? 'Edit Prestasi Siswa' : 'Tambah Prestasi Siswa'}>
          <form onSubmit={prestasiForm.handleSubmit((values) => savePrestasiMut.mutate({ values, id: editPrestasiId }))} className="space-y-3 pr-1">
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="space-y-1 text-xs font-semibold"><span>Siswa</span><select className={fieldClass} {...prestasiForm.register('id_siswa', { valueAsNumber: true })}><option value={0}>Pilih siswa</option>{data.siswa_options.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} — {student.nis}</option>)}</select>{prestasiForm.formState.errors.id_siswa && <p className="text-xs text-red-600">{prestasiForm.formState.errors.id_siswa.message}</p>}</label>
              <label className="space-y-1 text-xs font-semibold"><span>Kategori Prestasi</span><select className={fieldClass} {...prestasiForm.register('id_kategori', { valueAsNumber: true, onChange: (event) => { const kategori = data.kategori_prestasi.find((item) => item.id === Number(event.target.value)); if (kategori) prestasiForm.setValue('poin_prestasi', kategori.poin_penghargaan, { shouldValidate: true }) } })}><option value={0}>Tanpa kategori</option>{data.kategori_prestasi.map((item) => <option key={item.id} value={item.id}>{item.nama_kategori} ({item.poin_penghargaan} poin)</option>)}</select></label>
            </div>
            <label className="block space-y-1 text-xs font-semibold"><span>Nama Prestasi</span><Input {...prestasiForm.register('nama_prestasi')} />{prestasiForm.formState.errors.nama_prestasi && <p className="text-xs text-red-600">{prestasiForm.formState.errors.nama_prestasi.message}</p>}</label>
            <div className="grid gap-3 sm:grid-cols-3">
              <label className="space-y-1 text-xs font-semibold"><span>Bidang</span><select className={fieldClass} {...prestasiForm.register('bidang')}>{['keagamaan_tahfidz', 'akademik_sains', 'seni_sastra', 'olahraga', 'kepemimpinan_organisasi', 'akhlak_teladan'].map((item) => <option key={item} value={item}>{label(item)}</option>)}</select></label>
              <label className="space-y-1 text-xs font-semibold"><span>Tingkat</span><Input {...prestasiForm.register('tingkat')} /></label>
              <label className="space-y-1 text-xs font-semibold"><span>Peringkat</span><Input {...prestasiForm.register('peringkat')} /></label>
            </div>
            <div className="grid gap-3 sm:grid-cols-2">
              <label className="space-y-1 text-xs font-semibold"><span>Poin Prestasi</span><Input type="number" min={0} max={1000} {...prestasiForm.register('poin_prestasi', { valueAsNumber: true })} /></label>
              <label className="space-y-1 text-xs font-semibold"><span>Tanggal Perolehan</span><Input type="date" {...prestasiForm.register('tanggal_perolehan')} /></label>
            </div>
            <label className="block space-y-1 text-xs font-semibold"><span>Penyelenggara</span><Input {...prestasiForm.register('penyelenggara')} /></label>
            <label className="block space-y-1 text-xs font-semibold"><span>Catatan Apresiasi</span><Textarea rows={2} {...prestasiForm.register('catatan_apresiasi')} /></label>
            <label className="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" {...prestasiForm.register('is_tampil_web')} /> Tampilkan di web sekolah (wajib Parental Consent)</label>
            <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={() => setPrestasiOpen(false)}>Batal</Button><Button type="submit" disabled={savePrestasiMut.isPending}>{savePrestasiMut.isPending ? 'Menyimpan…' : 'Simpan Prestasi'}</Button></div>
          </form>
        </Dialog>
      )}

      {/* Dialog: AI Advisor BK (Anonim & DRAFT HITL) */}
      <Dialog open={aiOpen} onClose={() => setAiOpen(false)} title="AI Advisor BK (AGT-WKL · Anonim & DRAFT)">
        <div className="space-y-3">
          <p className="text-xs text-[var(--muted)]">Wajib gunakan deskripsi umum <strong>tanpa nama asli, NIS, NIK, atau narasi trauma sensitif</strong>. Keluaran berstatus <strong>DRAFT</strong> untuk ditinjau konselor manusia.</p>
          <label className="block space-y-1 text-xs font-semibold"><span>Kategori</span><select className={fieldClass} value={kategoriAi} onChange={(event) => setKategoriAi(event.target.value)}><option value="pribadi">Konseling Pribadi</option><option value="karir">Karir / Mapel Pilihan Fase F</option><option value="belajar">Bimbingan Belajar</option><option value="sosial">Mediasi Restoratif &amp; Sosial</option><option value="anti_perundungan">Pencegahan Perundungan</option></select></label>
          <label className="block space-y-1 text-xs font-semibold"><span>Situasi / Topik (Anonim)</span><Textarea rows={5} minLength={10} maxLength={4000} value={kasus} onChange={(event) => setKasus(event.target.value)} placeholder="Deskripsikan situasi secara anonim…" /></label>
          <div className="flex justify-end"><Button disabled={aiMut.isPending || kasus.trim().length < 10} onClick={() => { setAdvisorResult(''); aiMut.mutate() }}><Bot size={14} />{aiMut.isPending ? 'Menyusun…' : 'Minta Rekomendasi DRAFT'}</Button></div>
          {advisorResult && <div className="max-h-80 overflow-y-auto whitespace-pre-wrap rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 text-sm dark:bg-white/[0.02]">{advisorResult}</div>}
        </div>
      </Dialog>
    </div>
  )
}

function NavButton({
  active, onClick, icon: Icon, label: text, hint, badge, danger,
}: {
  active: boolean
  onClick: () => void
  icon: typeof ClipboardList
  label: string
  hint: string
  badge?: number
  danger?: boolean
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={cn(
        'flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-2 text-left transition',
        active
          ? danger
            ? 'bg-red-500/12 text-red-700 dark:text-red-300'
            : 'bg-teal-500/12 text-teal-700 dark:text-teal-300'
          : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
      )}
    >
      <Icon size={15} className="shrink-0" />
      <div className="min-w-0 flex-1">
        <div className="truncate text-xs font-semibold text-[var(--text)]">{text}</div>
        <div className="truncate text-[10px] text-[var(--muted)]">{hint}</div>
      </div>
      {typeof badge === 'number' && (
        <span className={cn(
          'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
          danger && badge > 0 ? 'bg-red-500/15 text-red-700 dark:text-red-300' : 'bg-black/[0.06] dark:bg-white/[0.08]',
        )}>
          {badge}
        </span>
      )}
    </button>
  )
}

function MiniStat({ label: text, value }: { label: string; value: string }) {
  return (
    <div className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
      <div className="text-[10px] text-[var(--muted)]">{text}</div>
      <div className="text-sm font-extrabold text-[var(--text)]">{value}</div>
    </div>
  )
}
