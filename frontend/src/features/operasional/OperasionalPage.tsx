import { useState } from 'react'
import { FileText, Brain, BookOpen, Stethoscope, ShieldCheck } from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import { PageHeader } from '../../components/ui/ui'
import SuratTab from './SuratTab'
import DiagnostikTab from './DiagnostikTab'
import TahfidzTab from './TahfidzTab'
import LayananTab from './LayananTab'
import AkreditasiTab from './AkreditasiTab'

type Tab = 'surat' | 'diagnostik' | 'tahfidz' | 'layanan' | 'akreditasi'

export default function OperasionalPage({ boot }: { boot: BootstrapData }) {
  const p = boot.user.permissions.operasional
  const [tab, setTab] = useState<Tab>('surat')
  const tabs: Array<{ id: Tab; label: string; icon: React.ReactNode; show: boolean }> = [
    { id: 'surat', label: 'E-Surat & Disposisi', icon: <FileText size={15} />, show: p.surat_view },
    { id: 'diagnostik', label: 'Diagnostik & Remedial', icon: <Brain size={15} />, show: p.diagnostik },
    { id: 'tahfidz', label: 'Tahfidz & Karakter', icon: <BookOpen size={15} />, show: p.tahfidz },
    { id: 'layanan', label: 'UKS & Kantin', icon: <Stethoscope size={15} />, show: p.uks_manage || p.kantin_manage },
    { id: 'akreditasi', label: 'Akreditasi', icon: <ShieldCheck size={15} />, show: p.akreditasi },
  ]
  const active = tabs.find((item) => item.id === tab && item.show) ? tab : tabs.find((item) => item.show)?.id
  return (
    <div className="space-y-5">
      <PageHeader title="Operasional Sekolah" description="E-Surat, diagnostik/remedial, tahfidz, UKS/kantin, dan akreditasi dalam satu ruang kerja." />
      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        {tabs.filter((item) => item.show).map((item) => <button key={item.id} onClick={() => setTab(item.id)} className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold ${active === item.id ? 'bg-teal-nos text-white' : 'border border-[var(--border)]'}`}>{item.icon}{item.label}</button>)}
      </div>
      {active === 'surat' && <SuratTab canManage={p.surat_manage} />}
      {active === 'diagnostik' && <DiagnostikTab />}
      {active === 'tahfidz' && <TahfidzTab />}
      {active === 'layanan' && <LayananTab canUks={p.uks_manage} canKantin={p.kantin_manage} />}
      {active === 'akreditasi' && <AkreditasiTab />}
    </div>
  )
}
