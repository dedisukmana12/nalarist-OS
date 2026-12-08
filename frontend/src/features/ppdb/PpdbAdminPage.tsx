import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle2, ClipboardPenLine, ExternalLink, Megaphone, MessageSquare, Settings, ShieldCheck, UserPlus } from 'lucide-react'
import { publicApiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Button, Card, EmptyState, Skeleton } from '../../components/ui/ui'
import ModuleHub, { type ModuleHubItem } from '../../components/ui/ModuleHub'
import PpdbAdmissionPanel from '../kesiswaan/PpdbAdmissionPanel'
import PpdbWhatsappCenter from '../kesiswaan/PpdbWhatsappCenter'
import PpdbCommitteePanel from '../kesiswaan/PpdbCommitteePanel'
import PpdbRegisterForm from '../public/PpdbRegisterForm'
import type { PpdbOverview } from '../public/types'
import PpdbConfigPanel from './PpdbConfigPanel'
import PpdbReferralPanel from './PpdbReferralPanel'

function PpdbAdminRegisterTab({ onOpenConfig }: { onOpenConfig: () => void }) {
  const qc = useQueryClient()
  const [credentials, setCredentials] = useState<{ no_peserta: string; auth_pin: string } | null>(null)
  const overview = useQuery({
    queryKey: ['public-ppdb-overview'],
    queryFn: async () => (await publicApiFetch<PpdbOverview>('/public/ppdb/overview')).data,
  })

  if (overview.isLoading) {
    return <div className="space-y-4"><Skeleton className="h-24 w-full" /><Skeleton className="h-72 w-full" /></div>
  }
  if (overview.error || !overview.data) {
    return (
      <Card className="p-6">
        <EmptyState
          title="Form pendaftaran belum dapat dimuat"
          description={overview.error instanceof Error ? overview.error.message : 'Silakan muat ulang halaman.'}
        />
      </Card>
    )
  }

  const wave = overview.data.gelombang
  if (!wave) {
    return (
      <Card className="p-6 text-center">
        <EmptyState
          title="Belum ada gelombang PPDB aktif"
          description="Aktifkan gelombang PPDB terlebih dahulu agar formulir pendaftaran dapat digunakan."
        />
        <div className="mt-4 flex justify-center">
          <Button size="sm" onClick={onOpenConfig}><Settings size={14} /> Buka Konfigurasi PPDB</Button>
        </div>
      </Card>
    )
  }

  return (
    <div className="space-y-4">
      <Card className="flex flex-wrap items-center justify-between gap-2 p-4 text-xs">
        <div>
          <div className="font-bold text-sm">Gelombang Aktif: {wave.nama}</div>
          <div className="text-[var(--muted)]">Input pendaftaran calon siswa baru (walk-in / panitia). Data masuk sebagai Calon Siswa di tabel PPDB, belum menjadi Master Siswa.</div>
        </div>
        <Button size="sm" variant="outline" onClick={() => window.open('/ppdb?mode=daftar', '_blank', 'noopener,noreferrer')}>
          <ExternalLink size={13} /> Versi Halaman Publik
        </Button>
      </Card>

      {credentials && (
        <Card className="border-amber-300 bg-amber-50 p-4 dark:bg-amber-950/30">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p className="inline-flex items-center gap-1.5 text-sm font-black text-amber-900 dark:text-amber-200">
                <CheckCircle2 size={16} /> Pendaftaran Calon Siswa Berhasil — Simpan Kredensial
              </p>
              <p className="mt-1 font-mono text-sm text-amber-800 dark:text-amber-300">
                No. Peserta: <strong>{credentials.no_peserta}</strong> • PIN: <strong>{credentials.auth_pin}</strong>
              </p>
            </div>
            <Button size="sm" variant="outline" onClick={() => setCredentials(null)}>Tutup</Button>
          </div>
        </Card>
      )}

      <PpdbRegisterForm
        waveId={wave.id}
        paths={overview.data.jalur}
        onSuccess={(result) => {
          setCredentials(result)
          void qc.invalidateQueries({ queryKey: ['ppdb-applicants'] })
        }}
      />
    </div>
  )
}

export default function PpdbAdminPage({ boot }: { boot: BootstrapData }) {
  const navigate = useNavigate()
  const openConfig = () => navigate('/ppdb?tab=konfigurasi')

  const items: ModuleHubItem[] = [
    {
      id: 'daftar',
      label: 'Form Pendaftaran',
      description: 'Isi formulir pendaftaran calon peserta didik baru (panitia / walk-in).',
      icon: ClipboardPenLine,
      content: <PpdbAdminRegisterTab onOpenConfig={openConfig} />,
    },
    {
      id: 'penerimaan',
      label: 'Penerimaan & Promosi PPDB',
      description: 'Kelola pendaftar, verifikasi berkas & daftar ulang, cek duplikasi, dan promosi resmi ke Master Siswa.',
      icon: UserPlus,
      content: <PpdbAdmissionPanel />,
    },
    {
      id: 'konfigurasi',
      label: 'Konfigurasi PPDB',
      description: 'Atur gelombang pendaftaran, kuota, biaya, jadwal pengumuman, dan jalur pendaftaran.',
      icon: Settings,
      content: <PpdbConfigPanel />,
    },
    {
      id: 'referral',
      label: 'Referral & Marketing',
      description: 'Kelola link affiliate tim marketing/guru/alumni, pantau konversi pendaftar, dan estimasi komisi.',
      icon: Megaphone,
      content: <PpdbReferralPanel />,
    },
    {
      id: 'whatsapp',
      label: 'WhatsApp Center PPDB',
      description: 'Notifikasi otomatis status pendaftaran, template pesan, bulk blast, dan monitoring pengiriman.',
      icon: MessageSquare,
      content: <PpdbWhatsappCenter />,
    },
    {
      id: 'panitia',
      label: 'Panitia & Izin PPDB',
      description: 'Tugaskan panitia sementara & atur checklist izin peran PPDB.',
      icon: ShieldCheck,
      content: <PpdbCommitteePanel />,
    },
  ]

  return (
    <ModuleHub
      title="PPDB — Penerimaan Siswa Baru"
      description={`Pengelolaan calon peserta didik, seleksi, daftar ulang, dan promosi resmi • ${boot.school.nama}`}
      items={items}
      actions={
        <>
          <Button size="sm" variant="outline" onClick={openConfig}>
            <Settings size={13} /> Konfigurasi PPDB
          </Button>
          <Button size="sm" variant="outline" onClick={() => window.open('/ppdb', '_blank', 'noopener,noreferrer')}>
            <ExternalLink size={13} /> Buka Form Publik PPDB
          </Button>
        </>
      }
    />
  )
}
