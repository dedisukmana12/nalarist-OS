import { useState } from 'react'
import { BarChart3, BookOpenCheck, CreditCard, QrCode, Radio, ScanLine, Settings2, MessageCircle, ShieldAlert } from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, PageHeader } from '../../components/ui/ui'
import RadarTab from './RadarTab'
import GateTab from './GateTab'
import KbmTab from './KbmTab'
import CardsTab from './CardsTab'
import RekapTab from './RekapTab'
import ConfigTab from './ConfigTab'
import WaTab from './WaTab'
import { StaffSafetyPanel } from '../portal/SafetyPanels'

type Tab = 'radar' | 'gate' | 'kbm' | 'cards' | 'rekap' | 'config' | 'wa' | 'safety'

export default function PresensiPage({ boot }: { boot: BootstrapData }) {
  const [tab, setTab] = useState<Tab>('radar')
  const manage = boot.user.permissions.presensi.manage
  const checkin = boot.user.permissions.presensi.checkin
  const tabs: Array<{ id: Tab; label: string; icon: React.ReactNode; allowed: boolean }> = [
    { id: 'radar', label: 'Radar & Izin', icon: <Radio size={14} />, allowed: true },
    { id: 'gate', label: 'Scanner Gerbang', icon: <ScanLine size={14} />, allowed: manage },
    { id: 'kbm', label: 'Check-in & Jurnal KBM', icon: <BookOpenCheck size={14} />, allowed: checkin },
    { id: 'cards', label: 'Kartu & QR', icon: <CreditCard size={14} />, allowed: true },
    { id: 'rekap', label: 'Rekap & PKKM', icon: <BarChart3 size={14} />, allowed: manage },
    { id: 'config', label: 'Pengaturan', icon: <Settings2 size={14} />, allowed: manage },
    { id: 'wa', label: 'WhatsApp Center', icon: <MessageCircle size={14} />, allowed: manage },
    { id: 'safety', label: 'Monitor Keselamatan', icon: <ShieldAlert size={14} />, allowed: manage },
  ]
  return <div className="space-y-6">
    <PageHeader title={<span className="flex items-center gap-2"><QrCode size={20} className="text-teal-nos" /> Presensi Terpadu</span>} description={`Gerbang, KBM, kartu QR, rekap, dan WhatsApp • ${boot.school.nama}`} actions={<Badge tone={manage ? 'success' : 'info'}>{manage ? 'Mode pengelola' : 'Mode guru'}</Badge>} />
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">{tabs.filter((item) => item.allowed).map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon}{item.label}</Button>)}</div>
    {tab === 'radar' && <RadarTab boot={boot} />}
    {tab === 'gate' && manage && <GateTab />}
    {tab === 'kbm' && checkin && <KbmTab />}
    {tab === 'cards' && <CardsTab boot={boot} />}
    {tab === 'rekap' && manage && <RekapTab />}
    {tab === 'config' && manage && <ConfigTab />}
    {tab === 'wa' && manage && <WaTab />}
    {tab === 'safety' && manage && <StaffSafetyPanel />}
  </div>
}
