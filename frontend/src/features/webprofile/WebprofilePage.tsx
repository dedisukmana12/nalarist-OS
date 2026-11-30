import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Settings2, Layers, Newspaper, Globe2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { PageHeader, Button, Skeleton } from '../../components/ui/ui'
import type { WebprofileOverview } from './types'
import GeneralTab from './GeneralTab'
import SectionsTab from './SectionsTab'
import PostsTab from './PostsTab'

export default function WebprofilePage() {
  const [tab, setTab] = useState<'general' | 'sections' | 'posts'>('general')
  const { data, isLoading, refetch } = useQuery({ queryKey: ['webprofile-overview'], queryFn: async () => (await apiFetch<WebprofileOverview>('/webprofile/overview')).data })
  if (isLoading || !data) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  return (
    <div className="space-y-5">
      <PageHeader title="Website Profil CMS" description="Kelola identitas website, section unggulan, artikel, SEO, dan sitemap publik." actions={<Button size="sm" variant="outline" onClick={() => refetch()}>Muat Ulang</Button>} />
      <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3"><Button size="sm" variant={tab === 'general' ? 'primary' : 'outline'} onClick={() => setTab('general')}><Settings2 size={14} /> Umum & SEO</Button><Button size="sm" variant={tab === 'sections' ? 'primary' : 'outline'} onClick={() => setTab('sections')}><Layers size={14} /> Sections</Button><Button size="sm" variant={tab === 'posts' ? 'primary' : 'outline'} onClick={() => setTab('posts')}><Newspaper size={14} /> Artikel</Button><a className="inline-flex items-center gap-1.5 rounded-lg border border-[var(--border)] px-3 py-1.5 text-xs font-bold" href="/api/v1/webprofile/sitemap" target="_blank" rel="noreferrer"><Globe2 size={14} /> Sitemap</a></div>
      {tab === 'general' && <GeneralTab config={data.config} onChanged={refetch} />}
      {tab === 'sections' && <SectionsTab sections={data.sections} onChanged={refetch} />}
      {tab === 'posts' && <PostsTab posts={data.posts} onChanged={refetch} />}
    </div>
  )
}
