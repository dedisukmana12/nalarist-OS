import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  BookOpen, Building2, Calendar, CheckCircle2, ExternalLink, Globe2,
  Layers, Save, Scale, ShieldCheck, Users, X,
} from 'lucide-react'
import { apiFetch } from '../lib/api-client'
import type { BootstrapData } from '../types/api'
import type { OnboardingStatus, SchoolProfile } from '../features/settings/types'
import { cn } from '../lib/utils'
import { useFocusTrap } from '../hooks/useFocusTrap'

export type SettingsModalTab =
  | 'profil'
  | 'regulasi'
  | 'kalender'
  | 'mapel'
  | 'rombel'
  | 'pengguna'
  | 'integrasi'

const MODAL_TABS: Array<{ key: SettingsModalTab; label: string; icon: typeof Building2 }> = [
  { key: 'profil', label: 'Profil & Legalitas', icon: Building2 },
  { key: 'regulasi', label: 'Regulasi & Kurikulum', icon: Scale },
  { key: 'kalender', label: 'Tahun Ajaran', icon: Calendar },
  { key: 'mapel', label: 'Master Mapel', icon: BookOpen },
  { key: 'rombel', label: 'Rombel & Kelas', icon: Layers },
  { key: 'pengguna', label: 'Pengguna & RBAC', icon: Users },
  { key: 'integrasi', label: 'API & Web Publik', icon: Globe2 },
]

const JENJANG_LABEL_BY_CODE: Record<string, string> = {
  paud: 'PAUD/TK/RA',
  sd: 'SD/MI',
  smp: 'SMP/MTs',
  sma: 'SMA/MA',
  smk: 'SMK/MAK',
  bimbel: 'Bimbel',
}

export default function SettingsModal({
  open,
  initialTab = 'profil',
  onClose,
  boot,
}: {
  open: boolean
  initialTab?: SettingsModalTab
  onClose: () => void
  boot: BootstrapData
}) {
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const modalRef = useRef<HTMLDivElement>(null)
  const [activeTab, setActiveTab] = useState<SettingsModalTab>(initialTab)
  const [savedMsg, setSavedMsg] = useState<string | null>(null)
  const [errorMsg, setErrorMsg] = useState<string | null>(null)

  const [form, setForm] = useState({
    sekolah: '',
    nama_aplikasi: 'NOS',
    npsn: '',
    nss: '',
    naungan: '',
    jenjang_label: '',
    jenjang_code: '',
    network_preset: 'umum',
    kepsek: '',
    nip: '',
    alamat: '',
    telp: '',
    email: '',
    web: '',
    kota_rapor: '',
    tanggal_rapor: '',
  })

  useEffect(() => {
    if (open) {
      setActiveTab(initialTab)
      setSavedMsg(null)
      setErrorMsg(null)
    }
  }, [open, initialTab])

  useEffect(() => {
    if (!open) return
    const prev = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose()
    }
    window.addEventListener('keydown', onKeyDown)
    return () => {
      document.body.style.overflow = prev
      window.removeEventListener('keydown', onKeyDown)
    }
  }, [open, onClose])

  useFocusTrap(modalRef, open)

  const profileQuery = useQuery({
    queryKey: ['settings-profile'],
    queryFn: async () => (await apiFetch<SchoolProfile>('/settings/profile')).data,
    enabled: open,
  })

  const onboardingQuery = useQuery({
    queryKey: ['settings-onboarding-status'],
    queryFn: async () => (await apiFetch<OnboardingStatus>('/settings/onboarding-status')).data,
    enabled: open,
  })

  useEffect(() => {
    const p = profileQuery.data
    if (!p) return
    setForm({
      sekolah: p.sekolah ?? '',
      nama_aplikasi: p.nama_aplikasi ?? 'NOS',
      npsn: p.npsn ?? '',
      nss: p.nss ?? '',
      naungan: p.naungan || p.naungan_options?.[0] || 'Kemendikdasmen',
      jenjang_label: p.jenjang_label || JENJANG_LABEL_BY_CODE[p.jenjang_code] || p.jenjang_options?.[0] || 'SD/MI',
      jenjang_code: p.jenjang_code ?? '',
      network_preset: p.network_preset ?? 'umum',
      kepsek: p.kepsek ?? '',
      nip: p.nip ?? '',
      alamat: p.alamat ?? '',
      telp: p.telp ?? '',
      email: p.email ?? '',
      web: p.web ?? '',
      kota_rapor: p.kota_rapor ?? '',
      tanggal_rapor: p.tanggal_rapor ?? '',
    })
  }, [profileQuery.data])

  const saveMutation = useMutation({
    mutationFn: async () => {
      const p = profileQuery.data
      const payload = {
        ...form,
        kode_sekolah: p?.kode_sekolah ?? '',
        desa: p?.desa ?? '',
        kecamatan: p?.kecamatan ?? '',
        kabupaten: p?.kabupaten ?? '',
        kota: p?.kota ?? '',
        provinsi: p?.provinsi ?? '',
        kode_pos: p?.kode_pos ?? '',
      }
      return apiFetch<SchoolProfile>('/settings/profile/save', {
        method: 'POST',
        body: payload,
      })
    },
    onSuccess: () => {
      setErrorMsg(null)
      setSavedMsg('Perubahan pengaturan lembaga berhasil disimpan.')
      queryClient.invalidateQueries({ queryKey: ['settings-profile'] })
      queryClient.invalidateQueries({ queryKey: ['bootstrap'] })
    },
    onError: (err: Error) => {
      setSavedMsg(null)
      setErrorMsg(err.message || 'Gagal menyimpan pengaturan.')
    },
  })

  if (!open) return null

  const profile = profileQuery.data
  const counts = onboardingQuery.data?.counts
  const goAndClose = (path: string) => {
    onClose()
    navigate(path)
  }

  return (
    <div
      className="fixed inset-0 z-[75] flex items-center justify-center bg-black/50 p-3 backdrop-blur-[2px] sm:p-6"
      onMouseDown={onClose}
    >
      <div
        ref={modalRef}
        role="dialog"
        aria-modal="true"
        aria-label="Pengaturan Lembaga"
        onMouseDown={(e) => e.stopPropagation()}
        className="flex h-[min(86vh,680px)] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-2xl"
      >
        {/* Top Bar */}
        <div className="flex h-14 shrink-0 items-center justify-between border-b border-[var(--border)] px-5">
          <div className="flex items-center gap-2.5">
            <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 dark:text-teal-300">
              <ShieldCheck size={17} />
            </span>
            <div>
              <h2 className="text-sm font-bold text-[var(--text)]">Pengaturan Lembaga</h2>
              <p className="text-[11px] text-[var(--muted)]">{boot.school.nama} · Konsol Konfigurasi Satuan</p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Tutup pengaturan"
            className="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
          >
            <X size={18} />
          </button>
        </div>

        {/* 2-Column Body */}
        <div className="flex min-h-0 flex-1 flex-col sm:flex-row">
          {/* Left Tab Rail */}
          <nav
            aria-label="Tab pengaturan lembaga"
            className="flex shrink-0 gap-1 overflow-x-auto border-b border-[var(--border)] p-2.5 sm:w-52 sm:flex-col sm:overflow-y-auto sm:border-b-0 sm:border-r"
          >
            {MODAL_TABS.map((t) => {
              const Icon = t.icon
              const active = activeTab === t.key
              return (
                <button
                  key={t.key}
                  type="button"
                  onClick={() => {
                    setActiveTab(t.key)
                    setSavedMsg(null)
                    setErrorMsg(null)
                  }}
                  className={cn(
                    'flex shrink-0 cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-left text-xs font-semibold transition',
                    active
                      ? 'bg-teal-500/12 text-teal-700 dark:text-teal-300'
                      : 'text-[var(--muted)] hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]',
                  )}
                >
                  <Icon size={15} className="shrink-0" />
                  <span className="truncate">{t.label}</span>
                </button>
              )
            })}
          </nav>

          {/* Right Form Content */}
          <div className="flex-1 overflow-y-auto p-5">
            {savedMsg && (
              <div className="mb-4 flex items-center gap-2 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                <CheckCircle2 size={15} />
                <span>{savedMsg}</span>
              </div>
            )}
            {errorMsg && (
              <div className="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-3.5 py-2.5 text-xs font-semibold text-red-600 dark:text-red-400">
                {errorMsg}
              </div>
            )}

            {profileQuery.isLoading ? (
              <div className="space-y-3 text-xs text-[var(--muted)]">Memuat konfigurasi lembaga…</div>
            ) : (
              <>
                {activeTab === 'profil' && (
                  <div className="space-y-4">
                    <div>
                      <h3 className="text-sm font-bold text-[var(--text)]">1. Profil &amp; Legalitas Lembaga</h3>
                      <p className="text-xs text-[var(--muted)]">Identitas resmi sekolah/madrasah yang digunakan pada header, rapor, dan dokumen dinas.</p>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                      <InputField label="Nama Satuan Pendidikan" value={form.sekolah} onChange={(v) => setForm({ ...form, sekolah: v })} />
                      <InputField label="Nama Aplikasi / Branding" value={form.nama_aplikasi} onChange={(v) => setForm({ ...form, nama_aplikasi: v })} />
                      <InputField label="NPSN / NSM" value={form.npsn} onChange={(v) => setForm({ ...form, npsn: v })} />
                      <InputField label="NSS" value={form.nss} onChange={(v) => setForm({ ...form, nss: v })} />
                      <InputField label="Kepala Sekolah / Madrasah" value={form.kepsek} onChange={(v) => setForm({ ...form, kepsek: v })} />
                      <InputField label="NIP / NUPTK Kepala" value={form.nip} onChange={(v) => setForm({ ...form, nip: v })} />
                      <InputField label="Telepon" value={form.telp} onChange={(v) => setForm({ ...form, telp: v })} />
                      <InputField label="Email Resmi" value={form.email} onChange={(v) => setForm({ ...form, email: v })} />
                    </div>
                    <InputField label="Alamat Lengkap" value={form.alamat} onChange={(v) => setForm({ ...form, alamat: v })} />
                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 dark:bg-white/[0.02]">
                      <div className="text-xs text-[var(--muted)]">
                        Unggah <strong>Logo, Kop Surat, dan Stempel</strong> dikelola di halaman Pengaturan Profil lengkap (<code className="text-[11px]">/pengaturan?tab=profile</code>).
                      </div>
                      <button
                        type="button"
                        onClick={() => goAndClose('/pengaturan?tab=profile')}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--border)] px-3 py-1.5 text-xs font-semibold text-[var(--text)] hover:bg-black/5 dark:hover:bg-white/10"
                      >
                        <span>Unggah Logo / Kop / Stempel</span>
                        <ExternalLink size={13} />
                      </button>
                    </div>
                    <SaveBar loading={saveMutation.isPending} onSave={() => saveMutation.mutate()} />
                  </div>
                )}

                {activeTab === 'regulasi' && (
                  <div className="space-y-4">
                    <div>
                      <h3 className="text-sm font-bold text-[var(--text)]">2. Mode Regulasi &amp; Kurikulum</h3>
                      <p className="text-xs text-[var(--muted)]">Menyesuaikan terminologi, preset fitur, dan standar kurikulum antara Kemendikdasmen vs Kemenag.</p>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                      <SelectField
                        label="Mode Jaringan / Regulasi"
                        value={form.network_preset}
                        onChange={(v) => setForm({ ...form, network_preset: v })}
                        options={Object.entries(profile?.network_preset_options ?? { umum: 'Sekolah Umum (Kemendikdasmen)', kemenag: 'Madrasah (Kemenag)' })}
                      />
                      <SelectField
                        label="Jenjang Pendidikan"
                        value={form.jenjang_code}
                        onChange={(v) => setForm({
                          ...form,
                          jenjang_code: v,
                          jenjang_label: JENJANG_LABEL_BY_CODE[v] ?? form.jenjang_label,
                        })}
                        options={Object.entries(profile?.jenjang_code_options ?? { sd: 'SD/MI', smp: 'SMP/MTs', sma: 'SMA/MA', smk: 'SMK/MAK' })}
                      />
                      <SelectField
                        label="Naungan"
                        value={form.naungan}
                        onChange={(v) => setForm({ ...form, naungan: v })}
                        options={(profile?.naungan_options ?? ['Kemendikdasmen', 'Kemenag', 'Yayasan/Mandiri']).map((n) => [n, n])}
                      />
                    </div>
                    <div className="rounded-xl border border-[var(--border)] bg-black/[0.02] p-3.5 text-xs leading-relaxed text-[var(--muted)] dark:bg-white/[0.02]">
                      <div className="font-bold text-[var(--text)]">Acuan Regulasi Aktif</div>
                      <ul className="mt-1.5 list-disc space-y-1 pl-4">
                        <li><strong>Kemendikdasmen</strong>: Permendikdasmen No. 13/2025 (Deep Learning, 8 Dimensi Profil Lulusan, Rapor Kurikulum Merdeka).</li>
                        <li><strong>Kemenag</strong>: KMA No. 1503/2025 (Panca Cinta, 4 Mapel PAI + Bahasa Arab, ekspor RDM).</li>
                      </ul>
                    </div>
                    <SaveBar loading={saveMutation.isPending} onSave={() => saveMutation.mutate()} />
                  </div>
                )}

                {activeTab === 'kalender' && (
                  <div className="space-y-4">
                    <div>
                      <h3 className="text-sm font-bold text-[var(--text)]">3. Tahun Ajaran &amp; Kalender</h3>
                      <p className="text-xs text-[var(--muted)]">Titimangsa rapor dan penetapan periode aktif semester.</p>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                      <InputField label="Kota Titimangsa Rapor" value={form.kota_rapor} onChange={(v) => setForm({ ...form, kota_rapor: v })} />
                      <InputField label="Tanggal Cetak Rapor" type="date" value={form.tanggal_rapor} onChange={(v) => setForm({ ...form, tanggal_rapor: v })} />
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-black/[0.02] p-3.5 dark:bg-white/[0.02]">
                      <div className="text-xs">
                        <div className="font-bold text-[var(--text)]">Ganti Tahun Pelajaran &amp; Semester Aktif</div>
                        <div className="text-[var(--muted)]">Pengaturan periode aktif dan kunci semester dikelola aman melalui Data Master.</div>
                      </div>
                      <button
                        type="button"
                        onClick={() => goAndClose('/master')}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-teal-nos px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-700"
                      >
                        <span>Buka Data Master</span>
                        <ExternalLink size={13} />
                      </button>
                    </div>
                    <SaveBar loading={saveMutation.isPending} onSave={() => saveMutation.mutate()} />
                  </div>
                )}

                {activeTab === 'mapel' && (
                  <ModuleBridgeCard
                    title="4. Master Mata Pelajaran"
                    description="Kelola struktur mata pelajaran yang selaras dengan mode regulasi (Kemendikdasmen atau Kemenag)."
                    statLabel="Mata Pelajaran Terdaftar"
                    statValue={counts ? `${counts.mapel} mapel` : '—'}
                    actionLabel="Kelola Master Mapel"
                    onAction={() => goAndClose('/master')}
                  />
                )}

                {activeTab === 'rombel' && (
                  <ModuleBridgeCard
                    title="5. Rombel, Kelas & Ruang Sarpras"
                    description="Atur rombongan belajar, wali kelas, daya tampung per jenjang, serta keterkaitan ruang fisik sarpras."
                    statLabel="Rombel & Peserta Didik"
                    statValue={counts ? `${counts.kelas} kelas · ${counts.siswa} siswa` : '—'}
                    actionLabel="Kelola Rombel di Data Master"
                    onAction={() => goAndClose('/master')}
                    secondaryLabel="Kelola Ruang Sarpras"
                    onSecondary={() => goAndClose('/sarpras')}
                  />
                )}

                {activeTab === 'pengguna' && (
                  <ModuleBridgeCard
                    title="6. Pengguna, SK Tugas & RBAC"
                    description="Manajemen akun PTK, siswa, orang tua, plotting SK tugas (sumber penggabungan menu otomatis di App Launcher 9-titik), serta pemisahan peran Guru Wali dan Wali Kelas."
                    statLabel="PTK / Guru Aktif"
                    statValue={counts ? `${counts.guru} GTK` : '—'}
                    actionLabel="Buka Manajemen Akun & RBAC"
                    onAction={() => goAndClose('/users')}
                  />
                )}

                {activeTab === 'integrasi' && (
                  <ModuleBridgeCard
                    title="7. Jembatan API & CMS Web Publik"
                    description="Kelola portal publik sekolah (berita, profil, PPDB berfilter Parental Consent) serta kesiapan integrasi Dapodik lokal (port 5774) dan EMIS 4.0."
                    statLabel="Website Sekolah"
                    statValue={form.web || 'Aktif via domain tenant'}
                    actionLabel="Buka CMS Website Profil"
                    onAction={() => goAndClose('/webprofile')}
                  />
                )}
              </>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}

function InputField({
  label, value, onChange, type = 'text',
}: {
  label: string
  value: string
  onChange: (value: string) => void
  type?: string
}) {
  return (
    <label className="block space-y-1">
      <span className="text-[11px] font-semibold text-[var(--muted)]">{label}</span>
      <input
        type={type}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full rounded-xl border border-[var(--border)] bg-transparent px-3 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
      />
    </label>
  )
}

function SelectField({
  label, value, onChange, options,
}: {
  label: string
  value: string
  onChange: (value: string) => void
  options: Array<[string, string]>
}) {
  return (
    <label className="block space-y-1">
      <span className="text-[11px] font-semibold text-[var(--muted)]">{label}</span>
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-xs text-[var(--text)] outline-none focus:border-teal-500"
      >
        {options.map(([val, text]) => (
          <option key={val} value={val}>{text}</option>
        ))}
      </select>
    </label>
  )
}

function SaveBar({ loading, onSave }: { loading: boolean; onSave: () => void }) {
  return (
    <div className="flex justify-end pt-2">
      <button
        type="button"
        disabled={loading}
        onClick={onSave}
        className="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-teal-nos px-4 py-2 text-xs font-bold text-white transition hover:bg-teal-700 disabled:opacity-60"
      >
        <Save size={14} />
        <span>{loading ? 'Menyimpan…' : 'Simpan Perubahan'}</span>
      </button>
    </div>
  )
}

function ModuleBridgeCard({
  title, description, statLabel, statValue, actionLabel, onAction, secondaryLabel, onSecondary,
}: {
  title: string
  description: string
  statLabel: string
  statValue: string
  actionLabel: string
  onAction: () => void
  secondaryLabel?: string
  onSecondary?: () => void
}) {
  return (
    <div className="space-y-4">
      <div>
        <h3 className="text-sm font-bold text-[var(--text)]">{title}</h3>
        <p className="mt-1 text-xs leading-relaxed text-[var(--muted)]">{description}</p>
      </div>
      <div className="rounded-xl border border-[var(--border)] bg-black/[0.02] p-4 dark:bg-white/[0.02]">
        <div className="text-[11px] font-semibold uppercase tracking-wider text-[var(--muted)]">{statLabel}</div>
        <div className="mt-1 text-lg font-extrabold text-[var(--text)]">{statValue}</div>
      </div>
      <div className="flex flex-wrap gap-2">
        <button
          type="button"
          onClick={onAction}
          className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-teal-nos px-4 py-2 text-xs font-bold text-white hover:bg-teal-700"
        >
          <span>{actionLabel}</span>
          <ExternalLink size={13} />
        </button>
        {secondaryLabel && onSecondary && (
          <button
            type="button"
            onClick={onSecondary}
            className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[var(--border)] px-4 py-2 text-xs font-semibold text-[var(--text)] hover:bg-black/5 dark:hover:bg-white/10"
          >
            <span>{secondaryLabel}</span>
            <ExternalLink size={13} />
          </button>
        )}
      </div>
    </div>
  )
}
