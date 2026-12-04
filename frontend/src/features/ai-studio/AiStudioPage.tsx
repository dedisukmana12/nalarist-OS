import { useSearchParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Layers, MessageSquareText, LibraryBig, WandSparkles, Settings2, RefreshCw, Sparkles } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Skeleton } from '../../components/ui/ui'
import ModuleHub from '../../components/ui/ModuleHub'
import { useToast } from '../../components/ui/Toast'
import type { AiStudioOverview } from './types'
import StudioTab from './StudioTab'
import ChatTab from './ChatTab'
import KnowledgeTab from './KnowledgeTab'
import CopilotTab from './CopilotTab'
import SettingsTab from './SettingsTab'
import RoleVideoTab from './RoleVideoTab'
import IntelligencePromptTab from './IntelligencePromptTab'

type AiTab = 'studio' | 'intelligence_prompt' | 'chat' | 'knowledge' | 'copilot' | 'settings' | 'roles'

export default function AiStudioPage({ boot }: { boot: BootstrapData }) {
  const [searchParams] = useSearchParams()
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
  const hasIntelligencePromptAddon = Boolean(boot.tenant.features?.intelligence_prompt)
  const tabs: Array<{ id: AiTab; label: string; icon: typeof Layers; hidden?: boolean; badge?: string }> = [
    { id: 'studio', label: 'Studio & Media', icon: Layers },
    { id: 'intelligence_prompt', label: 'NOS Intelligence Prompt', icon: Sparkles, hidden: !hasIntelligencePromptAddon, badge: 'ADD-ON' },
    { id: 'chat', label: 'Asisten Guru', icon: MessageSquareText },
    { id: 'roles', label: 'Spesialis & Video', icon: WandSparkles },
    { id: 'knowledge', label: 'KBA Regulasi', icon: LibraryBig },
    { id: 'copilot', label: 'Co-Pilot Publik', icon: WandSparkles, hidden: !canManage },
    { id: 'settings', label: 'Kuota & Pengaturan', icon: Settings2, hidden: !canManage },
  ]
  const requestedTab = searchParams.get('tab')
  const tab = tabs.find((item) => item.id === requestedTab && !item.hidden)?.id ?? null
  const items = tabs.filter((item) => !item.hidden).map((item) => ({
    id: item.id, label: item.label,
    description: item.id === 'intelligence_prompt'
      ? 'Engine penghasil prompt bahan ajar guru siap pakai untuk Canva, CapCut, Omni/LLM & PPTX.'
      : `Buka ${item.label.toLowerCase()} NOS AI.`,
    icon: item.icon,
    badge: item.badge ?? (item.id === 'studio' && data.quota ? `${data.quota.used}/${data.quota.limit}` : undefined),
    content: null,
  }))

  return (
    <div className="space-y-6">
      <ModuleHub
        title="NOS AI Studio"
        description={`Studio ajar, asisten guru, knowledge base, dan co-pilot publik dengan konteks zero-trust per role • ${boot.school.nama}`}
        items={items}
        actions={tab ? <Button size="sm" variant="outline" onClick={() => { refetch(); toast('Data AI dimuat ulang.', 'info') }} disabled={isFetching}><RefreshCw size={13} className={isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button> : undefined}
      />
      {tab && (
        <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-500/35 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-900 dark:text-amber-200">
          <span><strong>Human-in-the-Loop (Draf Rekomendasi AI):</strong> Seluruh materi ajar, soal, dan saran yang dihasilkan AI berstatus <em>draf rekomendasi</em>. Guru tetap menjadi penentu akhir dan wajib meninjau sebelum diterbitkan ke siswa atau rapor.</span>
          <Badge tone="warning">Draf AI • Tinjau Guru</Badge>
        </div>
      )}
      {tab === 'studio' && <div className="flex flex-wrap items-center gap-2 rounded-xl border border-teal-500/30 bg-teal-500/5 px-4 py-3 text-xs">
        <Badge tone="info">{data.ai_provider.engine_label ?? 'NOS AI Engine'}</Badge>
        <Badge tone={data.ai_provider.configured ? 'success' : 'warning'}>{data.ai_provider.label} • {data.ai_provider.model} • {data.ai_provider.configured ? 'Aktif' : 'Fallback Lokal'}</Badge>
        <Badge tone="info">Pre-Retrieval Policy Aktif</Badge>
        <Badge tone="neutral">Tanpa Payroll / Keuangan Pribadi / BK Rahasia</Badge>
        {data.quota && <Badge tone="neutral">Kredit {data.quota.used}/{data.quota.limit}</Badge>}
      </div>}
      {tab === 'studio' && <StudioTab data={data} boot={boot} onChanged={() => { void refetch() }} />}
      {tab === 'intelligence_prompt' && hasIntelligencePromptAddon && <IntelligencePromptTab onQuotaChanged={() => { void refetch() }} />}
      {tab === 'chat' && <ChatTab />}
      {tab === 'roles' && <RoleVideoTab mapelList={data.mapel_list} canManage={canManage} />}
      {tab === 'knowledge' && <KnowledgeTab canManage={canManage} />}
      {tab === 'copilot' && canManage && <CopilotTab />}
      {tab === 'settings' && canManage && <SettingsTab />}
    </div>
  )
}
