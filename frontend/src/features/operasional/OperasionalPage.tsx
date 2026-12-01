import { useSearchParams } from 'react-router-dom'
import type { LucideIcon } from 'lucide-react'
import { FileText, Brain, BookOpen, Stethoscope, ShieldCheck } from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import ModuleHub from '../../components/ui/ModuleHub'
import SuratTab from './SuratTab'
import DiagnostikTab from './DiagnostikTab'
import TahfidzTab from './TahfidzTab'
import LayananTab from './LayananTab'
import AkreditasiTab from './AkreditasiTab'

type Tab = 'surat' | 'diagnostik' | 'tahfidz' | 'layanan' | 'akreditasi'

export default function OperasionalPage({ boot }: { boot: BootstrapData }) {
  const p = boot.user.permissions.operasional
  const [searchParams] = useSearchParams()
  const tabs: Array<{ id: Tab; label: string; icon: LucideIcon; show: boolean }> = [
    { id: 'surat', label: 'E-Surat & Disposisi', icon: FileText, show: p.surat_view },
    { id: 'diagnostik', label: 'Diagnostik & Remedial', icon: Brain, show: p.diagnostik },
    { id: 'tahfidz', label: 'Tahfidz & Karakter', icon: BookOpen, show: p.tahfidz },
    { id: 'layanan', label: 'UKS & Kantin', icon: Stethoscope, show: p.uks_manage || p.kantin_manage },
    { id: 'akreditasi', label: 'Akreditasi', icon: ShieldCheck, show: p.akreditasi },
  ]
  const requestedTab = searchParams.get('tab')
  const active = tabs.find((item) => item.id === requestedTab && item.show)?.id ?? null
  const items = tabs.filter((item) => item.show).map((item) => ({
    id: item.id, label: item.label, description: `Kelola ${item.label.toLowerCase()} sekolah.`,
    icon: item.icon, content: null,
  }))
  return (
    <div className="space-y-5">
      <ModuleHub title="Operasional Sekolah" description="E-Surat, diagnostik/remedial, tahfidz, UKS/kantin, dan akreditasi dalam satu ruang kerja." items={items} />
      {active === 'surat' && <SuratTab canManage={p.surat_manage} />}
      {active === 'diagnostik' && <DiagnostikTab />}
      {active === 'tahfidz' && <TahfidzTab />}
      {active === 'layanan' && <LayananTab canUks={p.uks_manage} canKantin={p.kantin_manage} />}
      {active === 'akreditasi' && <AkreditasiTab />}
    </div>
  )
}
