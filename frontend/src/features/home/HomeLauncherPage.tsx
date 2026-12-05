import { useMemo, useState, type FormEvent } from 'react'
import { Link, useNavigate, useOutletContext } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import {
  AlertTriangle, ArrowRight, Award, BookOpen, Building2, CalendarRange, CheckCircle2,
  FileText, Globe2, Handshake, HeartHandshake, Landmark, LayoutDashboard, MonitorCheck,
  QrCode, Send, Settings, ShieldAlert, Sparkles, Trophy, Users, Volume2, VolumeX, Wallet,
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

type DutyKey =
  | 'semua'
  | 'pimpinan'
  | 'mengajar'
  | 'perwalian'
  | 'pembina'
  | 'tu'
  | 'keuangan'
  | 'bk'
  | 'admin'

interface DailyTaskCard {
  id: string
  duty: Exclude<DutyKey, 'semua'>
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
  const [selectedDuty, setSelectedDuty] = useState<DutyKey>('semua')

  const groups = boot.user.groups ?? []
  const jabatanIds = boot.user.jabatan?.ids ?? []
  const wakaBidang = boot.user.jabatan?.waka_bidang ?? []
  const role = boot.user.role

  const canEksekutif = hasAccess(boot, 'eksekutif')
  const canSettings = hasAccess(boot, 'settings')
  const canAi = hasAccess(boot, 'ai_studio')

  // Composable multi-role flags (supports concurrent duties on a single account)
  const isKepsek = Boolean(boot.user.jabatan?.is_kepsek)
  const isWaka = Boolean(boot.user.jabatan?.is_waka) || wakaBidang.length > 0
  const isWali = Boolean(boot.user.jabatan?.is_wali) || jabatanIds.includes(4)
  const isGuruWali = Boolean(boot.user.jabatan?.is_guru_wali)
  const isKtu = Boolean(boot.user.jabatan?.is_ktu) || role === 'ktu' || groups.includes('ktu') || groups.includes('tu') || jabatanIds.includes(6)
  const isAdmin = role === 'admin' || groups.includes('admin')
  const isGuru = groups.includes('guru') || role === 'guru' || Boolean(boot.user.permissions.kurikulum?.teach) || Boolean(boot.user.permissions.elearning?.teach)
  const isBk = groups.includes('bk') || role === 'bk' || Boolean(boot.user.permissions.bk?.read_confidential) || Boolean(boot.user.permissions.kesiswaan?.tppk_confidential)
  const isBendahara = groups.includes('bendahara') || role === 'bendahara' || Boolean(boot.user.permissions.keuangan_institusi?.input)
  const isPembina = groups.includes('pembina') || jabatanIds.includes(5) || Boolean(boot.user.permissions.operasional?.tahfidz) || hasAccess(boot, 'kesiswaan')

  const dutyBadges = useMemo(() => {
    const badges: Array<{ key: Exclude<DutyKey, 'semua'>; label: string }> = []
    if (isKepsek) badges.push({ key: 'pimpinan', label: 'Kepala Satuan' })
    if (wakaBidang.includes('waka_kurikulum')) badges.push({ key: 'pimpinan', label: 'Waka Kurikulum' })
    if (wakaBidang.includes('waka_kesiswaan')) badges.push({ key: 'pimpinan', label: 'Waka Kesiswaan' })
    if (wakaBidang.includes('waka_sarpras')) badges.push({ key: 'pimpinan', label: 'Waka Sarpras' })
    if (wakaBidang.includes('waka_humas')) badges.push({ key: 'pimpinan', label: 'Waka Humas' })
    if (isWaka && wakaBidang.length === 0) badges.push({ key: 'pimpinan', label: 'Wakil Kepala' })
    if (isWali) badges.push({ key: 'perwalian', label: 'Wali Kelas' })
    if (isGuruWali) badges.push({ key: 'perwalian', label: 'Guru Wali' })
    if (isGuru) badges.push({ key: 'mengajar', label: 'Guru Bidang Studi' })
    if (isKtu) badges.push({ key: 'tu', label: 'Kepala TU / Adm' })
    if (isPembina) badges.push({ key: 'pembina', label: 'Pembina' })
    if (isBk) badges.push({ key: 'bk', label: 'BK / TPPK' })
    if (isBendahara) badges.push({ key: 'keuangan', label: 'Bendahara' })
    if (isAdmin) badges.push({ key: 'admin', label: 'Admin Sistem' })
    return badges
  }, [isAdmin, isBendahara, isBk, isGuru, isGuruWali, isKepsek, isKtu, isPembina, isWaka, isWali, wakaBidang])

  const roleLabel = dutyBadges.length > 0
    ? dutyBadges.map((b) => b.label).join(' · ')
    : (boot.user.jabatan?.label ?? role)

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

  // Temporal context for attendance so 0 before school starts is not presented as an error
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
      if ((isBendahara || isKepsek) && kpis.saldo_institusi > 0) {
        parts.push(`Saldo kas institusi saat ini ${formatRupiah(kpis.saldo_institusi)} dengan serapan RKAS ${kpis.serapan_rkas}%.`)
      }
    } else {
      parts.push(`Anda masuk dengan peran aktif: ${roleLabel} di ${boot.school.nama}.`)
      if (isGuru) parts.push('Seluruh perangkat ajar & jadwal lintas mapel tergabung dalam satu ruang kerja.')
      if (isWali) parts.push('Pantau kehadiran kelas perwalian dan kelengkapan nilai rombel Anda.')
      if (isKtu) parts.push('Periksa agenda surat masuk, disposisi, dan administrasi kepegawaian.')
      if (isBk) parts.push('Tinjau radar kehadiran siswa dan layanan konseling terenkripsi.')
    }
    return parts.join(' ')
  }, [attendancePhase, boot.school.nama, boot.user.nama, eksekutifQuery.data?.ews_radar.length, ewsTop.length, greeting, isBendahara, isBk, isGuru, isKepsek, isKtu, isWali, kpis, roleLabel])

  // Composable Multi-Role Tasks: gathers tasks from ALL active duties on this account
  const allDailyTasks = useMemo<DailyTaskCard[]>(() => {
    const candidates: DailyTaskCard[] = []

    // 1. Pimpinan (Kepsek & Waka per bidang)
    if (isKepsek || isWaka) {
      candidates.push({
        id: 'pimpinan-eksekutif',
        duty: 'pimpinan',
        module: 'eksekutif',
        path: '/eksekutif',
        title: 'Pantau Kehadiran, Mutu & Radar EWS Sekolah',
        subtitle: kpis
          ? `${attendancePhase?.label ?? `${kpis.gtk_hadir_hari_ini}/${kpis.total_guru}`} GTK · ${eksekutifQuery.data?.ews_radar.length ?? 0} siswa dalam pantauan EWS.`
          : 'Lihat ringkasan kehadiran sekolah, mutu pembelajaran, dan tindak lanjut prioritas.',
        badge: isKepsek ? 'Kepala Sekolah' : 'Pimpinan',
        icon: LayoutDashboard,
        priority: 1,
      })
    }
    if (isWaka && (wakaBidang.length === 0 || wakaBidang.includes('waka_kurikulum'))) {
      candidates.push({
        id: 'waka-kurikulum',
        duty: 'pimpinan',
        module: 'kurikulum',
        path: '/kurikulum?tab=beban',
        title: 'Supervisi Perangkat, Beban 24 JTM & Unlock Nilai',
        subtitle: 'Pantau kesiapan perangkat ajar guru, jadwal KBM, dan review pengajuan buka kunci rapor.',
        badge: 'Waka Kurikulum',
        icon: BookOpen,
        priority: 2,
      })
    }
    if (isWaka && (wakaBidang.length === 0 || wakaBidang.includes('waka_kesiswaan'))) {
      candidates.push({
        id: 'waka-kesiswaan',
        duty: 'pimpinan',
        module: 'kesiswaan',
        path: '/kesiswaan',
        title: 'Kelola Kesiswaan, Disiplin Positif & Ekstrakurikuler',
        subtitle: 'Pantau presensi gerbang, kegiatan OSIS/OSIM, prestasi, dan layanan peserta didik.',
        badge: 'Waka Kesiswaan',
        icon: Trophy,
        priority: 3,
      })
    }
    if (isWaka && (wakaBidang.length === 0 || wakaBidang.includes('waka_sarpras'))) {
      candidates.push({
        id: 'waka-sarpras',
        duty: 'pimpinan',
        module: 'sarpras',
        path: '/sarpras',
        title: 'Kelola Inventaris Aset QR & Pemeliharaan Ruang',
        subtitle: 'Atur penautan ruang kelas, peminjaman lab/ruang CBT, dan pemeliharaan aset sekolah.',
        badge: 'Waka Sarpras',
        icon: Building2,
        priority: 3,
      })
    }
    if (isWaka && (wakaBidang.length === 0 || wakaBidang.includes('waka_humas'))) {
      candidates.push({
        id: 'waka-humas',
        duty: 'pimpinan',
        module: 'humas',
        path: '/humas',
        title: 'Kelola Kemitraan DUDI, Komite & Website Publik',
        subtitle: 'Pantau MoU, PKL, kanal alumni IKAMA, dan publikasi berfilter Parental Consent.',
        badge: 'Waka Humas',
        icon: Handshake,
        priority: 3,
      })
    }

    // 2. Mengajar Bidang Studi (supports multiple subjects & parallel classes)
    if (isGuru) {
      candidates.push(
        {
          id: 'guru-elearning',
          duty: 'mengajar',
          module: 'elearning',
          path: '/elearning',
          title: 'Buka Jadwal Mengajar & Isi Jurnal KBM Hari Ini',
          subtitle: 'Satu ruang kerja untuk seluruh mata pelajaran dan kelas paralel yang Anda ampu.',
          badge: 'Mengajar Harian',
          icon: CalendarRange,
          priority: 2,
        },
        {
          id: 'guru-kurikulum',
          duty: 'mengajar',
          module: 'kurikulum',
          path: '/kurikulum',
          title: 'Susun Perangkat Ajar 13 Tahap (Per Jenjang / Mapel)',
          subtitle: 'Kelola CP, TP/ATP, PROTA/PROMES, dan Modul Ajar tanpa duplikasi kelas paralel.',
          badge: 'Pedagogi',
          icon: BookOpen,
          priority: 3,
        },
        {
          id: 'guru-cbt',
          duty: 'mengajar',
          module: 'cbt',
          path: '/cbt?tab=kisikisi',
          title: 'Susun Kisi-Kisi, Bank Soal CBT & Koreksi Esai (HITL)',
          subtitle: 'Pastikan setiap butir soal terikat TP dan sahkan rekomendasi skor esai dari AI.',
          badge: 'Asesmen CBT',
          icon: MonitorCheck,
          priority: 4,
        },
        {
          id: 'guru-rapor',
          duty: 'mengajar',
          module: 'rapor',
          path: '/rapor?tab=nilai',
          title: 'Input Nilai Sumatif & Program Remedial Terarah',
          subtitle: 'Rekap capaian LM/SAS berbasis KKTP dan tindak lanjut siswa yang perlu penguatan.',
          badge: 'Penilaian',
          icon: Award,
          priority: 5,
        },
      )
    }

    // 3. Perwalian (Wali Kelas vs Guru Wali)
    if (isWali) {
      candidates.push(
        {
          id: 'wali-presensi',
          duty: 'perwalian',
          module: 'presensi',
          path: '/presensi',
          title: 'Cek Kehadiran Kelas Perwalian Hari Ini',
          subtitle: 'Periksa siswa hadir, sakit, izin, atau alpa serta tindak lanjuti laporan gerbang.',
          badge: 'Wali Kelas',
          icon: QrCode,
          priority: 1,
        },
        {
          id: 'wali-rapor',
          duty: 'perwalian',
          module: 'rapor',
          path: '/rapor?tab=wali',
          title: 'Pantau Kelengkapan Nilai, Leger & Catatan Wali Kelas',
          subtitle: 'Cek setoran nilai seluruh guru mapel pada rombel asuh dan susun narasi rapor.',
          badge: 'Wali Kelas',
          icon: Award,
          priority: 4,
        },
      )
    }
    if (isGuruWali) {
      candidates.push({
        id: 'guru-wali-pendampingan',
        duty: 'perwalian',
        module: 'bk',
        path: '/bk?tab=kedisiplinan',
        title: 'Catat Pendampingan Murid Bimbingan (Guru Wali)',
        subtitle: 'Dokumentasikan perkembangan belajar & karakter murid bimbingan sesuai Permendikdasmen 11/2025.',
        badge: 'Guru Wali',
        icon: HeartHandshake,
        priority: 3,
      })
    }

    // 4. Pembina (OSIS / Ekskul / Tahfidz)
    if (isPembina) {
      candidates.push({
        id: 'pembina-kesiswaan',
        duty: 'pembina',
        module: 'kesiswaan',
        path: '/kesiswaan',
        title: 'Kelola Kegiatan Pembinaan OSIS, Ekskul & Talenta',
        subtitle: 'Catat presensi kegiatan pembinaan, program kerja ekstrakurikuler, dan prestasi.',
        badge: 'Pembina',
        icon: Trophy,
        priority: 4,
      })
      if (boot.user.permissions.operasional?.tahfidz) {
        candidates.push({
          id: 'pembina-tahfidz',
          duty: 'pembina',
          module: 'operasional',
          path: '/operasional?tab=tahfidz',
          title: 'Catat Setoran Tahfidz & Pembinaan Karakter',
          subtitle: 'Pantau capaian hafalan dan pembinaan karakter harian peserta didik.',
          badge: 'Pembina Tahfidz',
          icon: BookOpen,
          priority: 5,
        })
      }
    }

    // 5. Tata Usaha / Admin TU
    if (isKtu || isAdmin) {
      candidates.push({
        id: 'tu-surat',
        duty: 'tu',
        module: 'operasional',
        path: '/operasional?tab=surat',
        title: 'Kelola Surat Masuk, Penomoran Otomatis & Disposisi',
        subtitle: kpis && kpis.disposisi_aktif > 0
          ? `${kpis.disposisi_aktif} disposisi aktif menunggu tindak lanjut tata usaha.`
          : 'Catat tata naskah dinas, kode arsip otomatis, TTE QR, dan akreditasi BAN-PDM.',
        badge: 'Tata Usaha',
        icon: FileText,
        priority: isKtu ? 1 : 3,
      })
      candidates.push({
        id: 'tu-sdm',
        duty: 'tu',
        module: 'sdm',
        path: '/sdm',
        title: 'Kelola HRIS PTK (DUK, KGB, Cuti & Presensi GTK)',
        subtitle: 'Pantau kehadiran pegawai, pengingat KGB/pangkat, dan administrasi kepegawaian.',
        badge: 'HRIS / TU',
        icon: Users,
        priority: isKtu ? 2 : 6,
      })
    }

    // 6. BK & Brankas TPPK
    if (isBk) {
      candidates.push(
        {
          id: 'bk-konseling',
          duty: 'bk',
          module: 'bk',
          path: '/bk?tab=konseling',
          title: 'Buka Catatan Konseling & Pembinaan Restoratif',
          subtitle: 'Layanan BK terenkripsi AES-256 tanpa hapus fisik sesuai UU PDP No. 27/2022.',
          badge: 'Konselor BK',
          icon: HeartHandshake,
          priority: 1,
        },
        {
          id: 'bk-tppk',
          duty: 'bk',
          module: 'bk',
          path: '/bk?tab=tppk',
          title: 'Tinjau Brankas Tiket Rahasia TPPK & Sinyal SOS',
          subtitle: 'Penanganan aduan kekerasan terlindungi (Permendikdasmen 6/2026 & Stealth SOS).',
          badge: 'Brankas SENS',
          icon: ShieldAlert,
          priority: 2,
        },
      )
    }

    // 7. Keuangan BOSP & Kasir
    if (isBendahara || isKepsek) {
      candidates.push(
        {
          id: 'fin-bku',
          duty: 'keuangan',
          module: 'keuangan_institusi',
          path: '/keuangan-institusi?tab=bku',
          title: isKepsek && !isBendahara
            ? 'Tinjau & Setujui SPJ BKU BOSP & RKAS'
            : 'Catat BKU Harian, Pajak PMK 58 & Unggah Nota',
          subtitle: 'Input/verifikasi transaksi ARKAS/e-RKAM, guard SIPLah Wapu, dan Bea Meterai.',
          badge: 'Keuangan BOSP',
          icon: Landmark,
          priority: isBendahara ? 1 : 5,
        },
        {
          id: 'fin-siswa',
          duty: 'keuangan',
          module: 'keuangan',
          path: '/keuangan',
          title: 'Layani Pembayaran & Cek Tagihan Siswa',
          subtitle: 'Catat transaksi kasir harian, deposit, dan laporan pembayaran siswa.',
          badge: 'Kasir Harian',
          icon: Wallet,
          priority: isBendahara ? 2 : 8,
        },
      )
    }

    // 8. Admin Sistem & Fondasi Awal Tahun
    if (isAdmin) {
      candidates.push(
        {
          id: 'admin-master',
          duty: 'admin',
          module: 'master',
          path: '/master',
          title: 'Verifikasi Data Pokok Siswa, GTK & Rombel',
          subtitle: onboarding && !onboarding.is_complete
            ? `Kesiapan data awal tahun ${onboarding.percent}% (${onboarding.completed}/${onboarding.total} tahap selesai).`
            : 'Periksa kelengkapan identitas siswa, guru, kelas, dan mata pelajaran.',
          badge: 'Data Pokok',
          icon: Users,
          priority: 2,
        },
        {
          id: 'admin-users',
          duty: 'admin',
          module: 'users',
          path: '/users',
          title: 'Kelola Akun, Role Rangkap & Plotting SK Tugas',
          subtitle: 'Atur hak akses RBAC, pemisahan KTU vs Guru Wali, dan relasi orang tua.',
          badge: 'RBAC & Akun',
          icon: Settings,
          priority: 4,
        },
      )
    }

    // Deduplicate by id and enforce strict RBAC filtering
    const seen = new Set<string>()
    return candidates
      .filter((t) => {
        if (seen.has(t.id)) return false
        seen.add(t.id)
        return hasAccess(boot, t.module)
      })
      .sort((a, b) => a.priority - b.priority)
  }, [
    attendancePhase?.label, boot, eksekutifQuery.data?.ews_radar.length, isAdmin, isBendahara,
    isBk, isGuru, isGuruWali, isKepsek, isKtu, isPembina, isWaka, isWali, kpis, onboarding, wakaBidang,
  ])

  const dutyTabs = useMemo(() => {
    const labels: Record<Exclude<DutyKey, 'semua'>, string> = {
      pimpinan: 'Pimpinan / Waka',
      mengajar: 'Mengajar',
      perwalian: 'Perwalian',
      pembina: 'Pembina',
      tu: 'Tata Usaha',
      keuangan: 'Keuangan',
      bk: 'BK & TPPK',
      admin: 'Admin Sistem',
    }
    const present = Array.from(new Set(allDailyTasks.map((t) => t.duty)))
    return [
      { key: 'semua' as const, label: 'Semua Tugas' },
      ...present.map((key) => ({ key, label: labels[key] })),
    ]
  }, [allDailyTasks])

  const visibleTasks = useMemo(() => {
    if (selectedDuty === 'semua') return allDailyTasks.slice(0, 6)
    return allDailyTasks.filter((t) => t.duty === selectedDuty)
  }, [allDailyTasks, selectedDuty])

  // Composable Studio Cards merged from ALL authorized roles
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
        id: 'studio-kisikisi',
        module: 'cbt',
        path: '/cbt?tab=kisikisi',
        label: 'Kisi-Kisi & Bank Soal',
        hint: 'Terikat TP + LOTS/MOTS/HOTS',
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
        label: 'Lembar BKU & PMK 58',
        hint: 'Kas harian & simulasi pajak',
        icon: Landmark,
        accent: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
      },
      {
        id: 'studio-surat',
        module: 'operasional',
        path: '/operasional',
        label: 'Surat Dinas & TTE QR',
        hint: 'Penomoran otomatis & disposisi',
        icon: FileText,
        accent: 'bg-rose-500/10 text-rose-700 dark:text-rose-300',
      },
      {
        id: 'studio-web',
        module: 'webprofile',
        path: '/webprofile',
        label: 'CMS Website Sekolah',
        hint: 'Publikasi berfilter Consent',
        icon: Globe2,
        accent: 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300',
      },
    ]

    const allowed = list.filter((c) => !c.module || hasAccess(boot, c.module)).slice(0, 6)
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
      leftTitle="Konteks & Peran Aktif"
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
              title={`GTK Hadir: ${attendancePhase?.label ?? `${kpis.gtk_hadir_hari_ini}/${kpis.total_guru}`}`}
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
          {/* Active Multi-Role Badges + Period */}
          <div className="rounded-xl bg-black/[0.025] p-3 space-y-2 dark:bg-white/[0.04]">
            <div>
              <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Periode Berjalan</div>
              <div className="mt-0.5 text-xs font-bold text-[var(--text)]">{periodText}</div>
            </div>
            <div className="border-t border-[var(--border)] pt-2">
              <div className="mb-1 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
                Peran Aktif (Gabung Otomatis)
              </div>
              <div className="flex flex-wrap gap-1">
                {dutyBadges.map((b, idx) => (
                  <button
                    key={`${b.key}-${b.label}-${idx}`}
                    type="button"
                    onClick={() => setSelectedDuty(b.key)}
                    className="cursor-pointer rounded-full bg-teal-500/12 px-2 py-0.5 text-[10px] font-bold text-teal-700 transition hover:bg-teal-500/20 dark:text-teal-300"
                  >
                    {b.label}
                  </button>
                ))}
              </div>
            </div>
          </div>

          {/* Real KPI Snapshot (only for authorized leadership/admin roles) */}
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

          {/* Setup Readiness (only for Admin / Kepsek / KTU if not 100%) */}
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
            Pintasan cepat dokumen &amp; aksi sesuai gabungan kewenangan Anda.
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
      {/* Center Panel Main Content: Composable Multi-Role Tasks */}
      <div className="space-y-4">
        <div className="space-y-2.5">
          <div>
            <h1 className="text-lg font-bold tracking-tight text-[var(--text)] sm:text-xl">
              Fokus Pekerjaan Hari Ini
            </h1>
            <p className="mt-0.5 text-xs text-[var(--muted)]">
              Seluruh tugas dari peran &amp; jabatan rangkap Anda digabung otomatis di sini tanpa perlu ganti akun.
            </p>
          </div>

          {/* Composable Duty Filter Chips (only shown if user has >1 duty category) */}
          {dutyTabs.length > 2 && (
            <div className="flex flex-wrap gap-1.5" role="tablist" aria-label="Filter berdasarkan peran aktif">
              {dutyTabs.map((tab) => {
                const active = selectedDuty === tab.key
                return (
                  <button
                    key={tab.key}
                    type="button"
                    role="tab"
                    aria-selected={active}
                    onClick={() => setSelectedDuty(tab.key)}
                    className={cn(
                      'cursor-pointer rounded-full border px-3 py-1 text-[11px] font-semibold transition',
                      active
                        ? 'border-teal-500 bg-teal-500/12 text-teal-700 dark:text-teal-300'
                        : 'border-[var(--border)] text-[var(--muted)] hover:border-teal-500/30 hover:text-[var(--text)]',
                    )}
                  >
                    {tab.label}
                  </button>
                )
              })}
            </div>
          )}
        </div>

        <div className="grid gap-3 sm:grid-cols-2">
          {visibleTasks.map((task) => {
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
