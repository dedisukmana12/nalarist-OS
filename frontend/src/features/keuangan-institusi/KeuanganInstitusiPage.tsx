import { useMemo, useState, type FormEvent } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import {
  Banknote, BookOpenCheck, CheckCircle2, Landmark, PieChart, Receipt,
  RefreshCw, Send, ShieldCheck, Sparkles,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn, formatRupiah } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Input } from '../../components/ui/ui'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'
import { canAccessModule } from '../../app/permissions'
import { QueryState } from '../keuangan/KeuanganShared'
import RkasTab from './RkasTab'
import BkuTab from './BkuTab'
import PayrollTab from './PayrollTab'
import Pmk58Calculator from './Pmk58Calculator'
import type { InstitutionOverview } from './types'

type FinTab = 'rkas' | 'bku' | 'pajak' | 'payroll'

export default function KeuanganInstitusiPage({ boot }: { boot: BootstrapData }) {
  const navigate = useNavigate()
  const [searchParams, setSearchParams] = useSearchParams()
  const [year, setYear] = useState(new Date().getFullYear())
  const [month, setMonth] = useState(new Date().toISOString().slice(0, 7))
  const [aiPrompt, setAiPrompt] = useState('')

  const canAi = canAccessModule(boot, 'ai_studio')
  const query = useQuery({
    queryKey: ['keuangan-institusi-overview', year, month],
    queryFn: async () => (await apiFetch<InstitutionOverview>(`/keuangan/institusi/overview?tahun=${year}&bulan=${month}`)).data,
  })
  const data = query.data

  const requestedTab = searchParams.get('tab') as FinTab | null
  const activeTab: FinTab = requestedTab && ['rkas', 'bku', 'pajak', 'payroll'].includes(requestedTab) ? requestedTab : 'bku'

  const setTab = (nextTab: FinTab) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', nextTab)
      return next
    })
  }

  const taxTotals = useMemo(() => {
    const rows = data?.bku ?? []
    return rows.reduce(
      (acc, r) => ({
        ppn: acc.ppn + Number(r.pajak_ppn ?? 0),
        pph21: acc.pph21 + Number(r.pajak_pph21 ?? 0),
        pph22: acc.pph22 + Number(r.pajak_pph22 ?? 0),
        pph23: acc.pph23 + Number(r.pajak_pph23 ?? 0),
        meterai: acc.meterai + Number(r.bea_meterai ?? 0),
        total: acc.total + Number(r.total_pajak ?? 0),
      }),
      { ppn: 0, pph21: 0, pph22: 0, pph23: 0, meterai: 0, total: 0 },
    )
  }, [data?.bku])

  const handleAiSubmit = (e: FormEvent) => {
    e.preventDefault()
    const raw = aiPrompt.trim()
    const coaLabel = data?.coa?.label ?? 'ARKAS / e-RKAM'
    const promptWithContext = raw
      ? `[AGT-FIN | ${coaLabel} | Tahun ${year} | PMK 58/2022 & UU Meterai 10/2020 | Anti Double Funding PMA 16/2020 | Status DRAFT HITL] ${raw}`
      : `[AGT-FIN | ${coaLabel}] Bantu saya memvalidasi kesesuaian kode rekening belanja RKAS/e-RKAM dan perhitungan pajak PMK 58 (status DRAFT).`
    try { sessionStorage.setItem('nos.pendingAiPrompt', promptWithContext) } catch { /* ignore */ }
    navigate('/ai-studio')
  }

  if (query.isLoading || query.error || !data) {
    return (
      <div className="space-y-4">
        <QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />
      </div>
    )
  }

  const isErkam = data.coa?.mode === 'erkam'
  const navItems: Array<{ key: FinTab; label: string; hint: string; icon: typeof BookOpenCheck; badge?: number }> = [
    { key: 'bku', label: 'Buku Kas Umum (BKU)', hint: 'Mutasi harian & approval', icon: BookOpenCheck, badge: data.summary.pending_count },
    { key: 'rkas', label: isErkam ? 'Kertas Kerja e-RKAM' : 'Kertas Kerja ARKAS', hint: 'Pagu & serapan anggaran', icon: PieChart },
    { key: 'pajak', label: 'Buku Pembantu Pajak', hint: 'PMK 58 & Bea Meterai', icon: Receipt },
    { key: 'payroll', label: 'Payroll & Slip Gaji GTK', hint: 'Honorarium & bukti transfer', icon: Banknote },
  ]

  return (
    <TriPanelWorkspace
      leftTitle="Saldo, Periode & Buku"
      rightTitle="Studio Audit & Pajak PMK 58"
      leftCollapsedIcons={
        <>
          {navItems.map((item) => {
            const Icon = item.icon
            const active = activeTab === item.key
            return (
              <button
                key={`rail-${item.key}`}
                type="button"
                onClick={() => setTab(item.key)}
                title={item.label}
                className={cn(
                  'flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition',
                  active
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
          <button
            type="button"
            onClick={() => setTab('pajak')}
            title="Buku Pembantu Pajak PMK 58"
            className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 transition hover:bg-teal-nos hover:text-white dark:text-teal-300"
          >
            <Receipt size={15} />
          </button>
          <button
            type="button"
            onClick={() => setTab('bku')}
            title="Buku Kas Umum (BKU)"
            className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 transition hover:bg-amber-500 hover:text-white dark:text-amber-400"
          >
            <BookOpenCheck size={15} />
          </button>
        </>
      }
      summaryTitle={`${data.coa?.label ?? 'Dual-COA BOSP'} · Periode ${month} (TA ${year})`}
      summaryActions={
        <div className="flex items-center gap-1.5">
          <Badge tone={data.can_input ? 'success' : 'info'}>
            {data.can_input ? 'Input: Bendahara / Admin' : data.can_approve ? 'Approval: Kepsek' : 'Mode Pantau'}
          </Badge>
          <button
            type="button"
            onClick={() => query.refetch()}
            disabled={query.isFetching}
            className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--border)] px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
          >
            <RefreshCw size={12} className={query.isFetching ? 'animate-spin' : ''} />
            <span className="hidden sm:inline">Muat Ulang</span>
          </button>
        </div>
      }
      summaryCard={
        <div className="flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)]">
          <span className="rounded-full bg-teal-500/10 px-2.5 py-0.5 font-semibold text-teal-700 dark:text-teal-300">
            SIPLah = Wapu (Kunci Pajak Manual)
          </span>
          <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
            Meterai Rp 10.000 (&gt; Rp 5 Jt · UU 10/2020)
          </span>
          <span className="rounded-full bg-amber-500/10 px-2.5 py-0.5 font-semibold text-amber-700 dark:text-amber-300">
            Anti Double Funding BOSP vs Komite (PMA 16/2020)
          </span>
        </div>
      }
      leftContent={
        <div className="space-y-4">
          {/* Real-time Balance Summary */}
          <div className="rounded-xl border border-[var(--border)] bg-black/[0.02] p-3 space-y-2 dark:bg-white/[0.03]">
            <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Saldo BOSP / Institusi</div>
            <div className="text-base font-extrabold text-teal-700 dark:text-teal-300">
              {formatRupiah(data.summary.saldo_kas)}
            </div>
            <div className="grid grid-cols-2 gap-1.5 text-[10px]">
              <div className="rounded-lg bg-[var(--surface)] p-1.5 border border-[var(--border)]">
                <div className="text-[var(--muted)]">Masuk</div>
                <div className="font-bold text-emerald-600">{formatRupiah(data.summary.total_masuk)}</div>
              </div>
              <div className="rounded-lg bg-[var(--surface)] p-1.5 border border-[var(--border)]">
                <div className="text-[var(--muted)]">Keluar</div>
                <div className="font-bold text-amber-600">{formatRupiah(data.summary.total_keluar)}</div>
              </div>
            </div>
            <div className="flex items-center justify-between text-[11px] pt-1 border-t border-[var(--border)]">
              <span className="text-[var(--muted)]">Serapan Anggaran</span>
              <span className="font-bold text-[var(--text)]">{data.summary.serapan_persen}%</span>
            </div>
          </div>

          {/* Period Selectors */}
          <div className="grid grid-cols-2 gap-2">
            <label className="space-y-1">
              <span className="text-[10px] font-bold uppercase text-[var(--muted)]">Tahun</span>
              <Input aria-label="Tahun" type="number" min="2000" max="2200" value={year} onChange={(e) => setYear(Number(e.target.value))} />
            </label>
            <label className="space-y-1">
              <span className="text-[10px] font-bold uppercase text-[var(--muted)]">Bulan</span>
              <Input aria-label="Bulan" type="month" value={month} onChange={(e) => setMonth(e.target.value)} />
            </label>
          </div>

          {/* Bookkeeping Navigation */}
          <div className="space-y-1">
            <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
              Buku Pembukuan ({isErkam ? 'e-RKAM' : 'ARKAS'})
            </div>
            <div className="space-y-0.5">
              {navItems.map((item) => {
                const Icon = item.icon
                const active = activeTab === item.key
                return (
                  <button
                    key={item.key}
                    type="button"
                    onClick={() => setTab(item.key)}
                    className={cn(
                      'flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-2 text-left transition',
                      active
                        ? 'bg-teal-500/12 text-teal-700 dark:text-teal-300'
                        : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
                    )}
                  >
                    <Icon size={15} className="shrink-0" />
                    <div className="min-w-0 flex-1">
                      <div className="truncate text-xs font-semibold text-[var(--text)]">{item.label}</div>
                      <div className="truncate text-[10px] text-[var(--muted)]">{item.hint}</div>
                    </div>
                    {typeof item.badge === 'number' && item.badge > 0 && (
                      <span className="rounded-full bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                        {item.badge}
                      </span>
                    )}
                  </button>
                )
              })}
            </div>
          </div>

          {/* Komite Account Separation Notice */}
          <div className="rounded-xl border border-amber-500/30 bg-amber-500/5 p-2.5 text-[11px] leading-snug text-[var(--muted)]">
            <div className="flex items-center gap-1 font-bold text-amber-800 dark:text-amber-300">
              <Landmark size={12} />
              <span>Pemisahan Rekening Komite</span>
            </div>
            <p className="mt-1">Rekening BOSP negara terpisah mutlak dari kas partisipasi sukarela Komite (PMA 16/2020).</p>
          </div>
        </div>
      }
      rightContent={
        <div className="space-y-4">
          {/* Interactive PMK 58 & Meterai Simulator */}
          <Pmk58Calculator />

          {/* Period Tax Recap from Live BKU */}
          <div className="rounded-xl border border-[var(--border)] p-3 space-y-1.5 text-[11px]">
            <div className="text-xs font-bold text-[var(--text)]">Rekap Pajak BKU TA {year}</div>
            <div className="flex justify-between"><span className="text-[var(--muted)]">PPN</span><span className="font-semibold">{formatRupiah(taxTotals.ppn)}</span></div>
            <div className="flex justify-between"><span className="text-[var(--muted)]">PPh 21 / 22 / 23</span><span className="font-semibold">{formatRupiah(taxTotals.pph21 + taxTotals.pph22 + taxTotals.pph23)}</span></div>
            <div className="flex justify-between"><span className="text-[var(--muted)]">Bea Meterai</span><span className="font-semibold">{formatRupiah(taxTotals.meterai)}</span></div>
            <div className="flex justify-between border-t border-[var(--border)] pt-1 font-bold">
              <span>Total Pungutan</span>
              <span className="text-teal-700 dark:text-teal-300">{formatRupiah(taxTotals.total)}</span>
            </div>
          </div>

          {/* Audit BPK/Inspektorat Checklist */}
          <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
            <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
              <ShieldCheck size={14} className="text-teal-600 dark:text-teal-300" />
              <span>Kepatuhan Audit BPK / Inspektorat</span>
            </div>
            <ul className="space-y-1.5 text-[11px] leading-snug text-[var(--muted)]">
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Kode rekening terikat standar {isErkam ? 'e-RKAM Kemenag' : 'ARKAS Kemendikdasmen'}</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Belanja SIPLah berstatus Wapu — pajak tidak dipungut ganda</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Bukti digital / nota wajib terlampir sebelum SPJ disahkan</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Pemisahan wewenang: Bendahara (input) vs Kepsek (approval)</span>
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
            placeholder="Tanya AGT-FIN kesesuaian kode rekening ARKAS/e-RKAM, PMK 58, atau cek double funding…"
            className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
          />
          <button
            type="submit"
            aria-label="Kirim ke Asisten Keuangan AGT-FIN"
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
            Keuangan Institusi &amp; BKU BOSP
          </h1>
          <p className="text-xs text-[var(--muted)]">
            {data.coa?.label ?? 'RKAS / BKU'} · Pagu {formatRupiah(data.summary.total_pagu)} · Serapan {data.summary.serapan_persen}% · {boot.school.nama}
          </p>
        </div>

        {activeTab === 'rkas' && (
          <RkasTab data={data} year={year} canInput={data.can_input} onChanged={() => query.refetch()} />
        )}
        {activeTab === 'bku' && (
          <BkuTab data={data} year={year} canInput={data.can_input} canApprove={data.can_approve} />
        )}
        {activeTab === 'pajak' && (
          <div className="space-y-4">
            <Card className="p-4 space-y-2">
              <div className="text-sm font-bold text-[var(--text)]">Ringkasan Buku Pembantu Pajak (PMK No. 58/PMK.03/2022)</div>
              <p className="text-xs text-[var(--muted)]">
                Menampilkan rekap pungutan PPN, PPh Pasal 21/22/23, dan Bea Meterai (UU No. 10/2020) dari seluruh transaksi BKU Tahun Anggaran {year}.
              </p>
              <div className="grid gap-3 pt-2 sm:grid-cols-2 lg:grid-cols-4">
                <TaxBox label="PPN" value={taxTotals.ppn} />
                <TaxBox label="PPh Pasal 22 (Barang)" value={taxTotals.pph22} />
                <TaxBox label="PPh Pasal 23 (Jasa)" value={taxTotals.pph23} />
                <TaxBox label="PPh Pasal 21 (Honor)" value={taxTotals.pph21} />
              </div>
              <div className="flex justify-end pt-2">
                <Button size="sm" variant="outline" onClick={() => setTab('bku')}>Buka Transaksi BKU</Button>
              </div>
            </Card>
          </div>
        )}
        {activeTab === 'payroll' && (
          <div className="space-y-3">
            <PayrollTab data={data} month={month} canInput={data.can_input} />
            <p className="rounded-xl border border-[var(--border)] p-3 text-xs text-[var(--muted)]">
              Data gaji &amp; honorarium hanya dapat diakses Admin, Bendahara, dan Kepala Sekolah.
            </p>
          </div>
        )}
      </div>
    </TriPanelWorkspace>
  )
}

function TaxBox({ label, value }: { label: string; value: number }) {
  return (
    <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 dark:bg-white/[0.025]">
      <div className="text-[11px] text-[var(--muted)]">{label}</div>
      <div className="mt-0.5 text-sm font-extrabold text-[var(--text)]">{formatRupiah(value)}</div>
    </div>
  )
}
