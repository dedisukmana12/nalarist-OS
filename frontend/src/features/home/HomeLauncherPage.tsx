import { useMemo, useState, type FormEvent } from 'react'
import { Link, useNavigate, useOutletContext } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import {
  AlertTriangle, ArrowRight, Award, BookOpen, CalendarRange, CheckCircle2,
  FileText, HeartHandshake, Landmark, LayoutDashboard, MonitorCheck, QrCode,
  Send, Settings, Sparkles, Users, Volume2, VolumeX, Wallet,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn, formatRupiah } from '../../lib/utils'
import type { BootstrapData, ExecutiveSummary, PermissionModule } from '../../types/api'
import type { OnboardingStatus } from '../settings/types'
import type { SettingsModalTab } from '../../app/SettingsModal'
import { canAccessModule, tenantFeatureEnabled } from '../../app/permissions'
import { moduleFeatureKeyMap } from '../../app/navigation'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'

type LauncherContext = {
  openSearch: () => void
  openSettings?: (tab?: SettingsModalTab) => void
}

interface DailyTaskCard {
  id: string
  module: PermissionModule
  path: string
  title: string
  subtitle: string
  badge: string
  icon: typeof BookOpen
  priority: number
}

interface StudioCard {
  id: string
  module?: PermissionModule
  path?: string
  onAction?: () => void
  label: string
  hint: string
  icon: typeof BookOpen
  accent: string
}

function hasAccess(boot: BootstrapData, module: PermissionModule): boolean {
  const feature = moduleFeatureKeyMap[module]
  if (feature && !tenantFeatureEnabled(boot, feature)) return false
  if (module === 'keuangan') {
    return canAccessModule(boot, 'keuangan', 'view') || canAccessModule(boot, 'keuangan', 'kas_kelas')
  }
  return canAccessModule(boot, module)
}

export default function HomeLauncherPage({ boot }: { boot: BootstrapData }) {
  const navigate = useNavigate()
  const { openSettings } = useOutletContext<LauncherContext>()
  const [speaking, setSpeaking] = useState(false)
  const [aiPrompt, setAiPrompt] = useState('')

  const canEksekutif = hasAccess(boot, 'eksekutif')
  const canSettings = hasAccess(boot, 'settings')
  const canAi = hasAccess(boot, 'ai_studio')
  const isKepsek = Boolean(boot.user.jabatan?.is_kepsek)
  const isWaka = Boolean(boot.user.jabatan?.is_waka)
  const isWali = Boolean(boot.user.jabatan?.is_wali)
  const role = boot.user.role
  const roleLabel = boot.user.jabatan?.label ?? role

  const eksekutifQuery = useQuery({
    queryKey: ['eksekutif-summary'],
    queryFn: async () => (await apiFetch<ExecutiveSummary>('/eksekutif/summary')).data,
    enabled: canEksekutif,
    staleTime: 60_000,
  })

  const onboardingQuery = useQuery({
    queryKey: ['settings-onboarding-status'],
    queryFn: async () => (await apiFetch<OnboardingStatus>('/settings/onboarding-status')).data,
    enabled: canSettings,
    staleTime: 120_000,
  })

  const kpis = eksekutifQuery.data?.kpis
  const ewsTop = (eksekutifQuery.data?.ews_radar ?? []).slice(0, 3)
  const onboarding = onboardingQuery.data

  const currentHour = new Date().getHours()
  const greeting = currentHour < 11
    ? 'Selamat pagi'
    : currentHour < 15
      ? 'Selamat siang'
      : currentHour < 18
        ? 'Selamat sore'
        : 'Selamat malam'

  // Temporal context for attendance so 0 at 05:24 AM is not presented as an error
  const attendancePhase = useMemo(() => {
    if (!kpis) return null
    if (kpis.gtk_hadir_hari_ini === 0 && currentHour < 7) {
      return {
        status: 'not_started' as const,
        label: 'Belum mulai',
        sentence: `Presensi GTK hari ini belum dimulai (${kpis.total_guru} GTK terdaftar).`,
      }
    }
    if (currentHour < 15) {
      return {
        status: 'in_progress' as const,
        label: `${kpis.gtk_hadir_hari_ini}/${kpis.total_guru}`,
        sentence: `Presensi berjalan: ${kpis.gtk_hadir_hari_ini} dari ${kpis.total_guru} GTK tercatat hadir.`,
      }
    }
    return {
      status: 'completed' as const,
      label: `${kpis.gtk_hadir_hari_ini}/${kpis.total_guru}`,
      sentence: `Rekap hari ini: ${kpis.gtk_hadir_hari_ini} dari ${kpis.total_guru} GTK tercatat hadir.`,
    }
  }, [currentHour, kpis])

  // Proactive Morning Briefing built from REAL authorized data
  const briefingText = useMemo(() => {
    const parts: string[] = [`${greeting}, ${boot.user.nama}.`]
    if (kpis && attendancePhase) {
      parts.push(attendancePhase.sentence)
      if (ewsTop.length > 0) {
        parts.push(`Terdapat ${eksekutifQuery.data?.ews_radar.length ?? ewsTop.length} siswa pada radar perhatian (EWS).`)
      }
      if (kpis.disposisi_aktif > 0) {
        parts.push(`${kpis.disposisi_aktif} disposisi surat aktif menunggu tindak lanjut.`)
      }
      if ((role === 'bendahara' || isKepsek) && kpis.saldo_institusi > 0) {
        parts.push(`Saldo kas institusi saat ini ${formatRupiah(kpis.saldo_institusi)} dengan serapan RKAS ${kpis.serapan_rkas}%.`)
      }
    } else if (role === 'bk') {
      parts.push('Fokus hari ini: tinjau radar kehadiran siswa, jadwal sesi konseling, dan tindak lanjut pembinaan di brankas terenkripsi.')
    } else if (role === 'bendahara') {
      parts.push('Fokus hari ini: catat transaksi harian BKU, verifikasi bukti belanja, dan pantau pembayaran siswa.')
    } else if (role === 'guru' && isWali) {
      parts.push('Fokus hari ini: cek kehadiran kelas perwalian, isi jurnal mengajar harian, dan lanjutkan perangkat ajar Anda.')
    } else if (role === 'guru') {
      parts.push('Fokus hari ini: buka jadwal mengajar, isi jurnal kelas, dan siapkan perangkat atau asesmen untuk kelas yang Anda ampu.')
    } else {
      parts.push(`Anda masuk sebagai ${roleLabel} di ${boot.school.nama}. Pilih pekerjaan utama hari ini di bawah.`)
    }
    return parts.join(' ')
  }, [attendancePhase, boot.school.nama, boot.user.nama, eksekutifQuery.data?.ews_radar.length, ewsTop.length, greeting, isKepsek, isWali, kpis, role, roleLabel])

  // Practitioner-language Daily Tasks (Max 4, strictly filtered by RBAC)
  const dailyTasks = useMemo<DailyTaskCard[]>(() => {
    const candidates: DailyTaskCard[] = [
      {
        id: 'eksekutif',
        module: 'eksekutif',
        path: '/eksekutif',
        title: 'Pantau Kehadiran & Radar Peringatan Dini',
        subtitle: kpis
          ? `${kpis.gtk_hadir_hari_ini}/${kpis.total_guru} GTK hadir · ${eksekutifQuery.data?.ews_radar.length ?? 0} siswa dalam pantauan EWS.`
          : 'Lihat ringkasan kehadiran sekolah, mutu pembelajaran, dan tindak lanjut prioritas.',
        badge: 'Pimpinan',
        icon: LayoutDashboard,
        priority: isKepsek || isWaka ? 1 : 6,
      },
      {
        id: 'presensi',
        module: 'presensi',
        path: '/presensi',
        title: isWali ? 'Cek Kehadiran Kelas Perwalian Hari Ini' : 'Pantau Presensi & Radar KBM Hari Ini',
        subtitle: 'Periksa siswa hadir, sakit, izin, atau alpa serta tindak lanjuti laporan gerbang.',
        badge: 'Rutin Harian',
        icon: QrCode,
        priority: isWali || role === 'guru' || role === 'kesiswaan' ? 1 : 3,
      },
      {
        id: 'elearning',
        module: 'elearning',
        path: '/elearning',
        title: 'Buka Jadwal Mengajar & Materi Kelas',
        subtitle: 'Lihat kelas yang diampu hari ini, isi jurnal KBM, dan bagikan tugas/LKPD.',
        badge: 'KBM Harian',
        icon: CalendarRange,
        priority: role === 'guru' ? 2 : 7,
      },
      {
        id: 'kurikulum',
        module: 'kurikulum',
        path: '/kurikulum',
        title: 'Susun Perangkat Ajar (CP, TP, Modul Ajar)',
        subtitle: 'Lanjutkan rantai perencanaan pembelajaran per jenjang tanpa mengulang per kelas paralel.',
        badge: 'Pedagogi',
        icon: BookOpen,
        priority: role === 'guru' || isWaka ? 3 : 8,
      },
      {
        id: 'bk',
        module: 'bk',
        path: '/bk',
        title: 'Buka Brankas Konseling & Pendampingan Siswa',
        subtitle: 'Catat sesi konseling rahasia, pantau alpa beruntun, dan kelola mediasi restoratif.',
        badge: 'Pastoral & BK',
        icon: HeartHandshake,
        priority: role === 'bk' ? 1 : 9,
      },
      {
        id: 'keuangan-institusi',
        module: 'keuangan_institusi',
        path: '/keuangan-institusi',
        title: 'Catat Buku Kas Umum (BKU) & Belanja Harian',
        subtitle: 'Input transaksi harian BOSP/institusi, bukti kuitansi, dan pantau serapan RKAS.',
        badge: 'Keuangan BOSP',
        icon: Landmark,
        priority: role === 'bendahara' ? 1 : 7,
      },
      {
        id: 'keuangan',
        module: 'keuangan',
        path: '/keuangan',
        title: 'Layani Pembayaran & Cek Tagihan Siswa',
        subtitle: 'Catat pembayaran harian di kasir, deposit, dan laporan tunggakan siswa.',
        badge: 'Kasir Harian',
        icon: Wallet,
        priority: role === 'bendahara' ? 2 : 8,
      },
      {
        id: 'operasional',
        module: 'operasional',
        path: '/operasional',
        title: 'Kelola Surat Masuk, Disposisi & Layanan Harian',
        subtitle: kpis && kpis.disposisi_aktif > 0
          ? `${kpis.disposisi_aktif} disposisi aktif menunggu tindak lanjut tata usaha.`
          : 'Catat tata naskah dinas, layanan UKS, tahfidz, dan operasional harian sekolah.',
        badge: 'Tata Usaha',
        icon: FileText,
        priority: role === 'admin' ? 2 : 5,
      },
      {
        id: 'master',
        module: 'master',
        path: '/master',
        title: 'Verifikasi Data Siswa, GTK & Rombel',
        subtitle: onboarding && !onboarding.is_complete
          ? `Kesiapan data awal tahun ${onboarding.percent}% (${onboarding.completed}/${onboarding.total} tahap selesai).`
          : 'Periksa kelengkapan identitas siswa, guru, kelas, dan mata pelajaran.',
        badge: 'Data Pokok',
        icon: Users,
        priority: role === 'admin' ? 3 : 10,
      },
    ]

    return candidates
      .filter((t) => hasAccess(boot, t.module))
      .sort((a, b) => a.priority - b.priority)
      .slice(0, 4)
  }, [boot, eksekutifQuery.data?.ews_radar.length, isKepsek, isWaka, isWali, kpis, onboarding, role])

  // Right Studio Cards (NotebookLM style tinted artifact launchers, strictly RBAC-filtered)
  const studioCards = useMemo<StudioCard[]>(() => {
    const list: StudioCard[] = [
      {
        id: 'studio-modul',
        module: 'kurikulum',
        path: '/kurikulum',
        label: 'Modul Ajar & LKPD',
        hint: 'Perangkat ajar per jenjang',
        icon: BookOpen,
        accent: 'bg-violet-500/10 text-violet-700 dark:text-violet-300',
      },
      {
        id: 'studio-cbt',
        module: 'cbt',
        path: '/cbt',
        label: 'Bank Soal & Ujian CBT',
        hint: 'Susun soal & jadwal ujian',
        icon: MonitorCheck,
        accent: 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
      },
      {
        id: 'studio-ai',
        module: 'ai_studio',
        path: '/ai-studio',
        label: 'Slide & Media AI',
        hint: 'Co-pilot bahan ajar & prompt',
        icon: Sparkles,
        accent: 'bg-teal-500/10 text-teal-700 dark:text-teal-300',
      },
      {
        id: 'studio-rapor',
        module: 'rapor',
        path: '/rapor',
        label: 'Nilai, Leger & Rapor',
        hint: 'Input capaian & cetak rapor',
        icon: Award,
        accent: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
      },
      {
        id: 'studio-bku',
        module: 'keuangan_institusi',
        path: '/keuangan-institusi',
        label: 'Lembar BKU & SPJ',
        hint: 'Kas harian & serapan RKAS',
        icon: Landmark,
        accent: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
      },
      {
        id: 'studio-surat',
        module: 'operasional',
        path: '/operasional',
        label: 'Surat Dinas & Arsip',
        hint: 'Penomoran & disposisi digital',
        icon: FileText,
        accent: 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
      },
    ]

    const allowed = list.filter((c) => !c.module || hasAccess(boot, c.module)).slice(0, 5)
    if (canSettings && openSettings) {
      allowed.push({
        id: 'studio-settings',
        onAction: () => openSettings('profil'),
        label: 'Pengaturan Awal Tahun',
        hint: 'Identitas, regulasi, & periode',
        icon: Settings,
        accent: 'bg-black/[0.06] text-[var(--text)] dark:bg-white/[0.08]',
      })
    }
    return allowed
  }, [boot, canSettings, openSettings])

  const toggleSpeak = () => {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return
    if (speaking) {
      window.speechSynthesis.cancel()
      setSpeaking(false)
      return
    }
    window.speechSynthesis.cancel()
    const utter = new SpeechSynthesisUtterance(briefingText)
    utter.lang = 'id-ID'
    utter.rate = 1.02
    utter.onend = () => setSpeaking(false)
    utter.onerror = () => setSpeaking(false)
    setSpeaking(true)
    window.speechSynthesis.speak(utter)
  }

  const handleAiSubmit = (e: FormEvent) => {
    e.preventDefault()
    const text = aiPrompt.trim()
    if (text) {
      try { sessionStorage.setItem('nos.pendingAiPrompt', text) } catch { /* ignore */ }
    }
    navigate('/ai-studio')
  }

  const periodText = [boot.period?.tahun, boot.period?.semester].filter(Boolean).join(' · ') || 'Periode Aktif'

  return (
    <TriPanelWorkspace
      leftTitle="Konteks Hari Ini"
      rightTitle="Studio Cepat"
      leftCollapsedIcons={
        <>
          <span
            title={`Periode: ${periodText}`}
            className="flex h-8 w-8 items-center justify-center rounded-xl bg-black/[0.04] text-[10px] font-bold text-[var(--muted)] dark:bg-white/[0.06]"
          >
            TP
          </span>
          {kpis && (
            <Link
              to="/eksekutif"
              title={`GTK Hadir: ${kpis.gtk_hadir_hari_ini}/${kpis.total_guru}`}
              className="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 transition hover:bg-teal-nos hover:text-white dark:text-teal-300"
            >
              <Users size={15} />
            </Link>
          )}
          {ewsTop.length > 0 && (
            <Link
              to="/eksekutif"
              title={`${ewsTop.length} siswa pada radar EWS`}
              className="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 transition hover:bg-amber-500 hover:text-white dark:text-amber-400"
            >
              <AlertTriangle size={15} />
            </Link>
          )}
          {canSettings && (
            <Link
              to="/pengaturan?tab=setup"
              title={onboarding?.is_complete ? 'Setup awal tahun lengkap' : `Setup awal tahun (${onboarding?.percent ?? 0}%)`}
              className="flex h-8 w-8 items-center justify-center rounded-xl bg-black/[0.04] text-[var(--muted)] transition hover:bg-black/10 hover:text-[var(--text)] dark:bg-white/[0.06]"
            >
              <CheckCircle2 size={15} />
            </Link>
          )}
        </>
      }
      rightCollapsedIcons={
        <>
          {studioCards.map((card) => {
            const Icon = card.icon
            const cls = cn('flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition hover:scale-105', card.accent)
            return card.path ? (
              <Link key={`rail-${card.id}`} to={card.path} title={card.label} className={cls}>
                <Icon size={15} />
              </Link>
            ) : (
              <button key={`rail-${card.id}`} type="button" onClick={card.onAction} title={card.label} className={cls}>
                <Icon size={15} />
              </button>
            )
          })}
        </>
      }
      summaryTitle={`Sapaan Pagi · ${roleLabel}`}
      summaryActions={
        <button
          type="button"
          onClick={toggleSpeak}
          aria-label={speaking ? 'Hentikan suara' : 'Bacakan sapaan pagi'}
          className="inline-flex cursor-pointer items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] transition hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
        >
          {speaking ? <VolumeX size={13} /> : <Volume2 size={13} />}
          <span>{speaking ? 'Berhenti' : 'Dengar'}</span>
        </button>
      }
      summaryCard={
        <p className="text-xs leading-relaxed text-[var(--text)]/85">{briefingText}</p>
      }
      leftContent={
        <div className="space-y-4">
          {/* Active Role & Period Context */}
          <div className="rounded-xl bg-black/[0.025] p-3 dark:bg-white/[0.04]">
            <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Periode Berjalan</div>
            <div className="mt-0.5 text-xs font-bold text-[var(--text)]">{periodText}</div>
            <div className="mt-1 text-[11px] text-[var(--muted)]">{roleLabel}</div>
          </div>

          {/* Real KPI Snapshot (only for authorized roles) */}
          {kpis && (
            <div className="space-y-2">
              <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Denyut Sekolah Hari Ini</div>
              <div className="grid grid-cols-2 gap-2">
                <StatPill label="GTK Hadir" value={attendancePhase?.label ?? `${kpis.gtk_hadir_hari_ini}/${kpis.total_guru}`} />
                <StatPill label="Siswa Aktif" value={String(kpis.total_siswa)} />
                <StatPill label="Disposisi" value={String(kpis.disposisi_aktif)} />
                <StatPill label="Remedial" value={String(kpis.remedial_aktif)} />
              </div>
            </div>
          )}

          {/* EWS Radar Top 3 */}
          {ewsTop.length > 0 && (
            <div className="space-y-2">
              <div className="flex items-center justify-between">
                <span className="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">
                  Perlu Perhatian (EWS)
                </span>
                <Link to="/eksekutif" className="text-[11px] font-semibold text-teal-700 hover:underline dark:text-teal-300">
                  Semua
                </Link>
              </div>
              <div className="space-y-1.5">
                {ewsTop.map((item) => (
                  <Link
                    key={item.id_siswa}
                    to="/eksekutif"
                    className="flex items-start gap-2 rounded-xl border border-[var(--border)] p-2.5 text-xs transition hover:border-amber-500/40"
                  >
                    <AlertTriangle size={14} className="mt-0.5 shrink-0 text-amber-600 dark:text-amber-400" />
                    <div className="min-w-0 flex-1">
                      <div className="truncate font-semibold text-[var(--text)]">{item.nama_siswa}</div>
                      <div className="truncate text-[11px] text-[var(--muted)]">{item.nama_kelas} · {item.sinyal_text}</div>
                    </div>
                  </Link>
                ))}
              </div>
            </div>
          )}

          {/* Setup Readiness (only for Admin / Kepsek if not 100%) */}
          {canSettings && onboarding && !onboarding.is_complete && (
            <div className="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 space-y-2">
              <div className="flex items-center justify-between text-xs font-bold text-amber-800 dark:text-amber-200">
                <span>Setup Awal Tahun</span>
                <span>{onboarding.percent}%</span>
              </div>
              <div className="h-1.5 w-full overflow-hidden rounded-full bg-amber-500/20">
                <div className="h-full rounded-full bg-amber-600" style={{ width: `${onboarding.percent}%` }} />
              </div>
              <Link
                to="/pengaturan?tab=setup"
                className="inline-flex items-center gap-1 text-[11px] font-bold text-amber-800 hover:underline dark:text-amber-200"
              >
                <span>Lanjutkan Setup ({onboarding.completed}/{onboarding.total})</span>
                <ArrowRight size={12} />
              </Link>
            </div>
          )}

          {canSettings && onboarding?.is_complete && (
            <div className="flex items-center gap-2 rounded-xl bg-emerald-500/10 px-3 py-2 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
              <CheckCircle2 size={14} />
              <span>Konfigurasi awal tahun lengkap</span>
            </div>
          )}
        </div>
      }
      rightContent={
        <div className="space-y-2.5">
          <p className="text-[11px] leading-relaxed text-[var(--muted)]">
            Pintasan cepat membuat atau mencetak dokumen sesuai kewenangan Anda.
          </p>
          <div className="space-y-2">
            {studioCards.map((card) => {
              const Icon = card.icon
              const body = (
                <>
                  <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-xl', card.accent)}>
                    <Icon size={17} />
                  </span>
                  <div className="min-w-0 flex-1 text-left">
                    <div className="truncate text-xs font-bold text-[var(--text)]">{card.label}</div>
                    <div className="truncate text-[11px] text-[var(--muted)]">{card.hint}</div>
                  </div>
                </>
              )
              const cls = 'flex w-full cursor-pointer items-center gap-3 rounded-xl border border-[var(--border)] bg-black/[0.015] p-2.5 transition hover:border-teal-500/40 hover:bg-black/[0.03] dark:bg-white/[0.025] dark:hover:bg-white/[0.05]'
              return card.path ? (
                <Link key={card.id} to={card.path} className={cls}>{body}</Link>
              ) : (
                <button key={card.id} type="button" onClick={card.onAction} className={cls}>{body}</button>
              )
            })}
          </div>
        </div>
      }
      promptBar={canAi ? (
        <form onSubmit={handleAiSubmit} className="flex items-center gap-2 rounded-full border border-[var(--border)] bg-black/[0.02] px-3.5 py-1.5 dark:bg-white/[0.03]">
          <Sparkles size={15} className="shrink-0 text-teal-600 dark:text-teal-300" />
          <input
            value={aiPrompt}
            onChange={(e) => setAiPrompt(e.target.value)}
            placeholder="Minta bantuan Asisten NOS (mis. buat LKPD, kisi-kisi HOTS, atau draf surat)…"
            className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
          />
          <button
            type="submit"
            aria-label="Kirim ke Asisten NOS"
            className="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full bg-teal-nos text-white transition hover:bg-teal-700"
          >
            <Send size={14} />
          </button>
        </form>
      ) : undefined}
    >
      {/* Center Panel Main Content: Focused Daily Tasks */}
      <div className="space-y-4">
        <div>
          <h1 className="text-lg font-bold tracking-tight text-[var(--text)] sm:text-xl">
            Fokus Pekerjaan Hari Ini
          </h1>
          <p className="mt-0.5 text-xs text-[var(--muted)]">
            Tugas rutin utama sesuai peran Anda. Layanan periodik &amp; modul lain tertata di ikon 9-titik kanan atas.
          </p>
        </div>

        <div className="grid gap-3 sm:grid-cols-2">
          {dailyTasks.map((task) => {
            const Icon = task.icon
            return (
              <Link
                key={task.id}
                to={task.path}
                className="group flex flex-col justify-between gap-3 rounded-2xl border border-[var(--border)] bg-black/[0.015] p-4 transition hover:border-teal-500/40 hover:bg-black/[0.03] dark:bg-white/[0.02] dark:hover:bg-white/[0.04]"
              >
                <div className="flex items-start justify-between gap-2">
                  <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 transition group-hover:bg-teal-nos group-hover:text-white dark:text-teal-300">
                    <Icon size={19} />
                  </span>
                  <span className="rounded-full bg-black/[0.05] px-2.5 py-0.5 text-[10px] font-bold text-[var(--muted)] dark:bg-white/[0.07]">
                    {task.badge}
                  </span>
                </div>
                <div>
                  <div className="text-sm font-bold leading-snug text-[var(--text)]">{task.title}</div>
                  <p className="mt-1 text-xs leading-relaxed text-[var(--muted)]">{task.subtitle}</p>
                </div>
                <div className="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 dark:text-teal-300">
                  <span>Buka ruang kerja</span>
                  <ArrowRight size={13} className="transition-transform group-hover:translate-x-0.5" />
                </div>
              </Link>
            )
          })}
        </div>
      </div>
    </TriPanelWorkspace>
  )
}

function StatPill({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] px-2.5 py-2 dark:bg-white/[0.025]">
      <div className="text-[10px] font-medium text-[var(--muted)]">{label}</div>
      <div className="mt-0.5 text-sm font-extrabold text-[var(--text)]">{value}</div>
    </div>
  )
}
