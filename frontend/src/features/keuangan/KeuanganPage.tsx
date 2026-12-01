import { useSearchParams } from 'react-router-dom'
import type { LucideIcon } from 'lucide-react'
import { Link } from 'react-router-dom'
import { AlertCircle, Banknote, BookOpen, CheckCircle2, Coins, FileSpreadsheet, FileText, Landmark, LayoutDashboard, RefreshCw, Settings, Wallet } from 'lucide-react'
import { useQueryClient } from '@tanstack/react-query'
import type { BootstrapData } from '../../types/api'
import { Badge, Button } from '../../components/ui/ui'
import ModuleHub from '../../components/ui/ModuleHub'
import { useToast } from '../../components/ui/Toast'
import OverviewTab from './OverviewTab'
import KasirTab from './KasirTab'
import VerifikasiTab from './VerifikasiTab'
import TransaksiTab from './TransaksiTab'
import TagihanTab from './TagihanTab'
import TunggakanTab from './TunggakanTab'
import DepositTab from './DepositTab'
import RekapTab from './RekapTab'
import MasterTab from './MasterTab'
import KasKelasTab from './KasKelasTab'
import ByogTab from './ByogTab'

type Tab = 'ringkasan' | 'kasir' | 'verifikasi' | 'transaksi' | 'tagihan' | 'tunggakan' | 'deposit' | 'rekap' | 'master' | 'byog' | 'kas-kelas'
export default function KeuanganPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const permission = boot.user.permissions.keuangan
  const canStudent = permission.view
  const canKas = permission.kas_kelas
  const [searchParams, setSearchParams] = useSearchParams()
  const tabs: Array<{ id: Tab; label: string; icon: LucideIcon; allowed: boolean }> = [
    { id: 'ringkasan', label: 'Ringkasan', icon: LayoutDashboard, allowed: canStudent },
    { id: 'kasir', label: 'Loket Kasir', icon: Banknote, allowed: canStudent },
    { id: 'verifikasi', label: 'Verifikasi Bayar', icon: CheckCircle2, allowed: canStudent },
    { id: 'transaksi', label: 'Transaksi & Kwitansi', icon: FileText, allowed: canStudent },
    { id: 'tagihan', label: 'Tagihan', icon: FileSpreadsheet, allowed: canStudent },
    { id: 'tunggakan', label: 'Tunggakan & WA', icon: AlertCircle, allowed: canStudent },
    { id: 'deposit', label: 'Saldo Deposit', icon: Coins, allowed: canStudent },
    { id: 'rekap', label: 'Rekap & Buku Kas', icon: BookOpen, allowed: canStudent },
    { id: 'master', label: 'Master & Kebijakan', icon: Settings, allowed: canStudent },
    { id: 'byog', label: 'Gateway BYOG', icon: Landmark, allowed: canStudent },
    { id: 'kas-kelas', label: 'Kas Kelas', icon: Wallet, allowed: canKas },
  ]
  const requestedTab = searchParams.get('tab')
  const tab = tabs.find((item) => item.id === requestedTab && item.allowed)?.id ?? null
  const selectTab = (next: Tab) => setSearchParams((current) => { const params = new URLSearchParams(current); params.set('tab', next); return params })
  const items = tabs.filter((item) => item.allowed).map((item) => ({
    id: item.id, label: item.label, description: `Buka ruang kerja ${item.label.toLowerCase()}.`,
    icon: item.icon, content: null,
  }))
  const refresh = () => { qc.invalidateQueries({ predicate: (query) => String(query.queryKey[0]).startsWith('keuangan') }); toast('Data keuangan dimuat ulang.', 'success') }
  return <div className="space-y-6">
    <ModuleHub title="Keuangan Siswa & Kas Kelas" description={`${canStudent ? 'Kasir, verifikasi, tagihan, deposit, laporan, dan master keuangan' : 'Kas Kelas perwalian Anda'} • ${boot.school.nama}`} items={items} actions={tab ? <><Badge tone={canStudent ? 'success' : 'info'}>{canStudent ? 'Admin / Bendahara' : 'Wali Kelas'}</Badge>{boot.user.permissions.keuangan_institusi.view && <Link to="/keuangan-institusi" className="inline-flex items-center gap-1.5 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold"><Landmark size={13} /> Keuangan Institusi</Link>}<Button size="sm" variant="outline" onClick={refresh}><RefreshCw size={13} /> Muat Ulang</Button></> : undefined} />
    {tab === 'ringkasan' && canStudent && <OverviewTab onOpenTab={selectTab} />}
    {tab === 'kasir' && canStudent && <KasirTab />}
    {tab === 'verifikasi' && canStudent && <VerifikasiTab />}
    {tab === 'transaksi' && canStudent && <TransaksiTab />}
    {tab === 'tagihan' && canStudent && <TagihanTab />}
    {tab === 'tunggakan' && canStudent && <TunggakanTab />}
    {tab === 'deposit' && canStudent && <DepositTab />}
    {tab === 'rekap' && canStudent && <RekapTab />}
    {tab === 'master' && canStudent && <MasterTab />}
    {tab === 'byog' && canStudent && <ByogTab />}
    {tab === 'kas-kelas' && canKas && <KasKelasTab canMutate={canKas} />}
  </div>
}
