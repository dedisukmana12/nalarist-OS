import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import type { LucideIcon } from 'lucide-react'
import {
  ArrowRight, BookOpen, Brain, CheckCircle2, Database, FileText,
  GraduationCap, LockKeyhole, QrCode, Send, ShieldCheck, Sparkles,
  Stethoscope, Users,
} from 'lucide-react'
import { cn } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge } from '../../components/ui/ui'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'
import { canAccessModule } from '../../app/permissions'
import SuratTab from './SuratTab'
import DiagnostikTab from './DiagnostikTab'
import TahfidzTab from './TahfidzTab'
import LayananTab from './LayananTab'
import AkreditasiTab from './AkreditasiTab'

type Tab = 'surat' | 'diagnostik' | 'tahfidz' | 'layanan' | 'akreditasi'

export default function OperasionalPage({ boot }: { boot: BootstrapData }) {
  const navigate = useNavigate()
  const [searchParams, setSearchParams] = useSearchParams()
  const [aiPrompt, setAiPrompt] = useState('')

  const p = boot.user.permissions.operasional
  const canAi = canAccessModule(boot, 'ai_studio')
  const canMaster = canAccessModule(boot, 'master')
  const canSdm = canAccessModule(boot, 'sdm')
  const canHumas = canAccessModule(boot, 'humas')
  const isKemenag = (boot.school.network_preset || '').toLowerCase().includes('kemenag')
    || (boot.school.network_preset || '').toLowerCase().includes('madrasah')
  const isKtu = Boolean(boot.user.jabatan?.is_ktu) || boot.user.role === 'ktu'

  const tabs: Array<{ id: Tab; label: string; hint: string; icon: LucideIcon; show: boolean }> = [
    { id: 'surat', label: 'E-Surat & Disposisi', hint: 'Kode arsip otomatis & TTE QR', icon: FileText, show: p.surat_view },
    { id: 'layanan', label: 'UKS & Layanan Sekolah', hint: 'Rekam UKS terbatas (KD) & kantin', icon: Stethoscope, show: p.uks_manage || p.kantin_manage },
    { id: 'tahfidz', label: 'Tahfidz & Karakter', hint: 'Program ciri khusus satuan', icon: BookOpen, show: p.tahfidz },
    { id: 'diagnostik', label: 'Diagnostik & Remedial', hint: 'Pemetaan awal non-kognitif', icon: Brain, show: p.diagnostik },
    { id: 'akreditasi', label: 'EDS & Akreditasi BAN-PDM', hint: '4 Komponen mutu satuan', icon: ShieldCheck, show: p.akreditasi },
  ]

  const visibleTabs = tabs.filter((item) => item.show)
  const requestedTab = searchParams.get('tab') as Tab | null
  const active: Tab | null = visibleTabs.find((item) => item.id === requestedTab)?.id ?? visibleTabs[0]?.id ?? null

  const setTab = (nextTab: Tab) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', nextTab)
      return next
    })
  }

  const handleAiSubmit = (e: FormEvent) => {
    e.preventDefault()
    const raw = aiPrompt.trim()
    const formatMode = isKemenag
      ? 'Format Kemenag (B-xxx/Ma.xx/PP.00.5/)'
      : 'Format Kemendikdasmen (421.1/ · 800/)'
    const promptWithContext = raw
      ? `[AGT-ADM | ${formatMode} | Permendikdasmen 21/2025 | Status DRAFT HITL | Data Minimization UU PDP] ${raw}`
      : `[AGT-ADM | ${formatMode}] Bantu saya menyusun draf surat dinas resmi sesuai tata naskah kementerian (status DRAFT untuk pemeriksaan KTU & pengesahan Kepala Satuan).`
    try { sessionStorage.setItem('nos.pendingAiPrompt', promptWithContext) } catch { /* ignore */ }
    navigate('/ai-studio')
  }

  return (
    <TriPanelWorkspace
      leftTitle="Tata Usaha & Operasional"
      rightTitle="Studio Naskah & Kepatuhan"
      leftCollapsedIcons={
        <>
          {visibleTabs.map((item) => {
            const Icon = item.icon
            const isActive = active === item.id
            return (
              <button
                key={`rail-${item.id}`}
                type="button"
                onClick={() => setTab(item.id)}
                title={item.label}
                className={cn(
                  'flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition',
                  isActive
                    ? 'bg-teal-nos text-white'
                    : 'bg-black/[0.04] text-[var(--muted)] hover:bg-teal-500/15 hover:text-teal-700 dark:bg-white/[0.06] dark:hover:text-teal-300',
                )}
              >
                <Icon size={15} />
              </button>
            )
          })}
        </>
      }
      rightCollapsedIcons={
        <>
          {canMaster && (
            <Link to="/master" title="Buku Induk & Klapper Siswa" className="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 transition hover:bg-teal-nos hover:text-white dark:text-teal-300">
              <Database size={15} />
            </Link>
          )}
          {canSdm && (
            <Link to="/sdm" title="HRIS PTK (DUK, KGB, Cuti)" className="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 transition hover:bg-sky-500 hover:text-white dark:text-sky-300">
              <Users size={15} />
            </Link>
          )}
          {canHumas && (
            <Link to="/humas" title="Legalisir & Alumni (IKAMA)" className="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 transition hover:bg-amber-500 hover:text-white dark:text-amber-400">
              <GraduationCap size={15} />
            </Link>
          )}
        </>
      }
      summaryTitle={isKemenag
        ? 'Tata Naskah Kemenag (EMIS 4.0) · Kode Arsip Otomatis'
        : 'Tata Naskah Kemendikdasmen (Dapodik 5774) · Kode Arsip Otomatis'}
      summaryActions={
        <div className="flex items-center gap-1.5">
          <Badge tone={p.surat_manage ? 'success' : 'info'}>
            {isKtu ? 'Kepala TU / Administrasi' : p.surat_manage ? 'Pengelola TU' : 'Akses Layanan'}
          </Badge>
        </div>
      }
      summaryCard={
        <div className="flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)]">
          <span className="rounded-full bg-teal-500/10 px-2.5 py-0.5 font-semibold text-teal-700 dark:text-teal-300">
            Penomoran Surat Otomatis (Anti-Surat Liar)
          </span>
          <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
            Permendikdasmen 21/2025 &amp; 26/2025
          </span>
          <span className="rounded-full bg-amber-500/10 px-2.5 py-0.5 font-semibold text-amber-700 dark:text-amber-300">
            Rekam UKS Terbatas (KD) · Audit RoPA UU PDP
          </span>
        </div>
      }
      leftContent={
        <div className="space-y-4">
          {/* Operational Services */}
          <div className="space-y-1">
            <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
              Persuratan &amp; Layanan Harian
            </div>
            <div className="space-y-0.5">
              {visibleTabs.map((item) => {
                const Icon = item.icon
                const isActive = active === item.id
                return (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => setTab(item.id)}
                    className={cn(
                      'flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-2 text-left transition',
                      isActive
                        ? 'bg-teal-500/12 text-teal-700 dark:text-teal-300'
                        : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
                    )}
                  >
                    <Icon size={15} className="shrink-0" />
                    <div className="min-w-0 flex-1">
                      <div className="truncate text-xs font-semibold text-[var(--text)]">{item.label}</div>
                      <div className="truncate text-[10px] text-[var(--muted)]">{item.hint}</div>
                    </div>
                  </button>
                )
              })}
            </div>
          </div>

          {/* Permanent Registers & HRIS Links */}
          {(canMaster || canSdm || canHumas) && (
            <div className="space-y-1 border-t border-[var(--border)] pt-3">
              <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
                Arsip Permanen &amp; HRIS
              </div>
              {canMaster && (
                <Link
                  to="/master"
                  className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
                >
                  <Database size={13} />
                  <span className="flex-1">Buku Induk &amp; Klapper Siswa</span>
                  <ArrowRight size={11} />
                </Link>
              )}
              {canSdm && (
                <Link
                  to="/sdm"
                  className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
                >
                  <Users size={13} />
                  <span className="flex-1">HRIS PTK (DUK, KGB, Cuti)</span>
                  <ArrowRight size={11} />
                </Link>
              )}
              {canHumas && (
                <Link
                  to="/humas"
                  className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
                >
                  <GraduationCap size={13} />
                  <span className="flex-1">Legalisir &amp; Alumni (IKAMA)</span>
                  <ArrowRight size={11} />
                </Link>
              )}
            </div>
          )}
        </div>
      }
      rightContent={
        <div className="space-y-4">
          {/* Document Approval Workflow */}
          <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 space-y-2 dark:bg-white/[0.025]">
            <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
              <QrCode size={14} className="text-teal-600 dark:text-teal-300" />
              <span>Alur Pengesahan &amp; TTE QR</span>
            </div>
            <div className="flex flex-wrap gap-1 text-[10px] font-semibold">
              {['1. Dibuat', '2. Diajukan', '3. Diperiksa KTU', '4. Disetujui + TTE QR', '5. Diarsipkan'].map((step) => (
                <span key={step} className="rounded-md border border-[var(--border)] bg-[var(--surface)] px-2 py-0.5 text-[var(--muted)]">
                  {step}
                </span>
              ))}
            </div>
            <p className="text-[11px] leading-snug text-[var(--muted)]">
              Kode klasifikasi aktif: <strong>{isKemenag ? 'B-xxx/Ma.xx/PP.00.5/' : '421.1/ · 800/'}</strong>. TTE QR SHA-256 hanya terbit setelah pengesahan pejabat berwenang.
            </p>
          </div>

          {/* Regulatory Compliance Checklist */}
          <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
            <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
              <LockKeyhole size={14} className="text-amber-600 dark:text-amber-400" />
              <span>Guardrails Tata Usaha &amp; UU PDP</span>
            </div>
            <ul className="space-y-1.5 text-[11px] leading-snug text-[var(--muted)]">
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Nomor surat terkunci otomatis — dilarang input manual</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Kewenangan KTU &amp; Kepala Satuan (Permendikdasmen 21/2025)</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Buku Induk permanen tanpa hapus fisik + audit trail RoPA</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Catatan medis UKS berstatus terbatas (KD) khusus petugas UKS</span>
              </li>
            </ul>
          </div>
        </div>
      }
      promptBar={canAi ? (
        <form onSubmit={handleAiSubmit} className="flex items-center gap-2 rounded-full border border-[var(--border)] bg-black/[0.02] px-3.5 py-1.5 dark:bg-white/[0.03]">
          <Sparkles size={15} className="shrink-0 text-teal-600 dark:text-teal-300" />
          <input
            value={aiPrompt}
            onChange={(e) => setAiPrompt(e.target.value)}
            placeholder="Minta AGT-ADM susun draf surat dinas baku, cek syarat KGB/SKP, atau borang EDS (tanpa NIK)…"
            className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
          />
          <button
            type="submit"
            aria-label="Kirim ke Asisten Tata Usaha AGT-ADM"
            className="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full bg-teal-nos text-white transition hover:bg-teal-700"
          >
            <Send size={14} />
          </button>
        </form>
      ) : undefined}
    >
      <div className="space-y-4">
        <div>
          <h1 className="text-lg font-bold tracking-tight text-[var(--text)]">
            Tata Usaha, Surat Dinas &amp; Operasional
          </h1>
          <p className="text-xs text-[var(--muted)]">
            E-Surat, disposisi digital, UKS terbatas, tahfidz, diagnostik, dan akreditasi BAN-PDM · {boot.school.nama}
          </p>
        </div>

        {active === 'surat' && <SuratTab canManage={p.surat_manage} />}
        {active === 'diagnostik' && <DiagnostikTab />}
        {active === 'tahfidz' && <TahfidzTab />}
        {active === 'layanan' && <LayananTab canUks={p.uks_manage} canKantin={p.kantin_manage} />}
        {active === 'akreditasi' && <AkreditasiTab />}
      </div>
    </TriPanelWorkspace>
  )
}
