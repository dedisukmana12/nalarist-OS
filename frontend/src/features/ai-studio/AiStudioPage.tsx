import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Sparkles, Layers, MessageSquareText, LibraryBig, WandSparkles, Settings2, RefreshCw } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, PageHeader, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import type { AiStudioOverview } from './types'
import StudioTab from './StudioTab'
import ChatTab from './ChatTab'
import KnowledgeTab from './KnowledgeTab'
import CopilotTab from './CopilotTab'
import SettingsTab from './SettingsTab'
import RoleVideoTab from './RoleVideoTab'

type AiTab = 'studio' | 'chat' | 'knowledge' | 'copilot' | 'settings' | 'roles'

export default function AiStudioPage({ boot }: { boot: BootstrapData }) {
  const [tab, setTab] = useState<AiTab>('studio')
  const { toast } = useToast()
  const { data, isLoading, error, refetch, isFetching } = useQuery({
    queryKey: ['ai-studio-overview'],
    queryFn: async () => (await apiFetch<AiStudioOverview>('/ai/studio/overview')).data,
  })

  if (isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (error || !data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat AI Suite</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{(error as Error | null)?.message}</p>
        <Button onClick={() => refetch()}>Coba Lagi</Button>
      </Card>
    )
  }

  const canManage = Boolean(boot.user.permissions.ai_studio.manage)
  const tabs: Array<{ id: AiTab; label: string; icon: React.ReactNode; hidden?: boolean }> = [
    { id: 'studio', label: 'Studio & Media', icon: <Layers size={15} /> },
    { id: 'chat', label: 'Asisten Guru', icon: <MessageSquareText size={15} /> },
    { id: 'roles', label: 'Spesialis & Video', icon: <WandSparkles size={15} /> },
    { id: 'knowledge', label: 'KBA Regulasi', icon: <LibraryBig size={15} /> },
    { id: 'copilot', label: 'Co-Pilot Publik', icon: <WandSparkles size={15} />, hidden: !canManage },
    { id: 'settings', label: 'Kuota & Pengaturan', icon: <Settings2 size={15} />, hidden: !canManage },
  ]

  return (
    <div className="space-y-6">
      <PageHeader
        title={<span className="flex items-center gap-2"><Sparkles size={20} className="text-teal-nos" /> NOS AI Studio</span>}
        description={<span>Studio ajar, asisten guru, knowledge base, dan co-pilot publik dengan konteks zero-trust per role • {boot.school.nama}</span>}
        actions={<Button size="sm" variant="outline" onClick={() => { refetch(); toast('Data AI dimuat ulang.', 'info') }} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>}
      />
      <div className="flex flex-wrap items-center gap-2 rounded-xl border border-teal-500/30 bg-teal-500/5 px-4 py-3 text-xs">
        <Badge tone="info">{data.ai_provider.engine_label ?? 'NOS AI Engine'}</Badge>
        <Badge tone={data.ai_provider.configured ? 'success' : 'warning'}>{data.ai_provider.label} • {data.ai_provider.model} • {data.ai_provider.configured ? 'Aktif' : 'Fallback Lokal'}</Badge>
        <Badge tone="info">Pre-Retrieval Policy Aktif</Badge>
        <Badge tone="neutral">Tanpa Payroll / Keuangan Pribadi / BK Rahasia</Badge>
        {data.quota && <Badge tone="neutral">Kredit {data.quota.used}/{data.quota.limit}</Badge>}
      </div>
      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
        {tabs.filter((item) => !item.hidden).map((item) => (
          <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>
            {item.icon} {item.label}
          </Button>
        ))}
      </div>
      {tab === 'studio' && <StudioTab data={data} boot={boot} onChanged={() => { void refetch() }} />}
      {tab === 'chat' && <ChatTab />}
      {tab === 'roles' && <RoleVideoTab mapelList={data.mapel_list} canManage={canManage} />}
      {tab === 'knowledge' && <KnowledgeTab canManage={canManage} />}
      {tab === 'copilot' && canManage && <CopilotTab />}
      {tab === 'settings' && canManage && <SettingsTab />}
    </div>
  )
}
