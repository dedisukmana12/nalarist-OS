import { BarChart3, BookOpenCheck, CreditCard, QrCode, Radio, ScanLine, Settings2, MessageCircle, ShieldAlert } from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import { Badge } from '../../components/ui/ui'
import ModuleHub, { type ModuleHubItem } from '../../components/ui/ModuleHub'
import RadarTab from './RadarTab'
import GateTab from './GateTab'
import KbmTab from './KbmTab'
import CardsTab from './CardsTab'
import RekapTab from './RekapTab'
import ConfigTab from './ConfigTab'
import WaTab from './WaTab'
import { StaffSafetyPanel } from '../portal/SafetyPanels'

export default function PresensiPage({ boot }: { boot: BootstrapData }) {
  const manage = boot.user.permissions.presensi.manage
  const checkin = boot.user.permissions.presensi.checkin
  const items: ModuleHubItem[] = [
    { id: 'radar', label: 'Radar & Izin', description: 'Pantau presensi dan permohonan izin', icon: Radio, content: <RadarTab boot={boot} /> },
    ...(manage ? [{ id: 'gate', label: 'Scanner Gerbang', description: 'Pencatatan masuk dan pulang', icon: ScanLine, content: <GateTab /> }] : []),
    ...(checkin ? [{ id: 'kbm', label: 'Check-in & Jurnal KBM', description: 'Kehadiran kelas dan jurnal pembelajaran', icon: BookOpenCheck, content: <KbmTab /> }] : []),
    { id: 'cards', label: 'Kartu & QR', description: 'Kartu presensi dan pemindaian QR', icon: CreditCard, content: <CardsTab boot={boot} /> },
    ...(manage ? [
      { id: 'rekap', label: 'Rekap & PKKM', description: 'Rekap kehadiran dan evaluasi', icon: BarChart3, content: <RekapTab /> },
      { id: 'config', label: 'Pengaturan', description: 'Konfigurasi sistem presensi', icon: Settings2, content: <ConfigTab /> },
      { id: 'wa', label: 'WhatsApp Center', description: 'Pengiriman notifikasi presensi', icon: MessageCircle, content: <WaTab /> },
      { id: 'safety', label: 'Monitor Keselamatan', description: 'Pemantauan keselamatan warga sekolah', icon: ShieldAlert, content: <StaffSafetyPanel /> },
    ] : []),
  ]

  return (
    <ModuleHub
      title="Presensi Terpadu"
      description={`Gerbang, KBM, kartu QR, rekap, dan WhatsApp • ${boot.school.nama}`}
      items={items}
      actions={<Badge tone={manage ? 'success' : 'info'}>{manage ? 'Mode pengelola' : 'Mode guru'}</Badge>}
    />
  )
}
