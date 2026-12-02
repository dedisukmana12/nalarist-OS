import { useQuery } from '@tanstack/react-query'
import { Settings2, Layers, Newspaper, Globe2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Skeleton } from '../../components/ui/ui'
import ModuleHub from '../../components/ui/ModuleHub'
import type { WebprofileOverview } from './types'
import GeneralTab from './GeneralTab'
import SectionsTab from './SectionsTab'
import PostsTab from './PostsTab'

export default function WebprofilePage() {
  const { data, isLoading, refetch } = useQuery({ queryKey: ['webprofile-overview'], queryFn: async () => (await apiFetch<WebprofileOverview>('/webprofile/overview')).data })
  if (isLoading || !data) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  return (
    <ModuleHub title="Website Profil CMS" description="Kelola identitas website, konten unggulan, berita, SEO, dan indeks publik." actions={<Button size="sm" variant="outline" onClick={() => refetch()}>Muat Ulang</Button>} items={[
      { id: 'general', label: 'Identitas, Hero & SEO', description: 'Pengelolaan nama website, kepala sekolah, warna tema, hero CTA, dan custom domain.', icon: Settings2, content: <GeneralTab config={data.config} onChanged={refetch} /> },
      { id: 'sections', label: 'Section Unggulan', description: 'Susunan blok konten halaman depan website sekolah.', icon: Layers, content: <SectionsTab sections={data.sections} onChanged={refetch} /> },
      { id: 'posts', label: 'Artikel & Berita', description: 'Penulisan berita, pengumuman, dan agenda publik.', icon: Newspaper, content: <PostsTab posts={data.posts} onChanged={refetch} /> },
      { id: 'sitemap', label: 'Sitemap & Indeks Publik', description: 'Pratinjau URL publik dan peta situs SEO.', icon: Globe2, content: <div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-5"><h3 className="font-bold">Sitemap publik</h3><p className="mt-1 text-sm text-[var(--muted)]">Buka indeks URL publik website sekolah untuk pemeriksaan SEO.</p><a className="mt-4 inline-flex items-center gap-2 rounded-lg border border-[var(--border)] px-3 py-2 text-sm font-semibold text-teal-700 hover:bg-black/5 dark:text-teal-300 dark:hover:bg-white/10" href="/api/v1/webprofile/sitemap" target="_blank" rel="noreferrer"><Globe2 size={15} /> Buka Sitemap XML</a></div> },
    ]} />
  )
}
