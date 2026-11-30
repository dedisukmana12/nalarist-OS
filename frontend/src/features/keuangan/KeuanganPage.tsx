import { useState } from 'react'
import { Link } from 'react-router-dom'
import { AlertCircle, Banknote, BookOpen, CheckCircle2, Coins, FileSpreadsheet, FileText, Landmark, LayoutDashboard, RefreshCw, Settings, Wallet } from 'lucide-react'
import { useQueryClient } from '@tanstack/react-query'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, PageHeader } from '../../components/ui/ui'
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
  const [tab, setTab] = useState<Tab>(canStudent ? 'ringkasan' : 'kas-kelas')
  const tabs: Array<{ id: Tab; label: string; icon: React.ReactNode; allowed: boolean }> = [
    { id: 'ringkasan', label: 'Ringkasan', icon: <LayoutDashboard size={14} />, allowed: canStudent },
    { id: 'kasir', label: 'Loket Kasir', icon: <Banknote size={14} />, allowed: canStudent },
    { id: 'verifikasi', label: 'Verifikasi Bayar', icon: <CheckCircle2 size={14} />, allowed: canStudent },
    { id: 'transaksi', label: 'Transaksi & Kwitansi', icon: <FileText size={14} />, allowed: canStudent },
    { id: 'tagihan', label: 'Tagihan', icon: <FileSpreadsheet size={14} />, allowed: canStudent },
    { id: 'tunggakan', label: 'Tunggakan & WA', icon: <AlertCircle size={14} />, allowed: canStudent },
    { id: 'deposit', label: 'Saldo Deposit', icon: <Coins size={14} />, allowed: canStudent },
    { id: 'rekap', label: 'Rekap & Buku Kas', icon: <BookOpen size={14} />, allowed: canStudent },
    { id: 'master', label: 'Master & Kebijakan', icon: <Settings size={14} />, allowed: canStudent },
    { id: 'byog', label: 'Gateway BYOG', icon: <Landmark size={14} />, allowed: canStudent },
    { id: 'kas-kelas', label: 'Kas Kelas', icon: <Wallet size={14} />, allowed: canKas },
  ]
  const refresh = () => { qc.invalidateQueries({ predicate: (query) => String(query.queryKey[0]).startsWith('keuangan') }); toast('Data keuangan dimuat ulang.', 'success') }
  return <div className="space-y-6">
    <PageHeader title={<span className="flex items-center gap-2"><Wallet size={21} className="text-teal-nos" /> Keuangan Siswa &amp; Kas Kelas</span>} description={<span>{canStudent ? 'Kasir, verifikasi, tagihan, deposit, laporan, dan master keuangan' : 'Kas Kelas perwalian Anda'} • {boot.school.nama}</span>} actions={<><Badge tone={canStudent ? 'success' : 'info'}>{canStudent ? 'Admin / Bendahara' : 'Wali Kelas'}</Badge>{boot.user.permissions.keuangan_institusi.view && <Link to="/keuangan-institusi" className="inline-flex items-center gap-1.5 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold"><Landmark size={13} /> Keuangan Institusi</Link>}<Button size="sm" variant="outline" onClick={refresh}><RefreshCw size={13} /> Muat Ulang</Button></>} />
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3 print-hidden">{tabs.filter((item) => item.allowed).map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon}{item.label}</Button>)}</div>
    {tab === 'ringkasan' && canStudent && <OverviewTab onOpenTab={(next) => setTab(next)} />}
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
